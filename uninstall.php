<?php
/**
 * Uninstall handler for RoxyAPI.
 *
 * Runs when the user deletes the plugin from the WordPress admin Plugins screen.
 * Removes plugin options and cached transients. Leaves user data alone.
 *
 * @package RoxyAPI
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove what the plugin keeps on the current site.
 *
 * @return void
 */
function roxyapi_uninstall_site() {
	global $wpdb;
	delete_option( 'roxyapi_settings' );
	// The cache epoch is the token folded into every response-cache key. Dropping
	// it with the rest means a reinstall starts on a fresh namespace instead of
	// adopting entries the sweep below cannot reach, such as those held by a
	// persistent object cache.
	delete_option( 'roxyapi_cache_epoch' );
	$prefix = $wpdb->esc_like( 'roxyapi_' ) . '%';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall cleanup, no persistent caching needed.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '_transient_' . $prefix, '_transient_timeout_' . $prefix ) );
}

if ( is_multisite() ) {
	// Every subsite keeps its own settings, encrypted key included. Read the
	// network a page at a time so a large one never loads every site at once.
	$roxyapi_page = 0;
	do {
		$roxyapi_sites = get_sites(
			array(
				'fields'                 => 'ids',
				'number'                 => 100,
				'offset'                 => 100 * $roxyapi_page++,
				'update_site_meta_cache' => false,
			)
		);
		foreach ( $roxyapi_sites as $roxyapi_site ) {
			switch_to_blog( (int) $roxyapi_site );
			roxyapi_uninstall_site();
			restore_current_blog();
		}
		$roxyapi_full = count( $roxyapi_sites ) === 100;
	} while ( $roxyapi_full );
} else {
	roxyapi_uninstall_site();
}

// The setup-notice dismissal older versions kept per user, in one DELETE
// across every user rather than a loop that runs out of memory on big sites.
delete_metadata( 'user', 0, 'roxyapi_dismissed_setup', '', true );
