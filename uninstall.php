<?php
/**
 * Uninstall: remove each site's closures table and options, unless that site
 * chose to keep its data, and its scheduled background checks either way.
 * Only names this plugin owns are touched.
 *
 * @package BeardoCloseMyStore
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove this plugin's data from the current site.
 */
function btcs_uninstall_site(): void {
	global $wpdb;
	// Background checks are removed even when the data is kept: with the plugin gone nothing would run them.
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'btcs_transition_check', array(), 'btcs' );
	}
	$settings = get_option( 'btcs_settings' );
	if ( is_array( $settings ) && ! empty( $settings['keep_data'] ) ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- removing the plugin's own table.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'btcs_closures' ) );
	delete_option( 'btcs_settings' );
	delete_option( 'btcs_db_version' );
	delete_option( 'btcs_last_phase' );
}

if ( is_multisite() ) {
	$btcs_offset = 0;
	do {
		$btcs_sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $btcs_offset,
			)
		);
		foreach ( $btcs_sites as $btcs_site_id ) {
			switch_to_blog( (int) $btcs_site_id );
			btcs_uninstall_site();
			restore_current_blog();
		}
		$btcs_offset += 100;
		$btcs_found   = count( $btcs_sites );
	} while ( 100 === $btcs_found );
} else {
	btcs_uninstall_site();
}
