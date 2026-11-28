<?php
/**
 * What the pre-submission runtime check exercises in THIS plugin. The only
 * file in bin/presubmit/ to edit for your plugin; runtime.php does the rest.
 *
 * Every key is optional. Callbacks run on a clean site with WP_DEBUG, as the
 * administrator, after activation. Callbacks that return text add it to the
 * results line as "key=value" pairs.
 *
 * This plugin starts its admin class on every request (not only under
 * is_admin()), so 'setup' only has to configure a gallery to show.
 *
 * Run by bin/presubmit/run.sh inside WordPress Playground; not part of the plugin.
 */

return array(
	// Option and transient names start with cpglry_ (not the Text Domain).
	'prefix'        => 'cpglry',

	// A WordPress.org photo contributor to show, so the shortcodes render a gallery.
	'setup'         => static function () {
		$options                    = cpglry_get_plugin_options();
		$options['default_user_id'] = '21053005';
		update_option( 'cpglry_options', $options );
	},

	// The block, the current shortcode and the legacy one.
	'render'        => array(
		'<!-- wp:contributor-photo-gallery/gallery {"perPage":2,"columns":2} /-->',
		'<!-- wp:contributor-photo-gallery/gallery {"perPage":2,"columns":2,"cardStyle":"polaroid","captionAlignment":"left","captionColor":"#ff0000","lazyLoading":false} /-->',
		'[cp_gallery per_page="4" columns="2"]',
		'[wpcontrib_photos per_page="2"]',
	),

	// Galleries rendered, photo cards in them, and error boxes (e.g. no network).
	'check_render'  => static function ( $html ) {
		return 'galleries=' . substr_count( $html, 'cpg-gallery-grid' )
			. ' cards=' . substr_count( $html, 'cpg-photo-card' )
			. ' errors=' . substr_count( $html, 'cpg-shortcode-error' )
			. ' block_style_override=' . substr_count( $html, 'cpg-style-polaroid' )
			. ' block_caption_override=' . substr_count( $html, '--cpg-caption-align: left' );
	},

	// Prints the settings page.
	'settings_page' => static function () {
		$GLOBALS['plugin_page'] = 'contributor-photo-gallery';
		$admin                  = new CPGLRY_Admin();
		$admin->admin_init();
		$admin->settings_page();
	},

	// The top-level menu page, where the admin CSS and JS must load.
	'own_screen'    => 'toplevel_page_contributor-photo-gallery',
);
