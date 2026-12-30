<?php
/**
 * Plugin Name: Xenbel Notification Manager for Gravity Forms
 * Description: Review notifications, manage shared recipients and preview address changes.
 * Version: 1.0.1
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Kseniia Beliaeva
 * Author URI: https://xenbel.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: xenbel-notification-manager
 *
 * @package Xenbel
 */
namespace Xenbel\Notifications;

defined( 'ABSPATH' ) || exit;

// Attach compatibility guidance to our own listing only.
function plugin_status( $message ) {
	add_filter(
		'plugin_row_meta',
		static function ( $meta, $file ) use ( $message ) {
			if ( plugin_basename( __FILE__ ) === $file && current_user_can( 'activate_plugins' ) ) {
				$meta[] = '<strong>' . esc_html( $message ) . '</strong>';
			}
			return $meta;
		},
		10,
		2
	);
}

// Preview builds share the same settings and recipient directory.
$xenbel_nm_previews = array(
	'notification-manager-for-gravity-forms/notification-manager-for-gravity-forms.php',
	'xenbel-notification-manager-for-gravity-forms/xenbel-notification-manager-for-gravity-forms.php',
);
if ( array_intersect( $xenbel_nm_previews, (array) get_option( 'active_plugins' ) )
|| ( is_multisite() && array_intersect( $xenbel_nm_previews, array_keys( (array) get_site_option( 'active_sitewide_plugins' ) ) ) ) ) {
	add_action(
		'admin_init',
		static function () {
			plugin_status( __( 'Paused. Disable uninstall cleanup in the previous Notification Manager build and deactivate it first.', 'xenbel-notification-manager' ) );
		}
	);
	return;
}

const VERSION = '1.0.1';

add_action(
	'xenbel_nm_expire',
	function () {
		delete_option( 'xenbel_nm_undo' );
	}
);
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'xenbel_nm_expire' );
		delete_option( 'xenbel_nm_undo' );
		delete_option( 'xenbel_nm_busy' );
	}
);

add_action(
	'admin_menu',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$problem = '';
		if ( version_compare( PHP_VERSION, '8.1', '<' ) || version_compare( get_bloginfo( 'version' ), '6.5', '<' ) ) {
			$problem = __( 'Notification Manager requires PHP 8.1 and WordPress 6.5 or later.', 'xenbel-notification-manager' );
		} elseif ( ! class_exists( 'GFForms' ) || ! isset( \GFForms::$version ) || version_compare( \GFForms::$version, '3.0.2.6', '<' ) ) {
			$problem = __( 'Notification Manager requires Gravity Forms 3.0.2.6 or later. Install, activate or update Gravity Forms.', 'xenbel-notification-manager' );
		} elseif ( ! is_callable( array( 'GFAPI', 'get_form' ) ) || ! is_callable( array( 'GFFormsModel', 'get_form_ids' ) ) || ! is_callable( array( 'GFFormsModel', 'flush_current_forms' ) ) || ! is_callable( array( 'GFFormsModel', 'save_form_notifications' ) ) ) {
			$problem = __( 'Notification Manager is paused because required Gravity Forms methods are unavailable. Check the Gravity Forms installation.', 'xenbel-notification-manager' );
		}
		if ( $problem ) {
			plugin_status( $problem );
			return;
		}
		require_once __DIR__ . '/includes/model.php';
		if ( ! allowed() ) {
			return;
		}
		require_once __DIR__ . '/includes/actions.php';
		require_once __DIR__ . '/includes/screen.php';
		$title = __( 'Notification Manager', 'xenbel-notification-manager' );
		$page  = add_submenu_page( 'gf_edit_forms', $title, $title, 'manage_options', 'xenbel-notification-manager', __NAMESPACE__ . '\screen' );
		add_action( 'load-' . $page, __NAMESPACE__ . '\dispatch' );
		add_action(
			'admin_enqueue_scripts',
			function ( $hook ) use ( $page ) {
				if ( $hook === $page ) {
					// Reuse styles registered by the active dependency on this page only.
					$styles = array();
					foreach ( array( 'gform_admin', 'gform_admin_components', 'gform_settings' ) as $handle ) {
						if ( wp_style_is( $handle, 'registered' ) ) {
							$styles[] = $handle;
						}
					}
					wp_enqueue_style( 'xenbel-notification-manager', plugins_url( 'admin.css', __FILE__ ), $styles, VERSION . '-' . filemtime( __DIR__ . '/admin.css' ) );
				}
			}
		);
	},
	99
);
