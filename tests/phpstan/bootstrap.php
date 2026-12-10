<?php
/**
 * Constants the plugin defines at runtime, so PHPStan knows their types.
 *
 * @package ContributorPhotoGallery
 */

define( 'CPGLRY_VERSION', '0.0.0' );
define( 'CPGLRY_PLUGIN_URL', 'https://example.test/wp-content/plugins/contributor-photo-gallery/' );
define( 'CPGLRY_PLUGIN_PATH', __DIR__ . '/../../' );

// WordPress core constant the stubs don't define.
define( 'WPINC', 'wp-includes' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant.
