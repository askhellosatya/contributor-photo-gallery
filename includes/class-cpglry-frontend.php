<?php
/**
 * Frontend renderer for Contributor Photo Gallery.
 *
 * Enqueues frontend assets and renders shortcode output.
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CPGLRY_Frontend {
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Register the gallery stylesheet and its critical inline CSS once.
	 */
	public static function register_style() {
		if ( ! wp_style_is( 'cpg-frontend', 'registered' ) ) {
			wp_register_style( 'cpg-frontend', CPGLRY_PLUGIN_URL . 'assets/css/frontend.css', array(), CPGLRY_VERSION );
		}
		if ( ! wp_styles()->get_data( 'cpg-frontend', 'after' ) ) {
			wp_add_inline_style( 'cpg-frontend', self::get_critical_css() );
		}
	}

	/**
	 * Load the photo popup script. Only galleries with the popup turned on need it.
	 */
	private static function enqueue_popup() {
		if ( wp_script_is( 'cpg-popup' ) ) {
			return;
		}
		wp_enqueue_script( 'cpg-popup', CPGLRY_PLUGIN_URL . 'assets/js/popup.js', array(), CPGLRY_VERSION, true );
		wp_localize_script(
			'cpg-popup',
			'cpglryPopup',
			array(
				'close' => __( 'Close', 'contributor-photo-gallery' ),
				'view'  => __( 'View on WordPress.org', 'contributor-photo-gallery' ),
				'label' => __( 'Photo details', 'contributor-photo-gallery' ),
			)
		);
	}

	/**
	 * Load the stylesheet in the head only on pages whose content has a gallery.
	 * Galleries elsewhere (widgets, templates, archives) load it when they render.
	 */
	public function enqueue_frontend_assets() {
		self::register_style();
		if ( self::current_post_has_gallery() ) {
			wp_enqueue_style( 'cpg-frontend' );
		}
	}

	/**
	 * Whether the current singular post contains the shortcode or the block.
	 *
	 * @return bool
	 */
	private static function current_post_has_gallery() {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_post();
		if ( ! $post ) {
			return false;
		}
		return has_shortcode( $post->post_content, 'cp_gallery' )
			|| has_shortcode( $post->post_content, 'wpcontrib_photos' )
			|| has_block( 'contributor-photo-gallery/gallery', $post );
	}

	/**
	 * Small, critical grid CSS shared by the shortcode and the block editor preview.
	 *
	 * @return string
	 */
	public static function get_critical_css() {
		// Add small, critical inline CSS to guarantee columns behavior.
		$inline = '
            /* Contributor Photo Gallery - critical grid rules */
            .cpg-gallery-grid { display: grid; gap: 1rem; box-sizing: border-box; }
            .cpg-gallery-grid .cpg-photo-card { box-sizing: border-box; }
            .cpg-gallery-grid.columns-1 { grid-template-columns: repeat(1, 1fr); }
            .cpg-gallery-grid.columns-2 { grid-template-columns: repeat(2, 1fr); }
            .cpg-gallery-grid.columns-3 { grid-template-columns: repeat(3, 1fr); }
            .cpg-gallery-grid.columns-4 { grid-template-columns: repeat(4, 1fr); }
            .cpg-gallery-grid.columns-5 { grid-template-columns: repeat(5, 1fr); }
            .cpg-gallery-grid.columns-6 { grid-template-columns: repeat(6, 1fr); }

            body .cpg-gallery-grid.columns-1 { display: grid !important; grid-template-columns: repeat(1,1fr) }
            body .cpg-gallery-grid.columns-2 { display: grid !important; grid-template-columns: repeat(2,1fr) }
            body .cpg-gallery-grid.columns-3 { display: grid !important; grid-template-columns: repeat(3,1fr) }
            body .cpg-gallery-grid.columns-4 { display: grid !important; grid-template-columns: repeat(4,1fr) }
            body .cpg-gallery-grid.columns-5 { display: grid !important; grid-template-columns: repeat(5,1fr) }
            body .cpg-gallery-grid.columns-6 { display: grid !important; grid-template-columns: repeat(6,1fr) }

            @media (max-width: 480px) {
                .cpg-gallery-grid.columns-2,
                .cpg-gallery-grid.columns-3,
                .cpg-gallery-grid.columns-4,
                .cpg-gallery-grid.columns-5,
                .cpg-gallery-grid.columns-6 {
                    grid-template-columns: repeat(1, 1fr) !important;
                }
            }
        ';
		return $inline;
	}

	/**
	 * Static helper used by the global shortcode handler in the main plugin file.
	 * Renders the gallery using templates/grid.php which expects $cpglry_photos and $cpglry_options.
	 *
	 * @param array $atts      Shortcode attributes.
	 * @param array $overrides Styling options for this gallery only (option key => value),
	 *                         such as the block's card style; unset keys use the saved settings.
	 * @return string
	 */
	public static function render_shortcode( $atts = array(), $overrides = array() ) {
		$cpglry_options = array_merge( cpglry_get_plugin_options(), cpglry_sanitize_style_overrides( $overrides ) );

		// Shortcode attrs override options.
		$atts = shortcode_atts(
			array(
				'per_page' => $cpglry_options['default_per_page'],
				'columns'  => $cpglry_options['default_columns'],
				'user_id'  => $cpglry_options['default_user_id'],
			),
			$atts,
			'cp_gallery'
		);

		$user_id  = sanitize_text_field( ! empty( $atts['user_id'] ) ? $atts['user_id'] : $cpglry_options['default_user_id'] );
		$per_page = max( 1, min( 50, intval( $atts['per_page'] ) ) );
		$columns  = max( 1, min( 6, intval( $atts['columns'] ?? $cpglry_options['default_columns'] ) ) );

		if ( empty( $user_id ) ) {
			return '<div class="cpg-shortcode-error">Please configure a User ID in the plugin settings.</div>';
		}

		$cpglry_photos = CPGLRY_API::get_photos( $user_id, $per_page, $cpglry_options['cache_time'] );

		if ( is_wp_error( $cpglry_photos ) ) {
			return '<div class="cpg-shortcode-error">' . esc_html( $cpglry_photos->get_error_message() ) . '</div>';
		}

		$atts['columns'] = $columns;

		// Make sure the styles load wherever the gallery is shown.
		self::register_style();
		wp_enqueue_style( 'cpg-frontend' );
		if ( ! empty( $cpglry_options['enable_popup'] ) ) {
			self::enqueue_popup();
		}

		ob_start();
		include CPGLRY_PLUGIN_PATH . 'templates/grid.php';
		return ob_get_clean();
	}
}
