<?php
/**
 * Plugin Name: Notification Manager for Gravity Forms
 * Description: Review notifications, manage shared recipients and preview address changes.
 * Version: 1.0.0
 * Requires at least: 7.2
 * Requires PHP: 8.4
 * Author: Kseniia Beliaeva
 * Author URI: https://xenbel.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: xenbel-notification-manager-for-gravity-forms
 *
 * @package Xenbel
 */
namespace Xenbel\Notifications;

defined( 'ABSPATH' ) || exit;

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
		if ( ! class_exists( 'GFForms' ) || ! class_exists( 'GFAPI' ) || ! class_exists( 'GFFormsModel' ) || version_compare( \GFForms::$version, '3.1.0.3', '<' ) ) {
			add_action(
				'admin_notices',
				function () {
					if ( 'plugins' === get_current_screen()->id ) {
						echo '<div class="notice notice-warning"><p>' . esc_html( __( 'Notification Manager for Gravity Forms requires Gravity Forms 3.1.0.3 or later to be installed and active.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p></div>';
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
		$title = __( 'Notification Manager', 'xenbel-notification-manager-for-gravity-forms' );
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
