/**
 * Contributor Photo Gallery: photo popup with camera details.
 *
 * A plain click on a photo opens the popup. Clicks with a modifier key, and
 * middle clicks, keep opening the photo's page on WordPress.org.
 *
 * @param {Object} text Translated labels.
 */
( function ( text ) {
	'use strict';

	let dialog = null;

	function add( parent, tag, className, content ) {
		const node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( content ) {
			node.textContent = content;
		}
		parent.appendChild( node );
		return node;
	}

	function create() {
		const node = add( document.body, 'dialog', 'cpg-popup' );
		node.setAttribute( 'aria-label', text.label );
		// A click on the backdrop has the dialog itself as its target.
		node.addEventListener( 'click', function ( e ) {
			if ( e.target === node ) {
				node.close();
			}
		} );
		return node;
	}

	function open( link ) {
		const image = link.querySelector( 'img' );
		dialog = dialog || create();
		dialog.textContent = '';

		const body = add( dialog, 'div', 'cpg-popup-body' );
		const close = add( body, 'button', 'cpg-popup-close', '\u00d7' );
		close.type = 'button';
		close.setAttribute( 'aria-label', text.close );
		close.addEventListener( 'click', function () {
			dialog.close();
		} );

		const photo = add( body, 'img', 'cpg-popup-image' );
		photo.src = image.currentSrc || image.src;
		photo.alt = image.alt;

		if ( image.alt ) {
			add( body, 'p', 'cpg-popup-caption', image.alt );
		}

		let exif = [];
		try {
			exif = JSON.parse( link.getAttribute( 'data-cpg-exif' ) ) || [];
		} catch {}
		if ( exif.length ) {
			const list = add( body, 'dl', 'cpg-popup-exif' );
			exif.forEach( function ( row ) {
				const item = add( list, 'div' );
				add( item, 'dt', '', row[ 0 ] );
				add( item, 'dd', '', row[ 1 ] );
			} );
		}

		const view = add( body, 'a', 'cpg-popup-view', text.view );
		view.href = link.href;
		view.target = '_blank';
		view.rel = 'noopener noreferrer';

		dialog.showModal();
	}

	document.addEventListener( 'click', function ( e ) {
		const link = e.target.closest( 'a[data-cpg-popup]' );
		if (
			! link ||
			! link.querySelector( 'img' ) ||
			e.defaultPrevented ||
			e.button !== 0 ||
			e.ctrlKey ||
			e.metaKey ||
			e.shiftKey ||
			e.altKey ||
			typeof window.HTMLDialogElement !== 'function'
		) {
			return;
		}
		e.preventDefault();
		open( link );
	} );
} )( window.cpglryPopup );
