<?php
/**
 * Plugin uninstall cleanup for Contributor Photo Gallery.
 *
 * Removes the plugin's settings and cached WordPress.org data, including
 * what earlier versions stored under older names. On multisite, every site
 * is cleaned.
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete this plugin's options and transients on the current site.
 */
function cpglry_uninstall_site() {
	global $wpdb;

	$options = array(
		'cpglry_options',
		'cpglry_setup_notice_dismissed',
		'cpglry_shortcode_notice_dismissed',
		'cpglry_new_shortcode_notice_shown',
		// Earlier versions.
		'cpg_options',
		'cpg_setup_notice_dismissed',
		'cpg_shortcode_notice_dismissed',
		'cpg_new_shortcode_notice_shown',
		'wporg_photos_grid_options',
		'wpcontributorphoto_options',
	);
	foreach ( $options as $option ) {
		delete_option( $option );
	}

	delete_transient( 'cpglry_gallery_pages' );
	delete_transient( 'cpglry_photo_categories' );

	// Background album refreshes.
	wp_unschedule_hook( 'cpglry_refresh_albums' );

	// Cached photo lists, albums, contributor profiles and username lookups, current and older prefixes.
	$prefixes = array( 'cpglry_photos_', 'cpglry_albums_', 'cpglry_profile_', 'cpglry_author_id_', 'cpg_photos_', 'wporg_photos_', 'wpcontrib_photos_' );
	foreach ( $prefixes as $prefix ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $prefix ) . '%'
			)
		);

		foreach ( (array) $names as $name ) {
			// Stored names look like "_transient_cpglry_photos_<hash>"; this also removes the timeout row.
			delete_transient( substr( $name, strlen( '_transient_' ) ) );
		}
	}
}

if ( is_multisite() ) {
	$cpglry_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $cpglry_site_ids as $cpglry_site_id ) {
		switch_to_blog( $cpglry_site_id );
		cpglry_uninstall_site();
		restore_current_blog();
	}
} else {
	cpglry_uninstall_site();
}
