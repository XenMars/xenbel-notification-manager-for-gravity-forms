<?php
/**
 * Single-site cleanup.
 *
 * @package Xenbel
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
wp_clear_scheduled_hook( 'xnm_expire' );
delete_option( 'xnm_undo' );
delete_option( 'xnm_busy' );
if ( get_option( 'xnm_settings' )['remove'] ?? false ) {
	delete_option( 'xnm_directory' );
	delete_option( 'xnm_settings' );
}
