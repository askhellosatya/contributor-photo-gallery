<?php
/**
 * API helpers for Contributor Photo Gallery.
 *
 * Contains methods for fetching photos and resolving author IDs from WordPress.org/photos.
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CPGLRY_API {

	public static function get_photos( $user_id, $per_page, $cache_time ) {
		$cache_key = 'cpglry_photos_' . md5( $user_id . '_' . $per_page );
		$photos    = get_transient( $cache_key );
		if ( false !== $photos ) {
			return $photos;
		}
		$api_url = add_query_arg(
			array(
				'author'   => $user_id,
				'per_page' => $per_page,
				'_embed'   => 'wp:featuredmedia',
			),
			'https://wordpress.org/photos/wp-json/wp/v2/photos/'
		);

		$response = wp_safe_remote_get( $api_url, array( 'timeout' => 15 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body   = wp_remote_retrieve_body( $response );
		$photos = json_decode( $body, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new WP_Error( 'json_error', esc_html__( 'Invalid response from API', 'contributor-photo-gallery' ) );
		}

		set_transient( $cache_key, $photos, $cache_time );
		return $photos;
	}

	/**
	 * Most contributors one gallery can show.
	 */
	const MAX_CONTRIBUTORS = 20;

	/**
	 * Split a comma-separated list of usernames and user IDs.
	 *
	 * @param string|int $value List, such as "alice, bob, 21053005".
	 * @return string[]
	 */
	public static function split_contributors( $value ) {
		$names = array_map( 'trim', explode( ',', (string) $value ) );
		$names = array_filter(
			$names,
			static function ( $name ) {
				return '' !== $name;
			}
		);
		return array_values( array_unique( $names ) );
	}

	/**
	 * Turn a comma-separated list of usernames and user IDs into user IDs.
	 *
	 * @param string|int $value List of contributors.
	 * @return string|WP_Error Comma-separated user IDs, or an error naming the unknown usernames.
	 */
	public static function resolve_contributors( $value ) {
		$names = self::split_contributors( $value );
		if ( count( $names ) > self::MAX_CONTRIBUTORS ) {
			return new WP_Error(
				'cpglry_too_many_users',
				/* translators: %d: largest number of contributors. */
				sprintf( __( 'A gallery can show up to %d contributors.', 'contributor-photo-gallery' ), self::MAX_CONTRIBUTORS )
			);
		}

		$ids     = array();
		$unknown = array();
		foreach ( $names as $name ) {
			$id = ctype_digit( $name ) ? absint( $name ) : self::get_photo_directory_user_id( strtolower( $name ) );
			if ( $id ) {
				$ids[] = absint( $id );
			} else {
				$unknown[] = $name;
			}
		}

		if ( $unknown || ! $ids ) {
			return new WP_Error(
				'cpglry_user_not_found',
				/* translators: %s: the usernames that were not found. */
				sprintf( __( 'Could not find these WordPress.org contributors: %s. Check the spelling, or use the numeric user ID.', 'contributor-photo-gallery' ), implode( ', ', $unknown ? $unknown : array( (string) $value ) ) )
			);
		}

		return implode( ',', array_unique( $ids ) );
	}

	/**
	 * Combined profile of one or more contributors, for the admin screens.
	 *
	 * @param string $user_ids Comma-separated user IDs.
	 * @return array|WP_Error Same keys as get_contributor_profile().
	 */
	public static function get_team_profile( $user_ids ) {
		$profiles = array();
		foreach ( self::split_contributors( $user_ids ) as $user_id ) {
			$profile = self::get_contributor_profile( absint( $user_id ) );
			if ( is_wp_error( $profile ) ) {
				return $profile;
			}
			$profiles[] = $profile;
		}

		if ( ! $profiles ) {
			return new WP_Error( 'cpglry_no_user', __( 'No contributor is set.', 'contributor-photo-gallery' ) );
		}
		if ( 1 === count( $profiles ) ) {
			return $profiles[0];
		}

		$counts = array_column( $profiles, 'photos' );

		return array(
			'id'     => implode( ',', array_column( $profiles, 'id' ) ),
			'name'   => implode( ', ', array_column( $profiles, 'name' ) ),
			'slug'   => '',
			'link'   => 'https://wordpress.org/photos/',
			'avatar' => $profiles[0]['avatar'],
			'photos' => in_array( null, $counts, true ) ? null : array_sum( $counts ),
		);
	}

	/**
	 * Get WordPress.org photo directory user ID.
	 *
	 * @param string $username Username.
	 * @return int|false
	 */
	public static function get_photo_directory_user_id( $username ) {
		// Sanitize username and build a stable transient key.
		$username = sanitize_text_field( (string) $username );
		if ( $username === '' ) {
			return false;
		}

		$transient_key = 'cpglry_author_id_' . md5( $username );

		$user_id = get_transient( $transient_key );

		if ( false !== $user_id ) {
			return $user_id;
		}

		$url = 'https://wordpress.org/photos/author/' . rawurlencode( $username ) . '/';

		$response = wp_safe_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== intval( $code ) ) {
			return false;
		}

		$content = wp_remote_retrieve_body( $response );
		if ( empty( $content ) || ! is_string( $content ) ) {
			return false;
		}

		// Look for author-<id> class anywhere in the returned HTML.
		if ( preg_match( '/author-(\d+)/i', $content, $matches ) ) {
			$found = absint( $matches[1] );
			if ( $found ) {
				set_transient( $transient_key, $found, WEEK_IN_SECONDS );
				return $found;
			}
		}

		return false;
	}

	/**
	 * Public profile of a WordPress.org photo contributor: name, profile link,
	 * avatar and number of published photos. Cached for 12 hours.
	 *
	 * @param int $user_id WordPress.org user ID.
	 * @return array|WP_Error Keys: id, name, slug, link, avatar, photos.
	 */
	public static function get_contributor_profile( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return new WP_Error( 'cpglry_no_user', __( 'No contributor is set.', 'contributor-photo-gallery' ) );
		}

		$cache_key = 'cpglry_profile_' . $user_id;
		$profile   = get_transient( $cache_key );
		if ( is_array( $profile ) ) {
			return $profile;
		}

		$response = wp_safe_remote_get(
			add_query_arg( '_fields', 'id,name,slug,link,avatar_urls', 'https://wordpress.org/photos/wp-json/wp/v2/users/' . $user_id ),
			array( 'timeout' => 15 )
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'cpglry_user_not_found', __( 'That WordPress.org contributor could not be found.', 'contributor-photo-gallery' ) );
		}

		$user = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $user ) || empty( $user['id'] ) ) {
			return new WP_Error( 'cpglry_user_not_found', __( 'That WordPress.org contributor could not be found.', 'contributor-photo-gallery' ) );
		}

		$profile = array(
			'id'     => absint( $user['id'] ),
			'name'   => isset( $user['name'] ) ? sanitize_text_field( $user['name'] ) : '',
			'slug'   => isset( $user['slug'] ) ? sanitize_title( $user['slug'] ) : '',
			'link'   => isset( $user['link'] ) ? esc_url_raw( $user['link'] ) : '',
			'avatar' => isset( $user['avatar_urls']['96'] ) ? esc_url_raw( $user['avatar_urls']['96'] ) : '',
			'photos' => self::get_photo_count( $user_id ),
		);

		set_transient( $cache_key, $profile, 12 * HOUR_IN_SECONDS );
		return $profile;
	}

	/**
	 * Number of published photos by a contributor, from the API's total header.
	 *
	 * @param int $user_id WordPress.org user ID.
	 * @return int|null Null when the count couldn't be fetched.
	 */
	public static function get_photo_count( $user_id ) {
		$response = wp_safe_remote_get(
			add_query_arg(
				array(
					'author'   => absint( $user_id ),
					'per_page' => 1,
					'_fields'  => 'id',
				),
				'https://wordpress.org/photos/wp-json/wp/v2/photos/'
			),
			array( 'timeout' => 15 )
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}
		return absint( wp_remote_retrieve_header( $response, 'x-wp-total' ) );
	}
}
