<?php
/**
 * Cache utilities for Contributor Photo Gallery.
 *
 * Handles clearing transient-based caches used by the plugin.
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the plugin's cached data.
 */
class CPGLRY_Cache {

	/**
	 * Delete cached photo lists, contributor profiles and the gallery page count.
	 */
	public static function clear() {
		global $wpdb;

		delete_transient( 'cpglry_gallery_pages' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$transient_names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_cpglry_photos_' ) . '%',
				$wpdb->esc_like( '_transient_cpglry_profile_' ) . '%'
			)
		);

		foreach ( (array) $transient_names as $transient_name ) {
			// Stored names are like "_transient_cpglry_photos_<hash>".
			delete_transient( substr( $transient_name, strlen( '_transient_' ) ) );
		}
	}
}
