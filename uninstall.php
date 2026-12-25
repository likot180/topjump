<?php
/**
 * Removes all TopJump data when the plugin is deleted (per site on multisite).
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete the options of the current site.
 */
function topjump_uninstall_site() {
	delete_option( 'topjump_settings' );
	delete_option( 'topjump_db_version' );
}

if ( is_multisite() ) {
	$topjump_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $topjump_sites as $topjump_site_id ) {
		switch_to_blog( $topjump_site_id );
		topjump_uninstall_site();
		restore_current_blog();
	}
} else {
	topjump_uninstall_site();
}
