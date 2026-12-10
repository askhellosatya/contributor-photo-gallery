<?php
/**
 * Admin screens for Contributor Photo Gallery.
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page (guided setup and studio), its assets and AJAX handlers, and
 * the setup notice shown on other admin screens until a contributor is set.
 */
class CPGLRY_Admin {

	/**
	 * Settings page slug, also the top-level menu slug.
	 */
	const PAGE = 'contributor-photo-gallery';

	/**
	 * Screen id of the settings page.
	 */
	const SCREEN = 'toplevel_page_contributor-photo-gallery';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_setup_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CPGLRY_PLUGIN_PATH . 'contributor-photo-gallery.php' ), array( $this, 'add_plugin_action_links' ) );
		add_filter( 'removable_query_args', array( $this, 'removable_query_args' ) );

		add_action( 'wp_ajax_cpglry_dismiss_setup_notice', array( $this, 'ajax_dismiss_setup_notice' ) );
		add_action( 'wp_ajax_cpglry_refresh_preview', array( $this, 'ajax_refresh_preview' ) );
		add_action( 'wp_ajax_cpglry_lookup_contributor', array( $this, 'ajax_lookup_contributor' ) );
		add_action( 'wp_ajax_cpglry_refresh_albums', array( $this, 'ajax_refresh_albums' ) );
	}

	/**
	 * Register the admin menu.
	 */
	public function add_admin_menu() {
		add_menu_page(
			esc_html__( 'Contributor Photo Gallery', 'contributor-photo-gallery' ),
			esc_html__( 'Contributor Photo Gallery', 'contributor-photo-gallery' ),
			'manage_options',
			self::PAGE,
			array( $this, 'settings_page' ),
			'dashicons-camera',
			58
		);

		add_submenu_page(
			self::PAGE,
			esc_html__( 'Settings', 'contributor-photo-gallery' ),
			esc_html__( 'Settings', 'contributor-photo-gallery' ),
			'manage_options',
			self::PAGE,
			array( $this, 'settings_page' )
		);
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array $links Plugin action links.
	 * @return array
	 */
	public function add_plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'contributor-photo-gallery' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Drop the one-time "setup=done" flag from the address bar after it shows.
	 *
	 * @param array $args Query args WordPress removes from admin URLs.
	 * @return array
	 */
	public function removable_query_args( $args ) {
		$args[] = 'setup';
		return $args;
	}

	/**
	 * Register the option.
	 */
	public function admin_init() {
		register_setting( 'cpglry_settings', 'cpglry_options', array( 'sanitize_callback' => array( $this, 'validate_options' ) ) );
	}

	/**
	 * Enqueue the settings page assets, and the small notice script elsewhere.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function admin_enqueue_assets( $hook ) {
		if ( self::SCREEN !== $hook ) {
			if ( $this->setup_notice_needed() ) {
				wp_enqueue_script( 'cpg-admin-notice', CPGLRY_PLUGIN_URL . 'assets/js/notice.js', array( 'jquery' ), CPGLRY_VERSION, true );
				wp_localize_script( 'cpg-admin-notice', 'cpglryNotice', array( 'ajaxurl' => admin_url( 'admin-ajax.php' ) ) );
			}
			return;
		}

		// The preview renders the real gallery markup, so it needs the frontend styles.
		CPGLRY_Frontend::register_style();
		wp_enqueue_style( 'cpg-frontend' );
		wp_enqueue_style( 'cpg-admin', CPGLRY_PLUGIN_URL . 'assets/css/admin.css', array( 'cpg-frontend' ), CPGLRY_VERSION );
		wp_enqueue_script( 'cpg-admin', CPGLRY_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-i18n' ), CPGLRY_VERSION, true );
		// Album cards in the preview open in the lightbox, as on the site.
		CPGLRY_Frontend::enqueue_album_assets();

		wp_localize_script(
			'cpg-admin',
			'wpcpgadmin',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wpcpglry_admin_nonce' ),
			)
		);
		wp_set_script_translations( 'cpg-admin', 'contributor-photo-gallery' );
	}

	/**
	 * Whether the setup notice should show on other admin screens.
	 *
	 * @return bool
	 */
	private function setup_notice_needed() {
		$options = cpglry_get_plugin_options();
		return current_user_can( 'manage_options' )
			&& empty( $options['default_user_id'] )
			&& ! get_option( 'cpglry_setup_notice_dismissed', 0 );
	}

	/**
	 * Setup notice on other admin screens until a contributor is set.
	 * The settings page itself shows the guided setup instead.
	 */
	public function maybe_show_setup_notice() {
		$screen = get_current_screen();
		if ( ( $screen && self::SCREEN === $screen->id ) || ! $this->setup_notice_needed() ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible cpg-setup-core" data-cpg-nonce="<?php echo esc_attr( wp_create_nonce( 'cpglry_setup_nonce' ) ); ?>">
			<p>
				<strong><?php esc_html_e( 'Contributor Photo Gallery', 'contributor-photo-gallery' ); ?>:</strong>
				<?php esc_html_e( 'Connect your WordPress.org account to start showing your photos.', 'contributor-photo-gallery' ); ?>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ); ?>"><?php esc_html_e( 'Start setup', 'contributor-photo-gallery' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Sanitize settings. Shared by the option save and the live preview.
	 *
	 * @param array $input            Raw values.
	 * @param bool  $resolve_username Look up WordPress.org usernames (network call).
	 * @return array
	 */
	public static function sanitize_options( $input, $resolve_username = true ) {
		$defaults  = cpglry_get_default_options();
		$validated = array();

		$value = sanitize_text_field( $input['default_user_id'] ?? '' );
		if ( '' === $value ) {
			$validated['default_user_id'] = '';
		} elseif ( ctype_digit( $value ) ) {
			$validated['default_user_id'] = absint( $value );
		} elseif ( $resolve_username ) {
			$user_id                      = CPGLRY_API::get_photo_directory_user_id( $value );
			$validated['default_user_id'] = $user_id ? $user_id : '';
		} else {
			$validated['default_user_id'] = '';
		}

		$validated['default_per_page'] = max( 1, min( 50, absint( $input['default_per_page'] ?? $defaults['default_per_page'] ) ) );
		$validated['default_columns']  = max( 1, min( 6, absint( $input['default_columns'] ?? $defaults['default_columns'] ) ) );

		$validated['card_style']        = in_array( $input['card_style'] ?? '', array( 'default', 'polaroid', 'circle', 'fixed' ), true ) ? $input['card_style'] : 'default';
		$color                          = sanitize_hex_color( $input['card_bg_color'] ?? '' );
		$validated['card_bg_color']     = $color ? $color : '#ffffff';
		$validated['card_border_style'] = in_array( $input['card_border_style'] ?? '', array( 'none', 'solid', 'dashed', 'dotted' ), true ) ? $input['card_border_style'] : 'solid';
		$validated['card_border_width'] = max( 0, min( 10, absint( $input['card_border_width'] ?? 1 ) ) );
		$color                          = sanitize_hex_color( $input['card_border_color'] ?? '' );
		$validated['card_border_color'] = $color ? $color : '#e5e5e5';
		$validated['card_shadow_style'] = in_array( $input['card_shadow_style'] ?? '', array( 'none', 'subtle', 'medium', 'strong' ), true ) ? $input['card_shadow_style'] : 'subtle';

		$validated['show_captions']      = ! empty( $input['show_captions'] ) ? 1 : 0;
		$color                           = sanitize_hex_color( $input['caption_text_color'] ?? '' );
		$validated['caption_text_color'] = $color ? $color : '#0f1724';
		$validated['caption_alignment']  = in_array( $input['caption_alignment'] ?? '', array( 'left', 'center', 'right' ), true ) ? $input['caption_alignment'] : 'center';

		$validated = array_merge( $validated, self::sanitize_album_options( $input ) );

		$validated['cache_time']          = array_key_exists( absint( $input['cache_time'] ?? 0 ), self::cache_choices() ) ? absint( $input['cache_time'] ) : 3600;
		$validated['open_in_new_tab']     = ! empty( $input['open_in_new_tab'] ) ? 1 : 0;
		$validated['enable_lazy_loading'] = ! empty( $input['enable_lazy_loading'] ) ? 1 : 0;

		return $validated;
	}

	/**
	 * Sanitize the album settings.
	 *
	 * The settings screen sends the category rows it shows (album_listed, in
	 * their on-screen order) and the ones that are ticked (album_shown). The
	 * guided setup sends the saved values back as they are.
	 *
	 * @param array $input Raw values.
	 * @return array
	 */
	public static function sanitize_album_options( $input ) {
		$slugs = static function ( $value ) {
			return array_values( array_unique( array_filter( array_map( 'sanitize_title', array_map( 'strval', (array) $value ) ) ) ) );
		};

		$album = array(
			'display_mode' => in_array( $input['display_mode'] ?? '', array( 'grid', 'albums' ), true ) ? $input['display_mode'] : 'grid',
			'album_order'  => in_array( $input['album_order'] ?? '', array( 'count', 'name', 'custom' ), true ) ? $input['album_order'] : 'count',
		);

		if ( isset( $input['album_listed'] ) ) {
			$listed                      = $slugs( $input['album_listed'] );
			$album['album_hidden']       = array_values( array_diff( $listed, $slugs( $input['album_shown'] ?? array() ) ) );
			$album['album_custom_order'] = $listed;
		} else {
			$album['album_hidden']       = $slugs( $input['album_hidden'] ?? array() );
			$album['album_custom_order'] = $slugs( $input['album_custom_order'] ?? array() );
		}

		$album['album_covers'] = array();
		foreach ( (array) ( $input['album_covers'] ?? array() ) as $slug => $photo_id ) {
			$slug     = sanitize_title( (string) $slug );
			$photo_id = absint( $photo_id );
			if ( $slug && $photo_id ) {
				$album['album_covers'][ $slug ] = $photo_id;
			}
		}

		return $album;
	}

	/**
	 * Option sanitize callback.
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public function validate_options( $input ) {
		if ( ! is_array( $input ) ) {
			return cpglry_get_default_options();
		}

		$validated = self::sanitize_options( $input );

		if ( '' !== sanitize_text_field( $input['default_user_id'] ?? '' ) && '' === $validated['default_user_id'] ) {
			add_settings_error( 'cpglry_options', 'cpglry_user_not_found', esc_html__( 'That WordPress.org username could not be found. Check the spelling, or use your numeric user ID.', 'contributor-photo-gallery' ), 'error' );
		} else {
			add_settings_error( 'cpglry_options', 'settings_saved', esc_html__( 'Settings saved.', 'contributor-photo-gallery' ), 'updated' );
		}

		return $validated;
	}

	/**
	 * Cache duration choices, in seconds.
	 *
	 * @return array
	 */
	public static function cache_choices() {
		return array(
			300   => __( '5 minutes', 'contributor-photo-gallery' ),
			900   => __( '15 minutes', 'contributor-photo-gallery' ),
			1800  => __( '30 minutes', 'contributor-photo-gallery' ),
			3600  => __( '1 hour (recommended)', 'contributor-photo-gallery' ),
			7200  => __( '2 hours', 'contributor-photo-gallery' ),
			21600 => __( '6 hours', 'contributor-photo-gallery' ),
			86400 => __( '24 hours', 'contributor-photo-gallery' ),
		);
	}

	/**
	 * Number of published posts and pages that show a gallery (shortcode or block).
	 * Cached for an hour.
	 *
	 * @return int
	 */
	public static function get_gallery_page_count() {
		$count = get_transient( 'cpglry_gallery_pages' );
		if ( false !== $count ) {
			return absint( $count );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached in a transient above; no WP_Query equivalent for matching content.
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type NOT IN ( 'revision', 'nav_menu_item' ) AND ( post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s )",
				'%' . $wpdb->esc_like( '[cp_gallery' ) . '%',
				'%' . $wpdb->esc_like( '[wpcontrib_photos' ) . '%',
				'%' . $wpdb->esc_like( '<!-- wp:contributor-photo-gallery/gallery' ) . '%'
			)
		);

		set_transient( 'cpglry_gallery_pages', $count, HOUR_IN_SECONDS );
		return $count;
	}

	/**
	 * Render the settings page: the guided setup until a contributor is set
	 * (or when asked for again), the studio otherwise.
	 */
	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$cpglry_options = cpglry_get_plugin_options();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view switch.
		$cpglry_view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';

		if ( 'setup' === $cpglry_view || ( empty( $cpglry_options['default_user_id'] ) && 'studio' !== $cpglry_view ) ) {
			include CPGLRY_PLUGIN_PATH . 'templates/admin/setup.php';
			return;
		}

		$cpglry_profile = empty( $cpglry_options['default_user_id'] ) ? null : CPGLRY_API::get_contributor_profile( $cpglry_options['default_user_id'] );
		$cpglry_albums  = empty( $cpglry_options['default_user_id'] ) ? null : CPGLRY_Albums::get( $cpglry_options['default_user_id'], $cpglry_options['cache_time'] );
		$cpglry_pages   = self::get_gallery_page_count();
		include CPGLRY_PLUGIN_PATH . 'templates/admin/settings-page.php';
	}

	/**
	 * AJAX: dismiss the setup notice on other admin screens.
	 */
	public function ajax_dismiss_setup_notice() {
		check_ajax_referer( 'cpglry_setup_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'contributor-photo-gallery' ) ), 403 );
		}

		update_option( 'cpglry_setup_notice_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * AJAX: render the gallery with unsaved settings for the live preview.
	 */
	public function ajax_refresh_preview() {
		check_ajax_referer( 'wpcpglry_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'contributor-photo-gallery' ) ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in sanitize_options().
		$input   = isset( $_POST['cpglry_options'] ) && is_array( $_POST['cpglry_options'] ) ? wp_unslash( $_POST['cpglry_options'] ) : array();
		$options = self::sanitize_options( $input );

		if ( empty( $options['default_user_id'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Add a WordPress.org username or user ID to see the preview.', 'contributor-photo-gallery' ) ) );
		}

		if ( 'albums' === $options['display_mode'] ) {
			$html = CPGLRY_Frontend::render_albums( $options['default_user_id'], $options['default_columns'], $options );
			wp_send_json_success( array( 'html' => $html ) );
		}

		// Enough photos to fill two rows, at most 12, so the preview stays quick.
		$count  = min( $options['default_per_page'], 12, $options['default_columns'] * 2 );
		$photos = CPGLRY_API::get_photos( $options['default_user_id'], $count, $options['cache_time'] );

		if ( is_wp_error( $photos ) ) {
			wp_send_json_error( array( 'message' => $photos->get_error_message() ) );
		}
		if ( empty( $photos ) ) {
			wp_send_json_error( array( 'message' => __( 'No photos found for this contributor yet.', 'contributor-photo-gallery' ) ) );
		}

		$cpglry_photos  = $photos;
		$cpglry_options = $options;
		$atts           = array( 'columns' => $options['default_columns'] );

		ob_start();
		include CPGLRY_PLUGIN_PATH . 'templates/grid.php';
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}

	/**
	 * AJAX: find a contributor by WordPress.org username or user ID (guided setup).
	 */
	public function ajax_lookup_contributor() {
		check_ajax_referer( 'wpcpglry_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'contributor-photo-gallery' ) ), 403 );
		}

		$value = isset( $_POST['user'] ) ? sanitize_text_field( wp_unslash( $_POST['user'] ) ) : '';
		if ( '' === $value ) {
			wp_send_json_error( array( 'message' => __( 'Enter a WordPress.org username or user ID.', 'contributor-photo-gallery' ) ) );
		}

		$user_id = ctype_digit( $value ) ? absint( $value ) : CPGLRY_API::get_photo_directory_user_id( strtolower( $value ) );
		$profile = $user_id ? CPGLRY_API::get_contributor_profile( $user_id ) : null;

		if ( ! $user_id || is_wp_error( $profile ) ) {
			wp_send_json_error( array( 'message' => __( 'No WordPress.org photo contributor found with that name. Check the spelling, or use your numeric user ID.', 'contributor-photo-gallery' ) ) );
		}

		$thumbs = array();
		$photos = CPGLRY_API::get_photos( $user_id, 4, HOUR_IN_SECONDS );
		if ( is_array( $photos ) ) {
			foreach ( $photos as $photo ) {
				$url = $photo['_embedded']['wp:featuredmedia'][0]['media_details']['sizes']['medium']['source_url']
					?? $photo['_embedded']['wp:featuredmedia'][0]['source_url']
					?? '';
				if ( $url ) {
					$thumbs[] = esc_url_raw( $url );
				}
			}
		}

		wp_send_json_success(
			array(
				'id'     => $profile['id'],
				'name'   => $profile['name'],
				'link'   => $profile['link'],
				'avatar' => $profile['avatar'],
				'photos' => $profile['photos'],
				'thumbs' => $thumbs,
			)
		);
	}

	/**
	 * AJAX: fetch the contributor's photos from WordPress.org now ("Refresh
	 * photos now"). On failure the cached albums stay as they were.
	 */
	public function ajax_refresh_albums() {
		check_ajax_referer( 'wpcpglry_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'contributor-photo-gallery' ) ), 403 );
		}

		$options = cpglry_get_plugin_options();
		if ( empty( $options['default_user_id'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No contributor is set.', 'contributor-photo-gallery' ) ) );
		}

		// Fetch first, so a failure leaves every cache in place.
		$data = CPGLRY_Albums::refresh( $options['default_user_id'] );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error(
				array(
					/* translators: %s: error message. */
					'message' => sprintf( __( 'Photos could not be refreshed, so the saved ones are still shown. %s', 'contributor-photo-gallery' ), $data->get_error_message() ),
				)
			);
		}

		// The grid's cached photo lists and profile count follow the new data.
		CPGLRY_Cache::clear( false );

		$photos = count( $data['photos'] );
		$albums = count( $data['albums'] );
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: number of photos, such as "290 photos", 2: number of albums, such as "10 albums". */
					__( 'Photos refreshed: %1$s in %2$s.', 'contributor-photo-gallery' ),
					/* translators: %s: number of photos. */
					sprintf( _n( '%s photo', '%s photos', $photos, 'contributor-photo-gallery' ), number_format_i18n( $photos ) ),
					/* translators: %s: number of albums. */
					sprintf( _n( '%s album', '%s albums', $albums, 'contributor-photo-gallery' ), number_format_i18n( $albums ) )
				),
			)
		);
	}
}
