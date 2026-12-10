/**
 * Contributor Photo Gallery block (editor script).
 *
 * Written without JSX so the plugin keeps working without a build step.
 * The block is dynamic: PHP renders it, and the editor shows a live
 * preview through ServerSideRender.
 *
 * @param {Object} wp       WordPress globals.
 * @param {Object} settings Plugin defaults from cpglryBlockSettings.
 */
( function ( wp, settings ) {
	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	const el = wp.element.createElement;
	const Fragment = wp.element.Fragment;
	const __ = wp.i18n.__;
	const sprintf = wp.i18n.sprintf;
	const blockEditor = wp.blockEditor;
	const components = wp.components;
	const ServerSideRender = wp.serverSideRender;

	const defaults = settings || {};
	const defaultUserId = defaults.userId || '';
	const defaultPerPage = parseInt( defaults.perPage, 10 ) || 12;
	const defaultColumns = parseInt( defaults.columns, 10 ) || 4;
	const styleDefaults = defaults.styles || {};
	const albumData = window.cpglryBlockAlbums || {};
	const albumCategories = albumData.categories || [];
	const albumHidden = albumData.hidden || [];

	const MODES = {
		grid: __( 'Grid', 'contributor-photo-gallery' ),
		albums: __( 'Albums', 'contributor-photo-gallery' ),
	};
	const ALBUM_ORDERS = {
		count: __( 'Most photos first', 'contributor-photo-gallery' ),
		name: __( 'A to Z', 'contributor-photo-gallery' ),
		custom: __(
			'Custom (from plugin settings)',
			'contributor-photo-gallery'
		),
	};

	const CARD_STYLES = {
		default: __( 'Modern', 'contributor-photo-gallery' ),
		polaroid: __( 'Polaroid', 'contributor-photo-gallery' ),
		circle: __( 'Circle', 'contributor-photo-gallery' ),
		fixed: __( 'Fixed height', 'contributor-photo-gallery' ),
	};
	const BORDER_STYLES = {
		none: __( 'None', 'contributor-photo-gallery' ),
		solid: __( 'Solid', 'contributor-photo-gallery' ),
		dashed: __( 'Dashed', 'contributor-photo-gallery' ),
		dotted: __( 'Dotted', 'contributor-photo-gallery' ),
	};
	const SHADOWS = {
		none: __( 'None', 'contributor-photo-gallery' ),
		subtle: __( 'Light', 'contributor-photo-gallery' ),
		medium: __( 'Medium', 'contributor-photo-gallery' ),
		strong: __( 'Strong', 'contributor-photo-gallery' ),
	};
	const ALIGNMENTS = {
		left: __( 'Left', 'contributor-photo-gallery' ),
		center: __( 'Center', 'contributor-photo-gallery' ),
		right: __( 'Right', 'contributor-photo-gallery' ),
	};

	/**
	 * Label for "use the plugin setting", naming what that setting is.
	 *
	 * @param {string} current The plugin setting, as shown to the user.
	 * @return {string} Option label.
	 */
	function pluginSetting( current ) {
		return sprintf(
			/* translators: %s: the value set on the plugin's settings screen. */
			__( 'Plugin setting (%s)', 'contributor-photo-gallery' ),
			current
		);
	}

	/**
	 * A select whose first option keeps the plugin setting (attribute unset).
	 *
	 * @param {Object}   args          Control arguments.
	 * @param {string}   args.label    Label.
	 * @param {Object}   args.choices  Value => label.
	 * @param {string}   args.value    Current attribute value, or undefined.
	 * @param {string}   args.fallback The plugin setting's value.
	 * @param {Function} args.onChange Receives the new value, or undefined.
	 * @return {Object} Element.
	 */
	function choiceControl( args ) {
		const options = [
			{
				value: '',
				label: pluginSetting(
					args.choices[ args.fallback ] || args.fallback
				),
			},
		];
		Object.keys( args.choices ).forEach( function ( key ) {
			options.push( { value: key, label: args.choices[ key ] } );
		} );
		return el( components.SelectControl, {
			label: args.label,
			value: args.value === undefined ? '' : String( args.value ),
			options,
			onChange( value ) {
				args.onChange( value === '' ? undefined : value );
			},
		} );
	}

	/**
	 * A show/hide (or on/off) choice that can also keep the plugin setting.
	 *
	 * @param {Object}   args          Control arguments.
	 * @param {string}   args.label    Label.
	 * @param {string}   args.on       Label for true.
	 * @param {string}   args.off      Label for false.
	 * @param {boolean}  args.value    Current attribute value, or undefined.
	 * @param {boolean}  args.fallback The plugin setting's value.
	 * @param {Function} args.onChange Receives true, false or undefined.
	 * @return {Object} Element.
	 */
	function toggleChoice( args ) {
		return el( components.SelectControl, {
			label: args.label,
			value: args.value === undefined ? '' : String( args.value ),
			options: [
				{
					value: '',
					label: pluginSetting( args.fallback ? args.on : args.off ),
				},
				{ value: 'true', label: args.on },
				{ value: 'false', label: args.off },
			],
			onChange( value ) {
				args.onChange( value === '' ? undefined : value === 'true' );
			},
		} );
	}

	/**
	 * A color picker; clearing it goes back to the plugin setting.
	 *
	 * @param {string}   label    Label.
	 * @param {string}   value    Current attribute value, or undefined.
	 * @param {string}   fallback The plugin setting's color.
	 * @param {Function} onChange Receives a hex color, or undefined.
	 * @return {Object} Element.
	 */
	function colorControl( label, value, fallback, onChange ) {
		return el(
			components.BaseControl,
			{
				label,
				help: value ? null : pluginSetting( fallback ),
				className: 'cpglry-color-control',
			},
			el( components.ColorPalette, {
				// The theme's palette, plus a custom color picker.
				colors:
					( wp.data &&
						wp.data.select( 'core/block-editor' ).getSettings()
							.colors ) ||
					[],
				value,
				onChange( color ) {
					onChange( color || undefined );
				},
				clearable: true,
			} )
		);
	}

	/**
	 * Button that clears a panel's attributes, so it uses the plugin settings.
	 *
	 * @param {Array}    keys          Attribute names.
	 * @param {Object}   attributes    Block attributes.
	 * @param {Function} setAttributes Setter.
	 * @return {Object|null} Element, or null when nothing is overridden.
	 */
	function resetButton( keys, attributes, setAttributes ) {
		const changed = keys.some( function ( key ) {
			return attributes[ key ] !== undefined;
		} );
		if ( ! changed ) {
			return null;
		}
		return el(
			components.Button,
			{
				variant: 'secondary',
				isSecondary: true,
				isSmall: true,
				onClick() {
					const cleared = {};
					keys.forEach( function ( key ) {
						cleared[ key ] = undefined;
					} );
					setAttributes( cleared );
				},
			},
			__( 'Reset to plugin settings', 'contributor-photo-gallery' )
		);
	}

	/**
	 * Cards, Captions, and Links and loading panels. Each control starts on the plugin
	 * setting and can be changed for this block only.
	 *
	 * @param {Object}   attributes    Block attributes.
	 * @param {Function} setAttributes Setter.
	 * @return {Array} Panel elements.
	 */
	function stylePanels( attributes, setAttributes ) {
		function set( key ) {
			return function ( value ) {
				const next = {};
				next[ key ] = value;
				setAttributes( next );
			};
		}

		return [
			el(
				components.PanelBody,
				{
					key: 'cards',
					title: __( 'Cards', 'contributor-photo-gallery' ),
					initialOpen: false,
				},
				choiceControl( {
					label: __( 'Card style', 'contributor-photo-gallery' ),
					choices: CARD_STYLES,
					value: attributes.cardStyle,
					fallback: styleDefaults.cardStyle,
					onChange: set( 'cardStyle' ),
				} ),
				colorControl(
					__( 'Card background', 'contributor-photo-gallery' ),
					attributes.cardBgColor,
					styleDefaults.cardBgColor,
					set( 'cardBgColor' )
				),
				choiceControl( {
					label: __( 'Border style', 'contributor-photo-gallery' ),
					choices: BORDER_STYLES,
					value: attributes.borderStyle,
					fallback: styleDefaults.borderStyle,
					onChange: set( 'borderStyle' ),
				} ),
				el( components.RangeControl, {
					label: __(
						'Border width (px)',
						'contributor-photo-gallery'
					),
					help:
						attributes.borderWidth === undefined
							? pluginSetting( styleDefaults.borderWidth + 'px' )
							: null,
					value: attributes.borderWidth,
					initialPosition: styleDefaults.borderWidth,
					min: 0,
					max: 10,
					allowReset: true,
					resetFallbackValue: undefined,
					onChange: set( 'borderWidth' ),
				} ),
				colorControl(
					__( 'Border color', 'contributor-photo-gallery' ),
					attributes.borderColor,
					styleDefaults.borderColor,
					set( 'borderColor' )
				),
				choiceControl( {
					label: __( 'Shadow', 'contributor-photo-gallery' ),
					choices: SHADOWS,
					value: attributes.shadowStyle,
					fallback: styleDefaults.shadowStyle,
					onChange: set( 'shadowStyle' ),
				} ),
				resetButton(
					[
						'cardStyle',
						'cardBgColor',
						'borderStyle',
						'borderWidth',
						'borderColor',
						'shadowStyle',
					],
					attributes,
					setAttributes
				)
			),
			el(
				components.PanelBody,
				{
					key: 'captions',
					title: __( 'Captions', 'contributor-photo-gallery' ),
					initialOpen: false,
				},
				toggleChoice( {
					label: __( 'Captions', 'contributor-photo-gallery' ),
					on: __( 'Show', 'contributor-photo-gallery' ),
					off: __( 'Hide', 'contributor-photo-gallery' ),
					value: attributes.showCaptions,
					fallback: styleDefaults.showCaptions,
					onChange: set( 'showCaptions' ),
				} ),
				colorControl(
					__( 'Caption color', 'contributor-photo-gallery' ),
					attributes.captionColor,
					styleDefaults.captionColor,
					set( 'captionColor' )
				),
				choiceControl( {
					label: __(
						'Caption alignment',
						'contributor-photo-gallery'
					),
					choices: ALIGNMENTS,
					value: attributes.captionAlignment,
					fallback: styleDefaults.captionAlignment,
					onChange: set( 'captionAlignment' ),
				} ),
				resetButton(
					[ 'showCaptions', 'captionColor', 'captionAlignment' ],
					attributes,
					setAttributes
				)
			),
			el(
				components.PanelBody,
				{
					key: 'links',
					title: __(
						'Links and loading',
						'contributor-photo-gallery'
					),
					initialOpen: false,
				},
				toggleChoice( {
					label: __(
						'Open photos in a new tab',
						'contributor-photo-gallery'
					),
					on: __( 'Yes', 'contributor-photo-gallery' ),
					off: __( 'No', 'contributor-photo-gallery' ),
					value: attributes.openInNewTab,
					fallback: styleDefaults.openInNewTab,
					onChange: set( 'openInNewTab' ),
				} ),
				toggleChoice( {
					label: __(
						'Lazy-load images',
						'contributor-photo-gallery'
					),
					on: __( 'On', 'contributor-photo-gallery' ),
					off: __( 'Off', 'contributor-photo-gallery' ),
					value: attributes.lazyLoading,
					fallback: styleDefaults.lazyLoading,
					onChange: set( 'lazyLoading' ),
				} ),
				resetButton(
					[ 'openInNewTab', 'lazyLoading' ],
					attributes,
					setAttributes
				)
			),
		];
	}

	/**
	 * Albums panel: which categories to show, and in what order.
	 *
	 * @param {Object}   attributes    Block attributes.
	 * @param {Function} setAttributes Setter.
	 * @return {Object} Panel element.
	 */
	function albumPanel( attributes, setAttributes ) {
		// Photo counts are the default contributor's, so they only apply when
		// this block shows that contributor.
		const ownCounts =
			! attributes.userId &&
			albumCategories.some( function ( category ) {
				return category.count !== null;
			} );
		const listed = albumCategories.filter( function ( category ) {
			return ! ownCounts || category.count > 0;
		} );
		const selected =
			attributes.albumCategories !== undefined
				? attributes.albumCategories
				: listed
						.map( function ( category ) {
							return category.slug;
						} )
						.filter( function ( slug ) {
							return albumHidden.indexOf( slug ) === -1;
						} );

		const checkboxes = listed.map( function ( category ) {
			return el( components.CheckboxControl, {
				key: category.slug,
				label: ownCounts
					? sprintf(
							/* translators: 1: category name, 2: number of photos. */
							__( '%1$s (%2$s)', 'contributor-photo-gallery' ),
							category.name,
							category.count
						)
					: category.name,
				checked: selected.indexOf( category.slug ) !== -1,
				onChange( checked ) {
					const next = selected.filter( function ( slug ) {
						return slug !== category.slug;
					} );
					if ( checked ) {
						next.push( category.slug );
					}
					setAttributes( { albumCategories: next } );
				},
			} );
		} );

		return el(
			components.PanelBody,
			{
				key: 'albums',
				title: __( 'Albums', 'contributor-photo-gallery' ),
				initialOpen: true,
			},
			el(
				components.BaseControl,
				{
					label: __( 'Categories', 'contributor-photo-gallery' ),
					help:
						attributes.albumCategories === undefined
							? __(
									'Using the categories from plugin settings.',
									'contributor-photo-gallery'
								)
							: null,
				},
				checkboxes.length
					? checkboxes
					: el(
							'p',
							null,
							__(
								'Photo categories could not be loaded.',
								'contributor-photo-gallery'
							)
						)
			),
			choiceControl( {
				label: __( 'Album order', 'contributor-photo-gallery' ),
				choices: ALBUM_ORDERS,
				value: attributes.albumOrder,
				fallback: defaults.albumOrder || 'count',
				onChange( value ) {
					setAttributes( { albumOrder: value } );
				},
			} ),
			resetButton(
				[ 'albumCategories', 'albumOrder' ],
				attributes,
				setAttributes
			)
		);
	}

	function Placeholder( props ) {
		return el(
			components.Placeholder,
			{
				icon: 'format-gallery',
				label: __(
					'Contributor Photo Gallery',
					'contributor-photo-gallery'
				),
				instructions: __(
					'Enter a WordPress.org username or numeric user ID to show their photo contributions.',
					'contributor-photo-gallery'
				),
			},
			el( components.TextControl, {
				label: __(
					'WordPress.org username or user ID',
					'contributor-photo-gallery'
				),
				hideLabelFromVision: true,
				placeholder: __(
					'e.g. makarandmane',
					'contributor-photo-gallery'
				),
				value: props.attributes.userId,
				onChange( value ) {
					props.setAttributes( { userId: value.trim() } );
				},
			} ),
			props.settingsUrl &&
				el(
					components.ExternalLink,
					{ href: props.settingsUrl },
					__(
						'Or set a default in plugin settings',
						'contributor-photo-gallery'
					)
				)
		);
	}

	function Edit( props ) {
		const attributes = props.attributes;
		const setAttributes = props.setAttributes;
		const blockProps = blockEditor.useBlockProps();

		const effectiveUserId = attributes.userId || defaultUserId;
		const perPage = attributes.perPage || defaultPerPage;
		const columns = attributes.columns || defaultColumns;
		const albums =
			( attributes.displayMode || defaults.displayMode ) === 'albums';

		const inspector = el(
			blockEditor.InspectorControls,
			null,
			el(
				components.PanelBody,
				{
					title: __(
						'Gallery settings',
						'contributor-photo-gallery'
					),
					initialOpen: true,
				},
				el( components.TextControl, {
					label: __(
						'WordPress.org username or user ID',
						'contributor-photo-gallery'
					),
					help: defaultUserId
						? sprintf(
								/* translators: %s: default user from plugin settings. */
								__(
									'Leave empty to use the default from settings (%s).',
									'contributor-photo-gallery'
								),
								defaultUserId
							)
						: __(
								'No default user is set in plugin settings.',
								'contributor-photo-gallery'
							),
					value: attributes.userId,
					onChange( value ) {
						setAttributes( { userId: value.trim() } );
					},
				} ),
				choiceControl( {
					label: __( 'Display mode', 'contributor-photo-gallery' ),
					choices: MODES,
					value: attributes.displayMode,
					fallback: defaults.displayMode || 'grid',
					onChange( value ) {
						setAttributes( { displayMode: value } );
					},
				} ),
				! albums &&
					el( components.RangeControl, {
						label: __(
							'Number of photos',
							'contributor-photo-gallery'
						),
						value: perPage,
						min: 1,
						max: 50,
						onChange( value ) {
							setAttributes( { perPage: value } );
						},
					} ),
				el( components.RangeControl, {
					label: __( 'Columns', 'contributor-photo-gallery' ),
					value: columns,
					min: 1,
					max: 6,
					onChange( value ) {
						setAttributes( { columns: value } );
					},
				} ),
				defaults.settingsUrl &&
					el(
						'p',
						null,
						el(
							components.ExternalLink,
							{ href: defaults.settingsUrl },
							__(
								'Card styles and colors',
								'contributor-photo-gallery'
							)
						)
					)
			),
			albums && albumPanel( attributes, setAttributes ),
			stylePanels( attributes, setAttributes )
		);

		const body = effectiveUserId
			? el(
					components.Disabled,
					null,
					el( ServerSideRender, {
						block: props.name,
						attributes,
						skipBlockSupportAttributes: true,
					} )
				)
			: el( Placeholder, {
					attributes,
					setAttributes,
					settingsUrl: defaults.settingsUrl,
				} );

		return el( Fragment, null, inspector, el( 'div', blockProps, body ) );
	}

	wp.blocks.registerBlockType( 'contributor-photo-gallery/gallery', {
		edit: Edit,
		save() {
			return null;
		},
		transforms: {
			from: [
				{
					type: 'shortcode',
					tag: [ 'cp_gallery', 'wpcontrib_photos' ],
					attributes: {
						userId: {
							type: 'string',
							shortcode( attrs ) {
								return attrs.named.user_id || '';
							},
						},
						perPage: {
							type: 'number',
							shortcode( attrs ) {
								const n = parseInt( attrs.named.per_page, 10 );
								return isNaN( n ) ? undefined : n;
							},
						},
						columns: {
							type: 'number',
							shortcode( attrs ) {
								const n = parseInt( attrs.named.columns, 10 );
								return isNaN( n ) ? undefined : n;
							},
						},
						displayMode: {
							type: 'string',
							shortcode( attrs ) {
								const mode = attrs.named.layout;
								return mode === 'albums' || mode === 'grid'
									? mode
									: undefined;
							},
						},
						albumCategories: {
							type: 'array',
							shortcode( attrs ) {
								const list = ( attrs.named.categories || '' )
									.split( ',' )
									.map( function ( slug ) {
										return slug.trim();
									} )
									.filter( Boolean );
								return list.length ? list : undefined;
							},
						},
						albumOrder: {
							type: 'string',
							shortcode( attrs ) {
								return [ 'count', 'name', 'custom' ].indexOf(
									attrs.named.order
								) === -1
									? undefined
									: attrs.named.order;
							},
						},
					},
				},
			],
		},
	} );
} )( window.wp, window.cpglryBlockSettings );
