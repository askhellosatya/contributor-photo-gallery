<?php
/**
 * Albums: a contributor's photos grouped by Photo Directory category.
 *
 * Every photo of a contributor is fetched once, grouped by category and kept
 * in one transient per contributor. Expired data is still served while a
 * background event refreshes it, so visitors never wait on WordPress.org.
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches, caches, filters and orders a contributor's category albums.
 */
class CPGLRY_Albums {

	/**
	 * Cron hook that refreshes one contributor's albums in the background.
	 */
	const REFRESH_HOOK = 'cpglry_refresh_albums';

	/**
	 * Transient holding the Photo Directory category list.
	 */
	const CATEGORIES_KEY = 'cpglry_photo_categories';

	/**
	 * Prefix of the per-contributor album transients.
	 */
	const PREFIX = 'cpglry_albums_';

	/**
	 * Photos per API request (the API's maximum).
	 */
	const PER_PAGE = 100;

	/**
	 * Most API pages fetched for one contributor (2,000 photos).
	 */
	const MAX_PAGES = 20;

	/**
	 * How long album data stays stored. Older data is still shown while it
	 * refreshes; this only bounds how long an unused contributor's data stays.
	 */
	const STORE_TIME = MONTH_IN_SECONDS;

	/**
	 * Hook the background refresh and the contributor-change cleanup.
	 */
	public function __construct() {
		add_action( self::REFRESH_HOOK, array( __CLASS__, 'scheduled_refresh' ) );
		add_action( 'update_option_cpglry_options', array( __CLASS__, 'on_options_updated' ), 10, 2 );
	}

	/**
	 * Album data for a contributor, from the cache when there is one.
	 *
	 * Expired data is returned as is and a background refresh is scheduled.
	 * WordPress.org is only asked directly when nothing is cached.
	 *
	 * @param int|string $user_id    WordPress.org user ID.
	 * @param int        $cache_time Seconds before the data counts as expired.
	 * @return array|WP_Error Keys: time, albums (slug => album), photos (id => photo).
	 */
	public static function get( $user_id, $cache_time ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return new WP_Error( 'cpglry_no_user', __( 'No contributor is set.', 'contributor-photo-gallery' ) );
		}

		$data = self::get_cached( $user_id );
		if ( $data ) {
			if ( $data['time'] + absint( $cache_time ) < time() && ! wp_next_scheduled( self::REFRESH_HOOK, array( $user_id ) ) ) {
				wp_schedule_single_event( time(), self::REFRESH_HOOK, array( $user_id ) );
			}
			return $data;
		}

