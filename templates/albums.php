<?php
/**
 * Albums template for Contributor Photo Gallery: one card per category.
 *
 * Each card is a button holding its album's photos as JSON, so the lightbox
 * opens without another request.
 *
 * Expects $cpglry_albums (from CPGLRY_Albums::prepare()), $cpglry_album_photos
 * (photo id => photo), $cpglry_options and $atts (columns) from the renderer.
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $cpglry_options ) ) {
	$cpglry_options = cpglry_get_plugin_options();
}
if ( ! isset( $cpglry_albums ) || ! is_array( $cpglry_albums ) ) {
	$cpglry_albums = array();
}
if ( ! isset( $cpglry_album_photos ) || ! is_array( $cpglry_album_photos ) ) {
	$cpglry_album_photos = array();
}

$cpglry_columns       = max( 1, min( 6, intval( $atts['columns'] ?? ( $cpglry_options['default_columns'] ?? 4 ) ) ) );
$cpglry_card_style    = $cpglry_options['card_style'] ?? 'default';
$cpglry_show_captions = ! empty( $cpglry_options['show_captions'] );
$cpglry_lazy          = ! empty( $cpglry_options['enable_lazy_loading'] );
$cpglry_new_tab       = ! empty( $cpglry_options['open_in_new_tab'] );
$cpglry_style_value   = cpglry_gallery_style( $cpglry_options );
$cpglry_link_label    = __( 'View on WordPress.org', 'contributor-photo-gallery' );

echo '<div class="cpg-gallery-grid cpg-albums columns-' . esc_attr( $cpglry_columns ) . ( $cpglry_show_captions ? '' : ' cpg-no-captions' ) . '" data-cpg-columns="' . esc_attr( $cpglry_columns ) . '"'
	. ( $cpglry_style_value ? ' style="' . esc_attr( $cpglry_style_value ) . '"' : '' ) . '>';

foreach ( $cpglry_albums as $cpglry_album ) {
	$cpglry_items = array();
	foreach ( $cpglry_album['photos'] as $cpglry_photo_id ) {
		if ( empty( $cpglry_album_photos[ $cpglry_photo_id ] ) ) {
			continue;
		}
		$cpglry_photo = $cpglry_album_photos[ $cpglry_photo_id ];

		// The caption is inserted as HTML (for the link back), so every part is escaped here.
		$cpglry_caption = '';
		if ( '' !== $cpglry_photo['title'] ) {
			$cpglry_caption = '<span class="cpg-lightbox-title">' . esc_html( $cpglry_photo['title'] ) . '</span> ';
		}
		if ( $cpglry_photo['link'] ) {
			$cpglry_caption .= '<a class="cpg-lightbox-link" href="' . esc_url( $cpglry_photo['link'] ) . '"'
				. ( $cpglry_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( $cpglry_link_label ) . '</a>';
		}

		$cpglry_items[] = array(
			'src'     => esc_url_raw( $cpglry_photo['src'] ),
			'thumb'   => esc_url_raw( $cpglry_photo['thumb'] ),
			'alt'     => $cpglry_photo['title'],
			'caption' => $cpglry_caption,
		);
	}
	if ( ! $cpglry_items ) {
		continue;
	}

	$cpglry_cover = $cpglry_album_photos[ $cpglry_album['cover'] ] ?? $cpglry_album_photos[ $cpglry_album['photos'][0] ];
	$cpglry_count = count( $cpglry_items );
	/* translators: %s: number of photos. */
	$cpglry_count_text = sprintf( _n( '%s photo', '%s photos', $cpglry_count, 'contributor-photo-gallery' ), number_format_i18n( $cpglry_count ) );
	/* translators: 1: album (category) name, 2: number of photos, such as "42 photos". */
	$cpglry_label = sprintf( __( '%1$s, %2$s', 'contributor-photo-gallery' ), $cpglry_album['name'], $cpglry_count_text );

	echo '<div class="cpg-photo-card cpg-album-card cpg-style-' . esc_attr( $cpglry_card_style ) . '">';
	echo '<button type="button" class="cpg-album-button" aria-label="' . esc_attr( $cpglry_label ) . '" data-cpg-album="' . esc_attr( (string) wp_json_encode( $cpglry_items ) ) . '">';
	echo '<span class="cpg-photo-image"><img src="' . esc_url( $cpglry_cover['cover'] ) . '" alt=""' . ( $cpglry_lazy ? ' loading="lazy"' : '' ) . '></span>';
	if ( $cpglry_show_captions ) {
		echo '<span class="cpg-photo-content"><span class="cpg-album-name">' . esc_html( $cpglry_album['name'] ) . '</span><span class="cpg-album-count">' . esc_html( $cpglry_count_text ) . '</span></span>';
	}
	echo '</button></div>';
}

echo '</div>';
