<?php
/**
 * Helper functions for Contributor Photo Gallery.
 *
 * Provides default options and procedural compatibility wrappers.
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default plugin options.
 */
function cpglry_get_default_options() {
	return array(
		'default_user_id'     => '',
		'default_per_page'    => 12,
		'default_columns'     => 4,
		'cache_time'          => 3600,
		'open_in_new_tab'     => 1,
		'enable_lazy_loading' => 1,
		// Card Styling
		'card_style'          => 'default',
		'card_bg_color'       => '#ffffff',
		'card_border_style'   => 'solid',
		'card_border_width'   => 1,
		'card_border_color'   => '#e5e5e5',
		'card_shadow_style'   => 'subtle',
		'show_captions'       => 1,
		// NEW: caption text color
		'caption_text_color'  => '#0f1724',
		'caption_alignment'   => 'center',
		// Albums.
		'display_mode'        => 'grid',
		'album_order'         => 'count',
		'album_hidden'        => array(),
		'album_custom_order'  => array(),
		'album_covers'        => array(),
	);
}

/**
 * Get current saved options (merges with defaults)
 */
function cpglry_get_plugin_options() {
	$defaults = cpglry_get_default_options();
	$opts     = get_option( 'cpglry_options', array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}
	return wp_parse_args( $opts, $defaults );
}


/**
 * Backwards-compatible procedural wrapper for clearing photo cache.
 *
 * Some older code may call this function directly; it delegates to the
 * CPGLRY_Cache class implementation.
 */
if ( ! function_exists( 'cpglry_clear_photo_cache' ) ) {
	function cpglry_clear_photo_cache() {
		if ( class_exists( 'CPGLRY_Cache' ) && method_exists( 'CPGLRY_Cache', 'clear' ) ) {
			CPGLRY_Cache::clear();
		}
	}
}


/**
 * Block attributes that can override a styling option for one gallery, mapped
 * to the option they override.
 *
 * @return array Block attribute name => option key.
 */
function cpglry_style_override_keys() {
	return array(
		'cardStyle'        => 'card_style',
		'cardBgColor'      => 'card_bg_color',
		'borderStyle'      => 'card_border_style',
		'borderWidth'      => 'card_border_width',
		'borderColor'      => 'card_border_color',
		'shadowStyle'      => 'card_shadow_style',
		'showCaptions'     => 'show_captions',
		'captionColor'     => 'caption_text_color',
		'captionAlignment' => 'caption_alignment',
		'openInNewTab'     => 'open_in_new_tab',
		'lazyLoading'      => 'enable_lazy_loading',
	);
}

/**
 * Sanitizes styling overrides for one gallery. Only keys that are set and
 * valid are returned, so everything else keeps the saved setting.
 *
 * @param array $overrides Option key => raw value.
 * @return array Option key => sanitized value.
 */
function cpglry_sanitize_style_overrides( $overrides ) {
	$choices = array(
		'card_style'        => array( 'default', 'polaroid', 'circle', 'fixed' ),
		'card_border_style' => array( 'none', 'solid', 'dashed', 'dotted' ),
		'card_shadow_style' => array( 'none', 'subtle', 'medium', 'strong' ),
		'caption_alignment' => array( 'left', 'center', 'right' ),
	);
	$colors  = array( 'card_bg_color', 'card_border_color', 'caption_text_color' );
	$toggles = array( 'show_captions', 'open_in_new_tab', 'enable_lazy_loading' );
	$clean   = array();

	foreach ( (array) $overrides as $key => $value ) {
		if ( null === $value || '' === $value ) {
			continue;
		}
		if ( isset( $choices[ $key ] ) ) {
			if ( in_array( $value, $choices[ $key ], true ) ) {
				$clean[ $key ] = $value;
			}
		} elseif ( in_array( $key, $colors, true ) ) {
			$color = sanitize_hex_color( $value );
			if ( $color ) {
				$clean[ $key ] = $color;
			}
		} elseif ( in_array( $key, $toggles, true ) ) {
			$clean[ $key ] = $value ? 1 : 0;
		} elseif ( 'card_border_width' === $key && is_numeric( $value ) ) {
			$clean[ $key ] = max( 0, min( 10, absint( $value ) ) );
		}
	}

	return $clean;
}

/**
 * Inline CSS custom properties for a gallery's cards: background, border,
 * shadow, caption color and alignment. Shared by the grid and the albums.
 *
 * @param array $options Plugin options, with any per-gallery overrides.
 * @return string Style attribute value (not escaped), or an empty string.
 */
function cpglry_gallery_style( $options ) {
	$css_vars = array();

	// Lower-case and expand short hex colors such as #fff, for comparison.
	$normalize_hex = static function ( $c ) {
		$c = strtolower( trim( (string) $c ) );
		if ( preg_match( '/^#([0-9a-f]{3})$/', $c, $m ) ) {
			return '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
		}
		return $c;
	};

	if ( ! empty( $options['card_bg_color'] ) ) {
		$bg = $normalize_hex( $options['card_bg_color'] );
		// White is the stylesheet default, so it needs no variable.
		if ( '#ffffff' !== $bg ) {
			$css_vars[] = '--cpg-card-bg: ' . esc_attr( $bg );
		}
	}

	if ( ! empty( $options['card_border_style'] ) && 'none' !== $options['card_border_style'] ) {
		$border_width = max( 0, min( 20, intval( $options['card_border_width'] ?? 1 ) ) );
		$border_color = isset( $options['card_border_color'] ) ? $normalize_hex( $options['card_border_color'] ) : '#e5e5e5';
		$css_vars[]   = '--cpg-card-border: ' . esc_attr( $border_width ) . 'px ' . esc_attr( $options['card_border_style'] ) . ' ' . esc_attr( $border_color );
	}

	$shadows = array(
		'none'   => array( 'none', 'none' ),
		'subtle' => array( '0 1px 4px rgba(0,0,0,0.12)', '0 4px 12px rgba(0,0,0,0.16)' ),
		'medium' => array( '0 4px 14px rgba(0,0,0,0.16)', '0 8px 22px rgba(0,0,0,0.22)' ),
		'strong' => array( '0 10px 28px rgba(0,0,0,0.22)', '0 14px 36px rgba(0,0,0,0.28)' ),
	);
	if ( ! empty( $options['card_shadow_style'] ) && isset( $shadows[ $options['card_shadow_style'] ] ) ) {
		$css_vars[] = '--cpg-card-shadow: ' . $shadows[ $options['card_shadow_style'] ][0];
		$css_vars[] = '--cpg-card-shadow-hover: ' . $shadows[ $options['card_shadow_style'] ][1];
	}

	$caption_color = $options['caption_text_color'] ?? '#0f1724';
	if ( ! empty( $caption_color ) ) {
		$css_vars[] = '--cpg-caption-color: ' . esc_attr( $caption_color );
	}

	// Center is the stylesheet default, so only other values need a variable.
	$caption_align = $options['caption_alignment'] ?? 'center';
	if ( in_array( $caption_align, array( 'left', 'right' ), true ) ) {
		$css_vars[] = '--cpg-caption-align: ' . $caption_align;
	}

	return implode( '; ', $css_vars );
}
