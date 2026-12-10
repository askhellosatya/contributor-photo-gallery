<?php
/**
 * Gutenberg block: Contributor Photo Gallery.
 *
 * A dynamic block that reuses the shortcode renderer, so the block, the
 * [cp_gallery] shortcode and the legacy [wpcontrib_photos] shortcode always
 * produce the same markup and use the same settings.
 *
 * @package Contributor_Photo_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CPGLRY_Block {

	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_album_data' ) );
	}

	/**
	 * Register assets and the block type.
	 */
	public function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		// Frontend stylesheet, shared with the shortcode. Registering it here lets
		// block.json load it in the editor preview. On the front end it loads only
		// where a gallery renders.
		CPGLRY_Frontend::register_style();

		wp_register_script(
			'cpglry-block-editor',
			CPGLRY_PLUGIN_URL . 'blocks/gallery/index.js',
			array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			CPGLRY_VERSION,
			true
		);

		$options = cpglry_get_plugin_options();
		wp_localize_script(
			'cpglry-block-editor',
			'cpglryBlockSettings',
			array(
				'userId'      => (string) $options['default_user_id'],
				'perPage'     => (int) $options['default_per_page'],
				'columns'     => (int) $options['default_columns'],
				// The plugin settings each style control falls back to.
				'styles'      => array(
					'cardStyle'        => $options['card_style'],
					'cardBgColor'      => $options['card_bg_color'],
					'borderStyle'      => $options['card_border_style'],
					'borderWidth'      => (int) $options['card_border_width'],
					'borderColor'      => $options['card_border_color'],
					'shadowStyle'      => $options['card_shadow_style'],
					'showCaptions'     => (bool) $options['show_captions'],
					'captionColor'     => $options['caption_text_color'],
					'captionAlignment' => $options['caption_alignment'],
					'openInNewTab'     => (bool) $options['open_in_new_tab'],
					'lazyLoading'      => (bool) $options['enable_lazy_loading'],
				),
				'displayMode' => $options['display_mode'],
				'albumOrder'  => $options['album_order'],
				'settingsUrl' => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=contributor-photo-gallery' ) : '',
			)
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'cpglry-block-editor', 'contributor-photo-gallery' );
		}

		register_block_type(
			CPGLRY_PLUGIN_PATH . 'blocks/gallery',
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Render the block on the frontend and in the editor preview.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$atts = array();

		if ( ! empty( $attributes['userId'] ) ) {
			$user = sanitize_text_field( $attributes['userId'] );

			// The API needs a numeric ID; resolve WordPress.org usernames the same
			// way the settings screen does (the result is cached in a transient).
			if ( ! ctype_digit( $user ) ) {
				$resolved = CPGLRY_API::get_photo_directory_user_id( strtolower( $user ) );
				if ( empty( $resolved ) || is_wp_error( $resolved ) ) {
					return sprintf(
						'<div %1$s><div class="cpg-shortcode-error">%2$s</div></div>',
						$this->wrapper_attributes(),
						esc_html__( 'Could not find that WordPress.org username. Check the spelling or use the numeric user ID.', 'contributor-photo-gallery' )
					);
				}
				$user = (string) $resolved;
			}

			$atts['user_id'] = $user;
		}
		if ( ! empty( $attributes['perPage'] ) ) {
			$atts['per_page'] = absint( $attributes['perPage'] );
		}
		if ( ! empty( $attributes['columns'] ) ) {
			$atts['columns'] = absint( $attributes['columns'] );
		}

		if ( ! empty( $attributes['displayMode'] ) ) {
			$atts['layout'] = 'albums' === $attributes['displayMode'] ? 'albums' : 'grid';
		}
		if ( isset( $attributes['albumCategories'] ) && is_array( $attributes['albumCategories'] ) ) {
			$categories = array_filter( array_map( 'sanitize_title', array_map( 'strval', $attributes['albumCategories'] ) ) );
			if ( ! $categories ) {
				return sprintf(
					'<div %1$s><div class="cpg-shortcode-error">%2$s</div></div>',
					$this->wrapper_attributes(),
					esc_html__( 'No categories are selected for this album gallery.', 'contributor-photo-gallery' )
				);
			}
			$atts['categories'] = implode( ',', $categories );
		}
		if ( ! empty( $attributes['albumOrder'] ) ) {
			$atts['order'] = sanitize_key( $attributes['albumOrder'] );
		}

		// Styling set on this block; anything left empty uses the plugin settings.
		$overrides = array();
		foreach ( cpglry_style_override_keys() as $attribute => $option ) {
			if ( isset( $attributes[ $attribute ] ) ) {
				$overrides[ $option ] = $attributes[ $attribute ];
			}
		}

		$html = CPGLRY_Frontend::render_shortcode( $atts, $overrides );

		return sprintf( '<div %1$s>%2$s</div>', $this->wrapper_attributes(), $html );
	}

	/**
	 * Categories for the block's album controls: every Photo Directory
	 * category, with the default contributor's photo counts and the categories
	 * hidden in the plugin settings. Only cached data is read for the counts.
	 */
	public function editor_album_data() {
		if ( ! wp_script_is( 'cpglry-block-editor', 'registered' ) ) {
			return;
		}

		$options    = cpglry_get_plugin_options();
		$terms      = CPGLRY_Albums::get_categories();
		$cached     = empty( $options['default_user_id'] ) ? null : CPGLRY_Albums::get_cached( $options['default_user_id'] );
		$categories = array();

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[] = array(
					'slug'  => $term['slug'],
					'name'  => $term['name'],
					'count' => $cached ? count( $cached['albums'][ $term['slug'] ]['photos'] ?? array() ) : null,
				);
			}
		}

		wp_add_inline_script(
			'cpglry-block-editor',
			'window.cpglryBlockAlbums = ' . wp_json_encode(
				array(
					'categories' => $categories,
					'hidden'     => array_values( (array) $options['album_hidden'] ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Wrapper attributes, including alignment and spacing from block supports.
	 *
	 * @return string
	 */
	private function wrapper_attributes() {
		return function_exists( 'get_block_wrapper_attributes' )
			? get_block_wrapper_attributes( array( 'class' => 'cpg-block' ) )
			: 'class="cpg-block"';
	}
}
