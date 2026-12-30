<?php
/**
 * Single-site cleanup.
 *
 * @package Xenbel
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
$xenbel_nm_previews = array(
	'notification-manager-for-gravity-forms/notification-manager-for-gravity-forms.php',
	'xenbel-notification-manager-for-gravity-forms/xenbel-notification-manager-for-gravity-forms.php',
);
if ( array_intersect( $xenbel_nm_previews, (array) get_option( 'active_plugins' ) )
|| ( is_multisite() && array_intersect( $xenbel_nm_previews, array_keys( (array) get_site_option( 'active_sitewide_plugins' ) ) ) ) ) {
	return;
}
wp_clear_scheduled_hook( 'xenbel_nm_expire' );
delete_option( 'xenbel_nm_undo' );
delete_option( 'xenbel_nm_busy' );
if ( get_option( 'xenbel_nm_settings' )['remove'] ?? false ) {
	delete_option( 'xenbel_nm_directory' );
	delete_option( 'xenbel_nm_settings' );
}
