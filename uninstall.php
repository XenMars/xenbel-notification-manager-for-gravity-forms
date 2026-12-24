<?php
/**
 * Single-site cleanup.
 *
 * @package Xenbel
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
if ( in_array( 'xenbel-notification-manager-for-gravity-forms/xenbel-notification-manager-for-gravity-forms.php', (array) get_option( 'active_plugins' ), true )
|| ( is_multisite() && isset( get_site_option( 'active_sitewide_plugins' )['xenbel-notification-manager-for-gravity-forms/xenbel-notification-manager-for-gravity-forms.php'] ) ) ) {
	return;
}
wp_clear_scheduled_hook( 'xenbel_nm_expire' );
delete_option( 'xenbel_nm_undo' );
delete_option( 'xenbel_nm_busy' );
if ( get_option( 'xenbel_nm_settings' )['remove'] ?? false ) {
	delete_option( 'xenbel_nm_directory' );
	delete_option( 'xenbel_nm_settings' );
}
