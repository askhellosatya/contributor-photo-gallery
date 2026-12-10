/* global jQuery */
/**
 * Contributor Photo Gallery: settings page behaviour.
 *
 * Studio: tabs, live preview, preview widths, color fields, copy buttons,
 * cache clearing, album settings and the unsaved-changes save bar.
 * Guided setup: contributor lookup and step navigation.
 *
 * @param {Object} $  jQuery.
 * @param {Object} wp WordPress globals (wp.i18n).
 */
( function ( $, wp ) {
	'use strict';

	const __ =
		wp && wp.i18n
			? wp.i18n.__
			: function ( text ) {
					return text;
				};
	const sprintf =
		wp && wp.i18n
			? wp.i18n.sprintf
			: function ( text ) {
					return text;
				};
	const config = window.wpcpgadmin || {};

	/* Shared helpers */

	function notice( type, message ) {
		const $box = $( '#cpgs-notices' );
		if ( ! $box.length ) {
			return;
		}
		const $notice = $( '<div class="notice"><p></p></div>' ).addClass(
			'notice-' + type
		);
		$notice.find( 'p' ).text( message );
		$box.empty().append( $notice );
		window.setTimeout( function () {
			$notice.fadeOut( 200, function () {
				$notice.remove();
			} );
		}, 4000 );
	}

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		const $tmp = $( '<textarea readonly>' )
			.val( text )
			.css( { position: 'absolute', left: '-9999px' } )
			.appendTo( 'body' );
		$tmp[ 0 ].select();
		try {
			document.execCommand( 'copy' );
		} catch {}
		$tmp.remove();
		return $.Deferred().resolve().promise();
	}

	function initCopyButtons() {
		$( document ).on( 'click', '.cpgs-copy', function () {
			const $btn = $( this );
			const original = $btn.data( 'label' ) || $btn.html();
			$btn.data( 'label', original );
			$.when( copyText( String( $btn.data( 'code' ) ) ) ).then(
				function () {
					$btn.text( __( 'Copied', 'contributor-photo-gallery' ) );
					window.setTimeout( function () {
						$btn.html( original );
					}, 1500 );
				}
			);
		} );
	}

	function initRangeSync( $root ) {
		$root.find( 'input[type="range"][data-sync]' ).each( function () {
			const $range = $( this );
			const $number = $( $range.data( 'sync' ) );
			$range.on( 'input', function () {
				$number.val( $range.val() ).trigger( 'input' );
			} );
			$number.on( 'input change', function () {
				$range.val(
					Math.max(
						1,
						Math.min( 50, parseInt( $number.val(), 10 ) || 1 )
					)
				);
			} );
		} );
	}

	/* Color fields: picker, hex text field and Reset button stay in sync. */

	const HEX_PATTERN = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;

	function normalizeHex( value ) {
		value = String( value || '' ).trim();
		if ( value !== '' && value.charAt( 0 ) !== '#' ) {
			value = '#' + value;
		}
		if ( ! HEX_PATTERN.test( value ) ) {
			return null;
		}
		if ( value.length === 4 ) {
			value =
				'#' +
				value.charAt( 1 ) +
				value.charAt( 1 ) +
				value.charAt( 2 ) +
				value.charAt( 2 ) +
				value.charAt( 3 ) +
				value.charAt( 3 );
		}
		return value.toLowerCase();
	}

	function initColorFields( $root ) {
		$root.find( '.cpg-color-group' ).each( function () {
			const $group = $( this );
			const $picker = $group.find( '.cpg-color-picker' );
			const $text = $group.find( '.cpg-color-text' );
			// Set while the text field updates the picker, so the picker's change
			// handler doesn't rewrite text the user is still typing.
			let fromText = false;

			$picker.on( 'input change', function () {
				if ( ! fromText ) {
					$text
						.val( $picker.val() )
						.removeClass( 'cpg-color-invalid' );
				}
			} );

			$text.on( 'input', function () {
				const hex = normalizeHex( $text.val() );
				$text.toggleClass( 'cpg-color-invalid', ! hex );
				if ( hex && $picker.val() !== hex ) {
					fromText = true;
					$picker.val( hex ).trigger( 'change' );
					fromText = false;
				}
			} );

			$text.on( 'blur', function () {
				$text
					.val( normalizeHex( $text.val() ) || $picker.val() )
					.removeClass( 'cpg-color-invalid' );
			} );

			$text.on( 'keydown', function ( e ) {
				if ( e.key === 'Enter' ) {
					e.preventDefault();
					$text.trigger( 'blur' );
				}
			} );

			$group.find( '.cpg-color-reset' ).on( 'click', function () {
				const hex = normalizeHex( $( this ).data( 'default' ) );
				if ( hex ) {
					$picker.val( hex ).trigger( 'change' );
				}
			} );
		} );
	}

	/* Studio */

	function initTabs( $root ) {
		const $tabs = $root.find( '[role="tab"]' );
		const storeKey = 'cpgsTab';

		function select( $tab, focus ) {
			$tabs.attr( { 'aria-selected': 'false', tabindex: '-1' } );
			$root.find( '[role="tabpanel"]' ).attr( 'hidden', true );
			$tab.attr( { 'aria-selected': 'true', tabindex: '0' } );
			$( '#' + $tab.attr( 'aria-controls' ) ).removeAttr( 'hidden' );
			if ( focus ) {
				$tab.trigger( 'focus' );
			}
			try {
				window.sessionStorage.setItem( storeKey, $tab.attr( 'id' ) );
			} catch {}
		}

		$tabs.on( 'click', function () {
			select( $( this ), false );
		} );

		$tabs.on( 'keydown', function ( e ) {
			const index = $tabs.index( this );
			let next = null;
			if ( e.key === 'ArrowRight' ) {
				next = ( index + 1 ) % $tabs.length;
			} else if ( e.key === 'ArrowLeft' ) {
				next = ( index - 1 + $tabs.length ) % $tabs.length;
			} else if ( e.key === 'Home' ) {
				next = 0;
			} else if ( e.key === 'End' ) {
				next = $tabs.length - 1;
			}
			if ( next !== null ) {
				e.preventDefault();
				select( $tabs.eq( next ), true );
			}
		} );

		// A link such as #cards opens that tab; otherwise the last tab used.
		const fromHash = $(
			'#cpgs-tab-' + window.location.hash.replace( /[^a-z]/g, '' )
		);
		if ( window.location.hash && fromHash.length ) {
			select( fromHash, false );
			return;
		}

		try {
			const saved = window.sessionStorage.getItem( storeKey );
			if ( saved && $( '#' + saved ).length ) {
				select( $( '#' + saved ), false );
			}
		} catch {}
	}

	function initPreview( $form ) {
		const $frame = $( '#cpgs-preview' );
		let timer = null;
		let request = null;

		function message( text ) {
			$frame.empty().append( $( '<p class="cpgs-muted">' ).text( text ) );
		}

		function refresh() {
			if ( request ) {
				request.abort();
			}
			$frame.attr( 'aria-busy', 'true' );
			const data = $form.serializeArray().filter( function ( field ) {
				return field.name.indexOf( 'cpglry_options[' ) === 0;
			} );
			data.push(
				{ name: 'action', value: 'cpglry_refresh_preview' },
				{ name: 'nonce', value: config.nonce }
			);

			request = $.post( config.ajaxurl, data )
				.done( function ( response ) {
					if (
						response &&
						response.success &&
						response.data &&
						response.data.html
					) {
						$frame.html( response.data.html );
					} else {
						message(
							response && response.data && response.data.message
								? response.data.message
								: __(
										"The preview couldn't be loaded.",
										'contributor-photo-gallery'
									)
						);
					}
				} )
				.fail( function ( xhr, status ) {
					if ( status !== 'abort' ) {
						message(
							__(
								"The preview couldn't be loaded. Check your connection and try again.",
								'contributor-photo-gallery'
							)
						);
					}
				} )
				.always( function () {
					$frame.attr( 'aria-busy', 'false' );
				} );
		}

		function schedule() {
			window.clearTimeout( timer );
			timer = window.setTimeout( refresh, 400 );
		}

		$form.on( 'change', ':input', schedule );
		$form.on(
			'input',
			'input[type="number"], input[type="range"], .cpg-color-text',
			schedule
		);

		$( '.cpgs-devices button' ).on( 'click', function () {
			const $btn = $( this );
			const width = $btn.data( 'width' );
			$( '.cpgs-devices button' ).attr( 'aria-pressed', 'false' );
			$btn.attr( 'aria-pressed', 'true' );
			$frame
				.css( 'width', width )
				.toggleClass( 'is-tablet', width === '768px' )
				.toggleClass( 'is-phone', width === '375px' );
		} );

		refresh();
		return refresh;
	}

	function initSaveBar( $form, refreshPreview, onDiscard ) {
		const $bar = $form.find( '.cpgs-savebar' );
		const $label = $( '#cpgs-dirty' );
		const $discard = $( '#cpgs-discard' );
		const initial = $form.serialize();
		let dirty = false;
		let submitting = false;

		function check() {
			dirty = $form.serialize() !== initial;
			$bar.toggleClass( 'is-dirty', dirty );
			$label.text(
				dirty
					? __( 'Unsaved changes', 'contributor-photo-gallery' )
					: ''
			);
			$discard.prop( 'hidden', ! dirty );
		}

		$form.on( 'change input', ':input', check );

		$discard.on( 'click', function () {
			$form[ 0 ].reset();
			onDiscard();
			$form.find( '.cpg-color-group' ).each( function () {
				$( this )
					.find( '.cpg-color-text' )
					.val( $( this ).find( '.cpg-color-picker' ).val() )
					.removeClass( 'cpg-color-invalid' );
			} );
			$form.find( 'input[type="number"]' ).trigger( 'change' );
			check();
			refreshPreview();
		} );

		$form.on( 'submit', function () {
			submitting = true;
		} );

		$( window ).on( 'beforeunload', function ( e ) {
			if ( dirty && ! submitting ) {
				e.preventDefault();
				return '';
			}
		} );
	}

	function initClearCache( refreshPreview ) {
		$( '.wpcpg-clear-cache' ).on( 'click', function () {
			const $btn = $( this ).prop( 'disabled', true );
			const failed = __(
				"The cache couldn't be cleared. Try again.",
				'contributor-photo-gallery'
			);
			$.post( config.ajaxurl, {
				action: 'wpcpglry_clear_cache',
				nonce: config.nonce,
			} )
				.done( function ( response ) {
					if ( response && response.success ) {
						notice(
							'success',
							__(
								'Cache cleared. Galleries will load fresh photos.',
								'contributor-photo-gallery'
							)
						);
						refreshPreview();
					} else {
						notice( 'error', failed );
					}
				} )
				.fail( function () {
					notice( 'error', failed );
				} )
				.always( function () {
					$btn.prop( 'disabled', false );
				} );
		} );
	}

	/* Albums */

	function initDisplayMode( $form ) {
		const $radios = $form.find(
			'input[name="cpglry_options[display_mode]"]'
		);

		function update() {
			const mode = $radios.filter( ':checked' ).val() || 'grid';
			$form.find( '[data-cpgs-mode]' ).each( function () {
				$( this ).prop(
					'hidden',
					$( this ).data( 'cpgsMode' ) !== mode
				);
			} );
		}

		$radios.on( 'change', update );
		return update;
	}

	function initAlbumList( $form ) {
		const $list = $( '#cpgs-albums' );
		if ( ! $list.length ) {
			return function () {};
		}
		const initialOrder = $list
			.children()
			.map( function () {
				return $( this ).data( 'slug' );
			} )
			.get();

		// Reordering by hand switches the album order to Custom.
		function changed() {
			$form
				.find(
					'input[name="cpglry_options[album_order]"][value="custom"]'
				)
				.prop( 'checked', true );
			$list.find( 'input[type="hidden"]' ).first().trigger( 'change' );
		}

		if ( $.fn.sortable ) {
			$list.sortable( {
				handle: '.cpgs-album-handle',
				axis: 'y',
				items: '> .cpgs-album',
				update: changed,
			} );
		}

		$list.on( 'click', '.cpgs-album-up, .cpgs-album-down', function () {
			const $btn = $( this );
			const $row = $btn.closest( '.cpgs-album' );
			const up = $btn.hasClass( 'cpgs-album-up' );
			const $target = up ? $row.prev() : $row.next();
			if ( ! $target.length ) {
				return;
			}
			if ( up ) {
				$row.insertBefore( $target );
			} else {
				$row.insertAfter( $target );
			}
			$btn.trigger( 'focus' );
			changed();
		} );

		$list.on( 'change', '.cpgs-covers input[type="radio"]', function () {
			const $name = $( this )
				.closest( '.cpgs-album-cover' )
				.find( '.cpgs-album-cover-name' );
			$name.text( $( this ).data( 'title' ) || $name.data( 'newest' ) );
		} );

		// Put the rows and cover labels back as they were (Discard changes).
		return function reset() {
			initialOrder.forEach( function ( slug ) {
				$list.append( $list.children( '[data-slug="' + slug + '"]' ) );
			} );
			$list.find( '.cpgs-covers input:checked' ).trigger( 'change' );
		};
	}

	function initRefreshAlbums( refreshPreview ) {
		$( '.cpgs-refresh-albums' ).on( 'click', function () {
			const $btn = $( this ).prop( 'disabled', true );
			const failed = __(
				"Photos couldn't be refreshed. Try again.",
				'contributor-photo-gallery'
			);
			$.post( config.ajaxurl, {
				action: 'cpglry_refresh_albums',
				nonce: config.nonce,
			} )
				.done( function ( response ) {
					const text =
						response && response.data && response.data.message
							? response.data.message
							: failed;
					notice(
						response && response.success ? 'success' : 'error',
						text
					);
					if ( response && response.success ) {
						refreshPreview();
					}
				} )
				.fail( function () {
					notice( 'error', failed );
				} )
				.always( function () {
					$btn.prop( 'disabled', false );
				} );
		} );
	}

	/* Guided setup */

	function initSetup( $root ) {
		const $form = $( '#cpgs-setup-form' );
		const $user = $( '#cpgs-setup-user' );
		const $error = $( '#cpgs-setup-user-error' );
		const $found = $( '#cpgs-found' );
		const $back = $( '#cpgs-back' );
		const $next = $( '#cpgs-next' );
		const $finish = $( '#cpgs-finish' );
		let step = 1;
		let found = null;
		let lookup = null;

		$root.addClass( 'cpgs-js' );

		function showError( text ) {
			$error.text( text ).prop( 'hidden', ! text );
			if ( text ) {
				$user.attr( 'aria-invalid', 'true' );
			} else {
				$user.removeAttr( 'aria-invalid' );
			}
		}

		function renderFound( data ) {
			const $text = $(
				'<div class="cpgs-found-text"><strong></strong><span></span></div>'
			);
			$text.find( 'strong' ).text( data.name );
			$text.find( 'span' ).text(
				data.photos === null
					? __( 'Contributor found', 'contributor-photo-gallery' )
					: sprintf(
							/* translators: %s: number of photos. */
							__(
								'%s photos found',
								'contributor-photo-gallery'
							),
							Number( data.photos ).toLocaleString()
						)
			);
			$found.empty();
			if ( data.avatar ) {
				$found.append(
					$(
						'<img class="cpgs-avatar" width="48" height="48" alt="">'
					).attr( 'src', data.avatar )
				);
			}
			$found.append( $text );
			const $thumbs = $( '<div class="cpgs-thumbs">' );
			( data.thumbs || [] ).forEach( function ( url ) {
				$thumbs.append(
					$( '<img alt="" width="52" height="52">' ).attr(
						'src',
						url
					)
				);
			} );
			$found.append( $thumbs ).prop( 'hidden', false );
		}

		function findContributor() {
			const value = $.trim( $user.val() );
			const deferred = $.Deferred();
			if ( ! value ) {
				showError(
					__(
						'Enter a WordPress.org username or user ID.',
						'contributor-photo-gallery'
					)
				);
				return deferred.reject().promise();
			}
			if ( found && found.query === value ) {
				return deferred.resolve( found ).promise();
			}
			if ( lookup ) {
				lookup.abort();
			}
			showError( '' );
			$found.prop( 'hidden', true );
			$( '#cpgs-find, #cpgs-next' ).prop( 'disabled', true );

			lookup = $.post( config.ajaxurl, {
				action: 'cpglry_lookup_contributor',
				nonce: config.nonce,
				user: value,
			} )
				.done( function ( response ) {
					if ( response && response.success ) {
						found = response.data;
						found.query = value;
						renderFound( found );
						deferred.resolve( found );
					} else {
						found = null;
						showError(
							response && response.data && response.data.message
								? response.data.message
								: __(
										'No contributor found. Check the spelling and try again.',
										'contributor-photo-gallery'
									)
						);
						deferred.reject();
					}
				} )
				.fail( function ( xhr, status ) {
					if ( status !== 'abort' ) {
						showError(
							__(
								"WordPress.org couldn't be reached. Check your connection and try again.",
								'contributor-photo-gallery'
							)
						);
					}
					deferred.reject();
				} )
				.always( function () {
					$( '#cpgs-find, #cpgs-next' ).prop( 'disabled', false );
				} );
			return deferred.promise();
		}

		function renderMiniGrid() {
			const columns =
				parseInt(
					$form
						.find(
							'input[name="cpglry_options[default_columns]"]:checked'
						)
						.val(),
					10
				) || 4;
			const perPage =
				parseInt( $( '#cpgs-setup-per-page' ).val(), 10 ) || 12;
			const count = Math.min( perPage, columns * 2 );
			const thumbs = found && found.thumbs ? found.thumbs : [];
			const $grid = $( '#cpgs-mini-grid' )
				.css(
					'grid-template-columns',
					'repeat(' + columns + ', minmax(0, 1fr))'
				)
				.empty();
			for ( let i = 0; i < count; i++ ) {
				const $cell = $( '<span>' );
				if ( thumbs.length ) {
					$cell.css(
						'background-image',
						'url("' + thumbs[ i % thumbs.length ] + '")'
					);
				}
				$grid.append( $cell );
			}
		}

		function go( to ) {
			step = to;
			$root
				.find( '.cpgs-step' )
				.removeClass( 'is-current' )
				.filter( '[data-step="' + to + '"]' )
				.addClass( 'is-current' );
			$root.find( '.cpgs-steps li' ).each( function () {
				const n = parseInt( $( this ).data( 'step' ), 10 );
				$( this )
					.toggleClass( 'is-current', n === to )
					.toggleClass( 'is-done', n < to );
				if ( n === to ) {
					$( this ).attr( 'aria-current', 'step' );
				} else {
					$( this ).removeAttr( 'aria-current' );
				}
			} );
			$back.prop( 'hidden', to === 1 );
			$next.prop( 'hidden', to === 3 );
			$finish.prop( 'hidden', to !== 3 );
			if ( to === 2 ) {
				renderMiniGrid();
			}
			$root
				.find( '.cpgs-step.is-current' )
				.find( 'input:not([type="hidden"]):not([tabindex="-1"])' )
				.first()
				.trigger( 'focus' );
		}

		$( '#cpgs-find' ).on( 'click', findContributor );

		$user.on( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				findContributor();
			}
		} );

		$user.on( 'input', function () {
			showError( '' );
		} );

		$next.on( 'click', function () {
			if ( step === 1 ) {
				findContributor().done( function () {
					go( 2 );
				} );
			} else {
				go( step + 1 );
			}
		} );

		$back.on( 'click', function () {
			go( step - 1 );
		} );

		$form.on(
			'change input',
			'input[name="cpglry_options[default_columns]"], #cpgs-setup-per-page',
			renderMiniGrid
		);

		$form.on( 'submit', function ( e ) {
			if ( step !== 3 ) {
				e.preventDefault();
			}
		} );

		if ( $.trim( $user.val() ) ) {
			findContributor();
		}
	}

	$( function () {
		const $root = $( '.cpgs' );
		if ( ! $root.length ) {
			return;
		}

		initCopyButtons();
		initRangeSync( $root );

		if ( $root.hasClass( 'cpgs-setup' ) ) {
			initSetup( $root );
			return;
		}

		const $form = $( '#cpgs-form' );
		initColorFields( $form );
		initTabs( $root );
		const updateMode = initDisplayMode( $form );
		const resetAlbums = initAlbumList( $form );
		const refreshPreview = initPreview( $form );
		initSaveBar( $form, refreshPreview, function () {
			resetAlbums();
			updateMode();
		} );
		initClearCache( refreshPreview );
		initRefreshAlbums( refreshPreview );
	} );
} )( jQuery, window.wp );
