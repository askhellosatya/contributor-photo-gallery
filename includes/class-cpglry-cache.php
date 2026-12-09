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

class CPGLRY_Cache {

	/**
	 * Delete cached photo lists, contributor profiles, the gallery page count
	 * and, unless asked not to, the albums and the photo category list.
	 *
	 * @param bool $albums Also delete album data and categories.
	 */
	public static function clear( $albums = true ) {
		global $wpdb;

		delete_transient( 'cpglry_gallery_pages' );

		$prefixes = array( 'cpglry_photos_', 'cpglry_profile_' );
		if ( $albums ) {
			$prefixes[] = 'cpglry_albums_';
			delete_transient( 'cpglry_photo_categories' );
		}
		$where = implode( ' OR ', array_fill( 0, count( $prefixes ), 'option_name LIKE %s' ) );
		$likes = array();
		foreach ( $prefixes as $prefix ) {
			$likes[] = $wpdb->esc_like( '_transient_' . $prefix ) . '%';
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $where only holds placeholders.
		$transient_names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE {$where}", $likes ) );

		foreach ( (array) $transient_names as $transient_name ) {
			// Stored names are like "_transient_cpglry_photos_<hash>".
			delete_transient( substr( $transient_name, strlen( '_transient_' ) ) );
		}
	}
}
