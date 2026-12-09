<?php
/**
 * Plugin Name: Contributor Photo Gallery
 * Plugin URI: https://wordpress.org/plugins/contributor-photo-gallery/
 * Description: Showcase your contributions to WordPress.org/photos with elegant and responsive photo galleries.
 * Version: 3.2.3
 * Requires at least: 5.8
 * Requires PHP: 8.0
 * Author: HelloSatya (Satyam Vishwakarma)
 * Author URI: https://hellosatya.com/
 * License: GPL v3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: contributor-photo-gallery
 * Domain Path: /languages
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CPGLRY_VERSION', '3.2.3' );
define( 'CPGLRY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CPGLRY_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

/*
 * Includes
 */
require_once CPGLRY_PLUGIN_PATH . 'includes/helpers.php';
require_once CPGLRY_PLUGIN_PATH . 'includes/class-cpglry-frontend.php';
require_once CPGLRY_PLUGIN_PATH . 'includes/class-cpglry-admin.php';
require_once CPGLRY_PLUGIN_PATH . 'includes/class-cpglry-cache.php';
require_once CPGLRY_PLUGIN_PATH . 'includes/class-cpglry-api.php';
require_once CPGLRY_PLUGIN_PATH . 'includes/class-cpglry-albums.php';
require_once CPGLRY_PLUGIN_PATH . 'includes/class-cpglry-block.php';

/*
 * Init
 */
new CPGLRY_Frontend();
new CPGLRY_Admin();
new CPGLRY_Block();
new CPGLRY_Albums();

// Stop background album refreshes when the plugin is deactivated.
register_deactivation_hook(
	__FILE__,
	function () {
		wp_unschedule_hook( CPGLRY_Albums::REFRESH_HOOK );
	}
);

/*
 * Preserve legacy options on upgrade (safe migration)
 * Example: if older installs stored options under 'wpcontrib_options' we'll copy into 'cpglry_options'
 */
register_activation_hook(
	__FILE__,
	function () {
		// If new option already exists, nothing to do
		if ( get_option( 'cpglry_options' ) !== false ) {
			return;
		}

		// Try migrating from a common legacy option key
		$legacy_keys = array( 'wpcontrib_options', 'wpcontrib_photos_settings', 'contrib_photo_settings' );
		foreach ( $legacy_keys as $lk ) {
			$legacy = get_option( $lk );
			if ( ! empty( $legacy ) && is_array( $legacy ) ) {
				// merge with defaults to be safe
				$defaults = cpglry_get_default_options();
				$merged   = array_merge( $defaults, $legacy );
				update_option( 'cpglry_options', $merged );
				// keep the legacy option in place (do not delete automatically)
				return;
			}
		}

		add_action(
			'update_option_cpglry_options',
			function ( $old_value, $value, $option_name ) {
				// Only clear if values actually changed
				if ( $old_value === $value ) {
					return;
				}

				// If cpglry_Cache exists, call its clear method; otherwise, try to delete a known transient
				if ( class_exists( 'CPGLRY_Cache' ) && method_exists( 'CPGLRY_Cache', 'clear' ) ) {
					CPGLRY_Cache::clear();
				} else {
					// Fallback: remove a known plugin transient prefix if used
					global $wpdb;
					// Example: clear any transient beginning with 'cpglry_photos_'
                    $wpdb->query( // phpcs:ignore
						$wpdb->prepare(
							"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
							'_transient_cpglry_photos_%'
						)
					);
				}
			},
			10,
			3
		);

		// If nothing to migrate, ensure defaults exist
		add_option( 'cpglry_options', cpglry_get_default_options() );
	}
);

/*
 * AJAX: clear cached photo data (settings page). The live preview and the
 * contributor lookup are handled in CPGLRY_Admin.
 */

add_action(
	'wp_ajax_wpcpglry_clear_cache',
	function () {
		check_ajax_referer( 'wpcpglry_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions' ), 403 );
		}

		if ( function_exists( 'cpglry_clear_photo_cache' ) ) {
			try {
				cpglry_clear_photo_cache();
				wp_send_json_success( array( 'message' => 'Cache cleared' ) );
			} catch ( Exception $e ) {
				wp_send_json_error( array( 'message' => 'Error clearing cache: ' . $e->getMessage() ), 500 );
			}
		} else {
			wp_send_json_success( array( 'message' => 'Cache cleared (no cache function found)' ) );
		}
	}
);


/*
 * Shortcode compatibility:
 * - New shortcode: [cp_gallery]
 * - Legacy shortcode preserved: [wpcontrib_photos] (calls the same handler)
 * Implementation: handler lives in CPGLRY_Frontend class for clean separation.
 */
if ( ! function_exists( 'cpglry_shortcode_handler' ) ) {
	function cpglry_shortcode_handler( $atts = array() ) {
		// Delegate to class frontend static helper
		if ( class_exists( 'CPGLRY_Frontend' ) && method_exists( 'CPGLRY_Frontend', 'render_shortcode' ) ) {
			return CPGLRY_Frontend::render_shortcode( $atts );
		}
		return '';
	}
}
add_shortcode( 'cp_gallery', 'cpglry_shortcode_handler' );
add_shortcode( 'wpcontrib_photos', 'cpglry_shortcode_handler' );