		$data = self::fetch( $user_id );
		if ( ! is_wp_error( $data ) ) {
			self::store( $user_id, $data );
		}
		return $data;
	}

	/**
	 * Cached album data, without asking WordPress.org or scheduling anything.
	 *
	 * @param int $user_id WordPress.org user ID.
	 * @return array|null
	 */
	public static function get_cached( $user_id ) {
		$data = get_transient( self::PREFIX . absint( $user_id ) );
		return is_array( $data ) && isset( $data['time'], $data['albums'], $data['photos'] ) ? $data : null;
	}

	/**
	 * Background refresh event.
	 *
	 * @param int $user_id WordPress.org user ID.
	 */
	public static function scheduled_refresh( $user_id ) {
		self::refresh( $user_id );
	}

	/**
	 * Fetch fresh data and store it. A failed fetch keeps the previous data.
	 * Runs from the background event and from "Refresh photos now".
	 *
	 * @param int $user_id WordPress.org user ID.
	 * @return array|WP_Error The new data, or the error that kept the old data.
	 */
	public static function refresh( $user_id ) {
		$user_id = absint( $user_id );
		$data    = self::fetch( $user_id );
		if ( ! is_wp_error( $data ) ) {
			self::store( $user_id, $data );
		}
		return $data;
	}

	/**
	 * Delete one contributor's album data.
	 *
	 * @param int $user_id WordPress.org user ID.
	 */
	public static function forget( $user_id ) {
		$user_id = absint( $user_id );
		delete_transient( self::PREFIX . $user_id );
		wp_clear_scheduled_hook( self::REFRESH_HOOK, array( $user_id ) );
	}

	/**
	 * Drop the old contributor's albums when the contributor changes.
	 *
	 * @param mixed $old_value Previous option value.
	 * @param mixed $value     New option value.
	 */
	public static function on_options_updated( $old_value, $value ) {
		$old_user = is_array( $old_value ) ? absint( $old_value['default_user_id'] ?? 0 ) : 0;
		$new_user = is_array( $value ) ? absint( $value['default_user_id'] ?? 0 ) : 0;
		if ( $old_user && $old_user !== $new_user ) {
			self::forget( $old_user );
		}
	}

	/**
	 * Store album data for a contributor.
	 *
	 * @param int   $user_id WordPress.org user ID.
	 * @param array $data    Album data from fetch().
	 */
	private static function store( $user_id, $data ) {
		set_transient( self::PREFIX . absint( $user_id ), $data, self::STORE_TIME );
	}

	/**
	 * Photo Directory categories, cached for a week.
	 *
	 * @return array|WP_Error Term ID => array with name and slug.
	 */
	public static function get_categories() {
		$categories = get_transient( self::CATEGORIES_KEY );
		if ( is_array( $categories ) && $categories ) {
			return $categories;
		}

		$response = wp_safe_remote_get(
			add_query_arg(
				array(
					'per_page' => 100,
					'_fields'  => 'id,name,slug',
				),
				'https://wordpress.org/photos/wp-json/wp/v2/photo-categories'
			),
			array( 'timeout' => 15 )
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$terms = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) || ! is_array( $terms ) || ! $terms ) {
			return new WP_Error( 'cpglry_categories', __( 'Photo categories could not be loaded from WordPress.org.', 'contributor-photo-gallery' ) );
		}

		$categories = array();
		foreach ( $terms as $term ) {
			if ( empty( $term['id'] ) || empty( $term['slug'] ) ) {
				continue;
			}
			$categories[ absint( $term['id'] ) ] = array(
				// The API returns names with HTML entities, such as "Food &amp; Drink".
				'name' => sanitize_text_field( html_entity_decode( (string) ( $term['name'] ?? $term['slug'] ), ENT_QUOTES, 'UTF-8' ) ),
				'slug' => sanitize_title( $term['slug'] ),
			);
		}

		set_transient( self::CATEGORIES_KEY, $categories, WEEK_IN_SECONDS );
		return $categories;
	}

	/**
	 * Fetch all of a contributor's photos and group them by category.
	 * Any failed request fails the whole fetch, so an incomplete set is never cached.
	 *
	 * @param int $user_id WordPress.org user ID.
	 * @return array|WP_Error
	 */
	private static function fetch( $user_id ) {
		$categories = self::get_categories();
		if ( is_wp_error( $categories ) ) {
			return $categories;
		}

		// The first page says how many pages there are; the rest load in parallel.
		$first = wp_safe_remote_get( self::page_url( $user_id, 1 ), array( 'timeout' => 20 ) );
		if ( is_wp_error( $first ) ) {
			return $first;
		}
		$items = self::parse_page( (int) wp_remote_retrieve_response_code( $first ), wp_remote_retrieve_body( $first ) );
		if ( is_wp_error( $items ) ) {
			return $items;
		}
		$pages = min( self::MAX_PAGES, max( 1, absint( wp_remote_retrieve_header( $first, 'x-wp-totalpages' ) ) ) );
		$all   = array( $items );
		if ( $pages > 1 ) {
			$rest = self::fetch_pages( $user_id, range( 2, $pages ) );
			if ( is_wp_error( $rest ) ) {
				return $rest;
			}
			$all = array_merge( $all, $rest );
		}

		$photos = array();
		$albums = array();
		foreach ( $all as $items ) {
			foreach ( $items as $item ) {
				$photo = self::slim_photo( $item );
				if ( ! $photo ) {
					continue;
				}
				$photos[ $photo['id'] ] = $photo;

				// A photo in several categories shows in each of those albums.
				foreach ( (array) ( $item['photo-categories'] ?? array() ) as $term_id ) {
					$term_id = absint( $term_id );
					if ( ! isset( $categories[ $term_id ] ) ) {
						continue;
					}
					$slug = $categories[ $term_id ]['slug'];
					if ( ! isset( $albums[ $slug ] ) ) {
						$albums[ $slug ] = array(
							'slug'   => $slug,
							'name'   => $categories[ $term_id ]['name'],
							'photos' => array(),
						);
					}
					$albums[ $slug ]['photos'][] = $photo['id'];
				}
			}
		}

		// Newest photo first in every album; the first one is the default cover.
		foreach ( $albums as $slug => $album ) {
			usort(
				$album['photos'],
				static function ( $a, $b ) use ( $photos ) {
					return $photos[ $b ]['date'] <=> $photos[ $a ]['date'];
				}
			);
			$albums[ $slug ]['photos'] = array_values( array_unique( $album['photos'] ) );
		}

		return array(
			'time'   => time(),
			'albums' => $albums,
			'photos' => $photos,
		);
	}

	/**
	 * API URL of one page of a contributor's photos.
	 *
	 * @param int $user_id WordPress.org user ID.
	 * @param int $page    Page number, from 1.
	 * @return string
	 */
	private static function page_url( $user_id, $page ) {
		return add_query_arg(
			array(
				'author'   => absint( $user_id ),
				'per_page' => self::PER_PAGE,
				'page'     => absint( $page ),
				'_embed'   => 'wp:featuredmedia',
				'_fields'  => 'id,date,link,content,photo-categories,_links.wp:featuredmedia,_embedded',
			),
			'https://wordpress.org/photos/wp-json/wp/v2/photos/'
		);
	}

	/**
	 * Decode one page of photos.
	 *
	 * @param int    $code HTTP status code.
	 * @param string $body Response body.
	 * @return array|WP_Error Photos from the API.
	 */
	private static function parse_page( $code, $body ) {
		$items = json_decode( (string) $body, true );
		if ( 200 !== $code || ! is_array( $items ) ) {
			return new WP_Error( 'cpglry_photos', __( 'Photos could not be loaded from WordPress.org.', 'contributor-photo-gallery' ) );
		}
		return $items;
	}

	/**
	 * Fetch several pages of photos, a few at a time in parallel.
	 *
	 * @param int   $user_id WordPress.org user ID.
	 * @param int[] $pages   Page numbers.
	 * @return array|WP_Error One list of photos per page, or the first error.
	 */
	private static function fetch_pages( $user_id, $pages ) {
		$requests = class_exists( '\\WpOrg\\Requests\\Requests' ) ? '\\WpOrg\\Requests\\Requests' : ( class_exists( 'Requests' ) ? 'Requests' : '' );
		$results  = array();

		// Parallel requests skip the WordPress HTTP API, so use it page by page
		// whenever the site configures it: a proxy, blocked external requests,
		// or a pre_http_request filter. Also without the Requests library.
		$proxy = new WP_HTTP_Proxy();
		if ( ! $requests || $proxy->is_enabled() || ( defined( 'WP_HTTP_BLOCK_EXTERNAL' ) && WP_HTTP_BLOCK_EXTERNAL ) || has_filter( 'pre_http_request' ) ) {
			foreach ( $pages as $page ) {
				$response = wp_safe_remote_get( self::page_url( $user_id, $page ), array( 'timeout' => 20 ) );
				if ( is_wp_error( $response ) ) {
					return $response;
				}
				$items = self::parse_page( (int) wp_remote_retrieve_response_code( $response ), wp_remote_retrieve_body( $response ) );
				if ( is_wp_error( $items ) ) {
					return $items;
				}
				$results[] = $items;
			}
			return $results;
		}

		$options = array(
			'timeout'   => 20,
			'useragent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
			'verify'    => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
		);
		foreach ( array_chunk( $pages, 5 ) as $chunk ) {
			$batch = array();
			foreach ( $chunk as $page ) {
				$batch[] = array( 'url' => self::page_url( $user_id, $page ) );
			}
			foreach ( call_user_func( array( $requests, 'request_multiple' ), $batch, $options ) as $response ) {
				// A failed request comes back as an exception object without a status code.
				if ( ! is_object( $response ) || ! isset( $response->status_code ) ) {
					return new WP_Error( 'cpglry_photos', __( 'Photos could not be loaded from WordPress.org.', 'contributor-photo-gallery' ) );
				}
				$items = self::parse_page( (int) $response->status_code, (string) $response->body );
				if ( is_wp_error( $items ) ) {
					return $items;
				}
				$results[] = $items;
			}
		}
		return $results;
	}

	/**
	 * Keep only the fields the albums show.
	 *
	 * @param array $item Photo from the API.
	 * @return array|null Keys: id, date, link, title, cover, src, thumb. Null without an image.
	 */
	private static function slim_photo( $item ) {
		$media = $item['_embedded']['wp:featuredmedia'][0] ?? array();
		$sizes = $media['media_details']['sizes'] ?? array();
		$full  = $sizes['full']['source_url'] ?? ( $media['source_url'] ?? '' );
		$large = $sizes['large']['source_url'] ?? $full;
		if ( empty( $item['id'] ) || ! $large ) {
			return null;
		}

		return array(
			'id'    => absint( $item['id'] ),
			'date'  => (int) strtotime( (string) ( $item['date'] ?? '' ) ),
			'link'  => esc_url_raw( (string) ( $item['link'] ?? '' ) ),
			// Same text the grid uses for alt text and captions.
			'title' => sanitize_text_field( html_entity_decode( wp_strip_all_tags( (string) ( $item['content']['rendered'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) ),
			'cover' => esc_url_raw( $large ),
			'src'   => esc_url_raw( $sizes['1536x1536']['source_url'] ?? $large ),
			'thumb' => esc_url_raw( $sizes['thumbnail']['source_url'] ?? ( $sizes['medium']['source_url'] ?? $large ) ),
		);
	}

	/**
	 * The albums to show: filtered, ordered and with their covers picked.
	 *
	 * @param array      $data    Album data from get().
	 * @param array      $options Plugin options (album_hidden, album_order, album_custom_order, album_covers).
	 * @param array|null $only    Category slugs to show (shortcode or block), or null for the saved selection.
	 * @param string     $order   'count', 'name' or 'custom'; empty for the saved order.
	 * @return array List of albums with slug, name, photos (ids) and cover (id).
	 */
	public static function prepare( $data, $options, $only = null, $order = '' ) {
		$albums = $data['albums'];

		if ( null !== $only ) {
			$albums = array_intersect_key( $albums, array_flip( $only ) );
		} else {
			$albums = array_diff_key( $albums, array_flip( (array) ( $options['album_hidden'] ?? array() ) ) );
		}

		$order  = $order ? $order : ( $options['album_order'] ?? 'count' );
		$albums = self::sort( $albums, $order, (array) ( $options['album_custom_order'] ?? array() ) );

		$covers = (array) ( $options['album_covers'] ?? array() );
		foreach ( $albums as $i => $album ) {
			$cover = absint( $covers[ $album['slug'] ] ?? 0 );
			if ( ! $cover || ! in_array( $cover, $album['photos'], true ) ) {
				$cover = $album['photos'][0];
			}
			$albums[ $i ]['cover'] = $cover;
		}

		return $albums;
	}

	/**
	 * Sort albums.
	 *
	 * @param array  $albums Slug => album.
	 * @param string $order  'count' (most photos first), 'name' or 'custom'.
	 * @param array  $custom Slugs in the custom order; albums not in it follow, most photos first.
	 * @return array List of albums.
	 */
	public static function sort( $albums, $order, $custom = array() ) {
		$position = array_flip( array_values( $custom ) );
		$albums   = array_values( $albums );

		usort(
			$albums,
			static function ( $a, $b ) use ( $order, $position ) {
				if ( 'name' === $order ) {
					return strnatcasecmp( $a['name'], $b['name'] );
				}
				if ( 'custom' === $order ) {
					$pa = $position[ $a['slug'] ] ?? PHP_INT_MAX;
					$pb = $position[ $b['slug'] ] ?? PHP_INT_MAX;
					if ( $pa !== $pb ) {
						return $pa <=> $pb;
					}
				}
				$by_count = count( $b['photos'] ) <=> count( $a['photos'] );
				return $by_count ? $by_count : strnatcasecmp( $a['name'], $b['name'] );
			}
		);

		return $albums;
	}
}
