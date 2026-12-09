<?php
/**
 * Guided first-run setup: connect a contributor, pick a layout, pick a card style.
 *
 * Expects $cpglry_options from CPGLRY_Admin::settings_page().
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cpglry_page_url   = admin_url( 'admin.php?page=' . CPGLRY_Admin::PAGE );
$cpglry_returning  = ! empty( $cpglry_options['default_user_id'] );
$cpglry_setup_keys = array( 'default_user_id', 'default_columns', 'default_per_page', 'card_style' );
$cpglry_styles     = array(
	'default'  => __( 'Modern', 'contributor-photo-gallery' ),
	'polaroid' => __( 'Polaroid', 'contributor-photo-gallery' ),
	'circle'   => __( 'Circle', 'contributor-photo-gallery' ),
	'fixed'    => __( 'Fixed height', 'contributor-photo-gallery' ),
);
?>
<div class="wrap cpgs cpgs-setup">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Set up Contributor Photo Gallery', 'contributor-photo-gallery' ); ?></h1>

	<div class="cpgs-setup-card">
		<div class="cpgs-setup-head">
			<span class="dashicons dashicons-camera" aria-hidden="true"></span>
			<div>
				<h2><?php esc_html_e( 'Set up your photo gallery', 'contributor-photo-gallery' ); ?></h2>
				<p><?php esc_html_e( 'Three quick steps. You can change everything later.', 'contributor-photo-gallery' ); ?></p>
			</div>
		</div>

		<ol class="cpgs-steps" aria-label="<?php esc_attr_e( 'Setup steps', 'contributor-photo-gallery' ); ?>">
			<li class="is-current" data-step="1"><span>1</span> <?php esc_html_e( 'Connect', 'contributor-photo-gallery' ); ?></li>
			<li data-step="2"><span>2</span> <?php esc_html_e( 'Layout', 'contributor-photo-gallery' ); ?></li>
			<li data-step="3"><span>3</span> <?php esc_html_e( 'Style', 'contributor-photo-gallery' ); ?></li>
		</ol>

		<form method="post" action="options.php" class="cpgs-setup-form" id="cpgs-setup-form">
			<?php
			// Like settings_fields(), but return to the studio after saving, not to setup.
			?>
			<input type="hidden" name="option_page" value="cpglry_settings" />
			<input type="hidden" name="action" value="update" />
			<?php wp_nonce_field( 'cpglry_settings-options', '_wpnonce', false ); ?>
			<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( add_query_arg( 'setup', 'done', $cpglry_page_url ) ); ?>" />

			<?php
			// Keep every setting the steps don't ask about.
			foreach ( $cpglry_options as $cpglry_key => $cpglry_value ) {
				if ( in_array( $cpglry_key, $cpglry_setup_keys, true ) ) {
					continue;
				}
				// Array settings (album selection, order, covers) are sent one value per field.
				foreach ( is_array( $cpglry_value ) ? $cpglry_value : array( '' => $cpglry_value ) as $cpglry_sub => $cpglry_sub_value ) {
					$cpglry_name = 'cpglry_options[' . $cpglry_key . ']' . ( is_array( $cpglry_value ) ? '[' . $cpglry_sub . ']' : '' );
					printf( '<input type="hidden" name="%1$s" value="%2$s" />', esc_attr( $cpglry_name ), esc_attr( $cpglry_sub_value ) );
				}
			}
			?>

			<section class="cpgs-step is-current" data-step="1">
				<h3><label for="cpgs-setup-user"><?php esc_html_e( 'Which WordPress.org account should the gallery show?', 'contributor-photo-gallery' ); ?></label></h3>
				<p class="cpgs-help">
					<?php
					printf(
						/* translators: %s: link to the WordPress.org Photo Directory. */
						esc_html__( 'Use the username you sign in to WordPress.org with, or your numeric user ID. Your photos must be published in the %s.', 'contributor-photo-gallery' ),
						'<a href="https://wordpress.org/photos/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Photo Directory', 'contributor-photo-gallery' ) . '</a>'
					);
					?>
				</p>
				<div class="cpgs-inline">
					<input type="text" id="cpgs-setup-user" name="cpglry_options[default_user_id]" value="<?php echo esc_attr( $cpglry_options['default_user_id'] ); ?>" class="regular-text" placeholder="hellosatya" autocomplete="off" spellcheck="false" />
					<button type="button" class="button" id="cpgs-find"><?php esc_html_e( 'Find', 'contributor-photo-gallery' ); ?></button>
				</div>
				<p class="cpgs-error" id="cpgs-setup-user-error" role="alert" hidden></p>
				<div class="cpgs-found" id="cpgs-found" aria-live="polite" hidden></div>
			</section>

			<section class="cpgs-step" data-step="2">
				<h3><?php esc_html_e( 'How should the gallery be laid out?', 'contributor-photo-gallery' ); ?></h3>
				<fieldset class="cpgs-field">
					<legend><?php esc_html_e( 'Columns', 'contributor-photo-gallery' ); ?></legend>
					<div class="cpgs-segmented">
						<?php for ( $cpglry_i = 1; $cpglry_i <= 6; $cpglry_i++ ) : ?>
							<label><input type="radio" name="cpglry_options[default_columns]" value="<?php echo esc_attr( $cpglry_i ); ?>" <?php checked( (int) $cpglry_options['default_columns'], $cpglry_i ); ?> /><span><?php echo esc_html( number_format_i18n( $cpglry_i ) ); ?></span></label>
						<?php endfor; ?>
					</div>
				</fieldset>
				<div class="cpgs-field">
					<label for="cpgs-setup-per-page"><?php esc_html_e( 'Photos per gallery', 'contributor-photo-gallery' ); ?></label>
					<div class="cpgs-range">
						<input type="range" min="1" max="50" step="1" value="<?php echo esc_attr( $cpglry_options['default_per_page'] ); ?>" data-sync="#cpgs-setup-per-page" aria-hidden="true" tabindex="-1" />
						<input type="number" id="cpgs-setup-per-page" name="cpglry_options[default_per_page]" min="1" max="50" value="<?php echo esc_attr( $cpglry_options['default_per_page'] ); ?>" class="small-text" />
					</div>
				</div>
				<div class="cpgs-mini-grid" id="cpgs-mini-grid" aria-hidden="true"></div>
			</section>

			<section class="cpgs-step" data-step="3">
				<h3><?php esc_html_e( 'Pick a card style', 'contributor-photo-gallery' ); ?></h3>
				<fieldset class="cpgs-field">
					<legend class="screen-reader-text"><?php esc_html_e( 'Card style', 'contributor-photo-gallery' ); ?></legend>
					<div class="cpgs-tiles">
						<?php foreach ( $cpglry_styles as $cpglry_value => $cpglry_label ) : ?>
							<label class="cpgs-tile">
								<input type="radio" name="cpglry_options[card_style]" value="<?php echo esc_attr( $cpglry_value ); ?>" <?php checked( $cpglry_options['card_style'], $cpglry_value ); ?> />
								<span class="cpgs-tile-art cpgs-art-<?php echo esc_attr( $cpglry_value ); ?>" aria-hidden="true"></span>
								<span class="cpgs-tile-label"><?php echo esc_html( $cpglry_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<p class="cpgs-help"><?php esc_html_e( 'Colors, borders, shadows and captions can be fine-tuned after setup, with a live preview.', 'contributor-photo-gallery' ); ?></p>
			</section>

			<div class="cpgs-setup-foot">
				<a href="<?php echo esc_url( add_query_arg( 'view', 'studio', $cpglry_page_url ) ); ?>" class="cpgs-skip"><?php $cpglry_returning ? esc_html_e( 'Back to settings', 'contributor-photo-gallery' ) : esc_html_e( 'Skip setup', 'contributor-photo-gallery' ); ?></a>
				<span class="cpgs-spacer"></span>
				<button type="button" class="button" id="cpgs-back" hidden><?php esc_html_e( 'Back', 'contributor-photo-gallery' ); ?></button>
				<button type="button" class="button button-primary" id="cpgs-next"><?php esc_html_e( 'Continue', 'contributor-photo-gallery' ); ?></button>
				<button type="submit" class="button button-primary" id="cpgs-finish" hidden><?php esc_html_e( 'Finish setup', 'contributor-photo-gallery' ); ?></button>
			</div>
		</form>
	</div>
</div>
