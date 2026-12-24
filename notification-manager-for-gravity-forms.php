<?php
/**
 * Plugin Name: Notification Manager for Gravity Forms
 * Description: Review notifications, manage shared recipients and preview address changes.
 * Version: 1.0.0
 * Requires at least: 6.5.15
 * Requires PHP: 8.1
 * Author: Kseniia Beliaeva
 * Author URI: https://xenbel.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: notification-manager-for-gravity-forms
 *
 * @package Xenbel
 */
namespace Xenbel\Notifications;

defined( 'ABSPATH' ) || exit;

// A pre-release build used another basename and shares the same storage.
if ( in_array( 'xenbel-notification-manager-for-gravity-forms/xenbel-notification-manager-for-gravity-forms.php', (array) get_option( 'active_plugins' ), true )
|| ( is_multisite() && isset( get_site_option( 'active_sitewide_plugins' )['xenbel-notification-manager-for-gravity-forms/xenbel-notification-manager-for-gravity-forms.php'] ) ) ) {
	add_action(
		'admin_notices',
		function () {
			if ( current_user_can( 'activate_plugins' ) && 'plugins' === get_current_screen()->id ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'Notification Manager is paused. Disable cleanup in the previous Xenbel build and deactivate that build first.', 'notification-manager-for-gravity-forms' ) . '</p></div>';
			}
		}
	);
	return;
}

const VERSION = '1.0.0';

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
		if ( version_compare( PHP_VERSION, '8.1', '<' ) || version_compare( get_bloginfo( 'version' ), '6.5.15', '<' ) ) {
			$problem = __( 'Notification Manager requires PHP 8.1 and WordPress 6.5.15 or later.', 'notification-manager-for-gravity-forms' );
		} elseif ( ! class_exists( 'GFForms' ) || ! isset( \GFForms::$version ) || version_compare( \GFForms::$version, '3.0.2.6', '<' ) ) {
			$problem = __( 'Notification Manager requires Gravity Forms 3.0.2.6 or later. Install, activate or update Gravity Forms.', 'notification-manager-for-gravity-forms' );
		} elseif ( ! is_callable( array( 'GFAPI', 'get_form' ) ) || ! is_callable( array( 'GFFormsModel', 'get_form_ids' ) ) || ! is_callable( array( 'GFFormsModel', 'flush_current_forms' ) ) || ! is_callable( array( 'GFFormsModel', 'save_form_notifications' ) ) ) {
			$problem = __( 'Notification Manager is paused because required Gravity Forms methods are unavailable. Check the Gravity Forms installation.', 'notification-manager-for-gravity-forms' );
		}
		if ( $problem ) {
			add_action(
				'admin_notices',
				function () use ( $problem ) {
					if ( 'plugins' === get_current_screen()->id ) {
						echo '<div class="notice notice-warning"><p>' . esc_html( $problem ) . '</p></div>';
					}
				}
			);
					return;
		}
		require_once __DIR__ . '/includes/model.php';
		if ( ! allowed() ) {
			return;
		}
		require_once __DIR__ . '/includes/actions.php';
		require_once __DIR__ . '/includes/screen.php';
		$title = __( 'Notification Manager', 'notification-manager-for-gravity-forms' );
		$page  = add_submenu_page( 'gf_edit_forms', $title, $title, 'manage_options', 'xnm-manager', __NAMESPACE__ . '\screen' );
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
					wp_enqueue_style( 'xnm-manager', plugins_url( 'admin.css', __FILE__ ), $styles, VERSION . '-' . filemtime( __DIR__ . '/admin.css' ) );
				}
			}
		);
	},
	99
);
