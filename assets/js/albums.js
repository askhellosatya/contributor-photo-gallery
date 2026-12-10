/* global Foldbox */
/**
 * Contributor Photo Gallery: open an album card's photos in the lightbox.
 *
 * Each album card is a button holding its photos as JSON (data-cpg-album),
 * so opening an album needs no request. The lightbox unfolds from the card
 * and gives focus back to it when it closes.
 */
( function () {
	'use strict';

	const settings = window.cpglryAlbums || {};

	document.addEventListener( 'click', function ( event ) {
		const button =
			event.target && event.target.closest
				? event.target.closest( '.cpg-album-button[data-cpg-album]' )
				: null;
		if ( ! button || typeof Foldbox === 'undefined' ) {
			return;
		}

		let items;
		try {
			items = JSON.parse( button.getAttribute( 'data-cpg-album' ) );
		} catch {
			return;
		}
		if ( ! Array.isArray( items ) || ! items.length ) {
			return;
		}

		event.preventDefault();
		Foldbox.open( items, {
			origin: button,
			thumbnails: true,
			captions: true,
			// Captions hold a link back to WordPress.org; they are escaped in PHP.
			htmlCaptions: true,
			labels: settings.labels || {},
		} );
	} );
} )();
