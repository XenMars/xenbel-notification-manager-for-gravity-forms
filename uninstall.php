<?php
/**
 * Single-site cleanup.
 *
 * @package Xenbel
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
wp_clear_scheduled_hook( 'xenbel_nm_expire' );
delete_option( 'xenbel_nm_undo' );
delete_option( 'xenbel_nm_busy' );
if ( get_option( 'xenbel_nm_settings' )['remove'] ?? false ) {
	delete_option( 'xenbel_nm_directory' );
	delete_option( 'xenbel_nm_settings' );
}
