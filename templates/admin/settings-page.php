<?php
/**
 * Settings studio: overview strip, tabbed settings, live preview and save bar.
 *
 * Expects $cpglry_options, $cpglry_profile (array, WP_Error or null),
 * $cpglry_albums (album data, WP_Error or null) and $cpglry_pages from
 * CPGLRY_Admin::settings_page().
 *
 * @package ContributorPhotoGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cpglry_page_url   = admin_url( 'admin.php?page=' . CPGLRY_Admin::PAGE );
$cpglry_tabs       = array(
	'source'   => __( 'Source', 'contributor-photo-gallery' ),
	'layout'   => __( 'Layout', 'contributor-photo-gallery' ),
	'cards'    => __( 'Cards', 'contributor-photo-gallery' ),
	'captions' => __( 'Captions', 'contributor-photo-gallery' ),
	'advanced' => __( 'Advanced', 'contributor-photo-gallery' ),
);
$cpglry_styles     = array(
	'default'  => __( 'Modern', 'contributor-photo-gallery' ),
	'polaroid' => __( 'Polaroid', 'contributor-photo-gallery' ),
	'circle'   => __( 'Circle', 'contributor-photo-gallery' ),
	'fixed'    => __( 'Fixed height', 'contributor-photo-gallery' ),
);
$cpglry_shadows    = array(
	'none'   => __( 'None', 'contributor-photo-gallery' ),
	'subtle' => __( 'Light', 'contributor-photo-gallery' ),
	'medium' => __( 'Medium', 'contributor-photo-gallery' ),
	'strong' => __( 'Strong', 'contributor-photo-gallery' ),
);
$cpglry_borders    = array(
	'none'   => __( 'None', 'contributor-photo-gallery' ),
	'solid'  => __( 'Solid', 'contributor-photo-gallery' ),
	'dashed' => __( 'Dashed', 'contributor-photo-gallery' ),
	'dotted' => __( 'Dotted', 'contributor-photo-gallery' ),
);
$cpglry_aligns     = array(
	'left'   => __( 'Left', 'contributor-photo-gallery' ),
	'center' => __( 'Center', 'contributor-photo-gallery' ),
	'right'  => __( 'Right', 'contributor-photo-gallery' ),
);
$cpglry_modes      = array(
	'grid'   => __( 'Grid', 'contributor-photo-gallery' ),
	'albums' => __( 'Albums', 'contributor-photo-gallery' ),
);
$cpglry_orders     = array(
	'count'  => __( 'Most photos', 'contributor-photo-gallery' ),
	'name'   => __( 'A to Z', 'contributor-photo-gallery' ),
	'custom' => __( 'Custom', 'contributor-photo-gallery' ),
);
$cpglry_album_rows = is_array( $cpglry_albums ) ? CPGLRY_Albums::sort( $cpglry_albums['albums'], $cpglry_options['album_order'], $cpglry_options['album_custom_order'] ) : array();
$cpglry_album_mode = 'albums' === $cpglry_options['display_mode'];
$cpglry_examples   = array(
	array( __( 'Portfolio page', 'contributor-photo-gallery' ), '[cp_gallery per_page="20" columns="4"]' ),
	array( __( 'About page', 'contributor-photo-gallery' ), '[cp_gallery per_page="12" columns="3"]' ),
	array( __( 'Blog post', 'contributor-photo-gallery' ), '[cp_gallery per_page="6" columns="2"]' ),
	array( __( 'Sidebar', 'contributor-photo-gallery' ), '[cp_gallery per_page="4" columns="1"]' ),
	array( __( 'Albums by category', 'contributor-photo-gallery' ), '[cp_gallery layout="albums" columns="3"]' ),
	array( __( 'Two albums only', 'contributor-photo-gallery' ), '[cp_gallery layout="albums" categories="nature,animals"]' ),
);

/**
 * Prints a color field: picker, hex text field and Reset button.
 *
 * @param string $key     Option key.
 * @param string $label   Field label.
 * @param string $value   Current color.
 * @param string $default Default color.
 */
$cpglry_color_field = static function ( $key, $label, $value, $default ) {
	?>
	<div class="cpgs-field">
		<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
		<div class="cpg-color-group">
			<input type="color" id="<?php echo esc_attr( $key ); ?>" name="cpglry_options[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="cpg-color-picker" />
			<input type="text" value="<?php echo esc_attr( $value ); ?>" class="cpg-color-text" maxlength="7" spellcheck="false" placeholder="<?php echo esc_attr( $default ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field label, such as Card background. */ __( '%s hex value', 'contributor-photo-gallery' ), $label ) ); ?>" />
			<button type="button" class="button cpg-color-reset" data-default="<?php echo esc_attr( $default ); ?>"><?php esc_html_e( 'Reset', 'contributor-photo-gallery' ); ?></button>
		</div>
	</div>
	<?php
};

/**
 * Prints a toggle switch for a 0/1 option.
 *
 * @param string $key   Option key.
 * @param string $label Toggle label.
 * @param string $help  Help text.
 * @param int    $value Current value.
 */
$cpglry_toggle = static function ( $key, $label, $help, $value ) {
	?>
	<div class="cpgs-field cpgs-toggle-field">
		<input type="hidden" name="cpglry_options[<?php echo esc_attr( $key ); ?>]" value="0" />
		<label class="cpgs-toggle">
			<input type="checkbox" id="<?php echo esc_attr( $key ); ?>" name="cpglry_options[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( (int) $value, 1 ); ?> />
			<span class="cpgs-switch" aria-hidden="true"></span>
			<span><?php echo esc_html( $label ); ?></span>
		</label>
		<p class="cpgs-help"><?php echo esc_html( $help ); ?></p>
	</div>
	<?php
};
?>
<div class="wrap cpgs">
	<div class="cpgs-header">
		<div>
			<h1><?php esc_html_e( 'Contributor Photo Gallery', 'contributor-photo-gallery' ); ?></h1>
			<p><?php esc_html_e( 'Show your WordPress.org Photo Directory contributions on your site.', 'contributor-photo-gallery' ); ?></p>
		</div>
		<div class="cpgs-header-actions">
			<a class="button" href="https://wordpress.org/photos/submit/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Contribute photos', 'contributor-photo-gallery' ); ?></a>
			<a class="button" href="https://github.com/askhellosatya/contributor-photo-gallery#readme" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'contributor-photo-gallery' ); ?></a>
		</div>
	</div>

	<?php
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, after options.php redirects back.
	$cpglry_setup_done = isset( $_GET['setup'] ) && 'done' === $_GET['setup'] && ! empty( $cpglry_options['default_user_id'] );
	if ( $cpglry_setup_done ) :
		// The welcome replaces "Settings saved."; errors still show.
		foreach ( get_settings_errors( 'cpglry_options' ) as $cpglry_error ) {
			if ( 'error' === $cpglry_error['type'] ) {
				printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $cpglry_error['message'] ) );
			}
		}
		?>
		<div class="notice notice-success cpgs-welcome">
			<p>
				<strong><?php esc_html_e( "You're set up.", 'contributor-photo-gallery' ); ?></strong>
				<?php esc_html_e( 'Fine-tune the look below, then add the Contributor Photo Gallery block or the [cp_gallery] shortcode to any page.', 'contributor-photo-gallery' ); ?>
			</p>
		</div>
	<?php else : ?>
		<?php settings_errors( 'cpglry_options' ); ?>
	<?php endif; ?>
	<div id="cpgs-notices" aria-live="polite"></div>

	<div class="cpgs-overview">
		<div class="cpgs-account">
			<?php if ( is_array( $cpglry_profile ) ) : ?>
				<?php if ( $cpglry_profile['avatar'] ) : ?>
					<img src="<?php echo esc_url( $cpglry_profile['avatar'] ); ?>" alt="" width="40" height="40" />
				<?php endif; ?>
				<div>
					<strong><?php echo esc_html( $cpglry_profile['name'] ); ?></strong>
					<a href="<?php echo esc_url( $cpglry_profile['link'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View on WordPress.org', 'contributor-photo-gallery' ); ?></a>
				</div>
			<?php elseif ( ! empty( $cpglry_options['default_user_id'] ) ) : ?>
				<span class="dashicons dashicons-admin-users" aria-hidden="true"></span>
				<div>
					<strong>
						<?php
						/* translators: %s: WordPress.org user ID. */
						echo esc_html( sprintf( __( 'Contributor #%s', 'contributor-photo-gallery' ), $cpglry_options['default_user_id'] ) );
						?>
					</strong>
					<span class="cpgs-muted"><?php esc_html_e( "Profile details couldn't be loaded right now.", 'contributor-photo-gallery' ); ?></span>
				</div>
			<?php else : ?>
				<span class="dashicons dashicons-admin-users" aria-hidden="true"></span>
				<div>
					<strong><?php esc_html_e( 'No contributor connected', 'contributor-photo-gallery' ); ?></strong>
					<a href="<?php echo esc_url( add_query_arg( 'view', 'setup', $cpglry_page_url ) ); ?>"><?php esc_html_e( 'Start setup', 'contributor-photo-gallery' ); ?></a>
				</div>
			<?php endif; ?>
		</div>
		<div class="cpgs-stat">
			<span class="cpgs-stat-label"><?php esc_html_e( 'Photos', 'contributor-photo-gallery' ); ?></span>
			<span class="cpgs-stat-value"><?php echo is_array( $cpglry_profile ) && null !== $cpglry_profile['photos'] ? esc_html( number_format_i18n( $cpglry_profile['photos'] ) ) : '&ndash;'; ?></span>
		</div>
		<div class="cpgs-stat">
			<span class="cpgs-stat-label"><?php esc_html_e( 'Pages with a gallery', 'contributor-photo-gallery' ); ?></span>
			<span class="cpgs-stat-value"><?php echo esc_html( number_format_i18n( $cpglry_pages ) ); ?></span>
		</div>
		<div class="cpgs-quick">
			<button type="button" class="button cpgs-copy" data-code="[cp_gallery]"><span class="dashicons dashicons-shortcode" aria-hidden="true"></span><?php esc_html_e( 'Copy shortcode', 'contributor-photo-gallery' ); ?></button>
			<button type="button" class="button wpcpg-clear-cache"><span class="dashicons dashicons-update" aria-hidden="true"></span><?php esc_html_e( 'Clear cache', 'contributor-photo-gallery' ); ?></button>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'view', 'setup', $cpglry_page_url ) ); ?>"><span class="dashicons dashicons-controls-repeat" aria-hidden="true"></span><?php esc_html_e( 'Run setup again', 'contributor-photo-gallery' ); ?></a>
		</div>
	</div>

	<form method="post" action="options.php" class="cpgs-form" id="cpgs-form">
		<?php settings_fields( 'cpglry_settings' ); ?>

		<div class="cpgs-studio">
			<div class="cpgs-panel">
				<div class="cpgs-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'contributor-photo-gallery' ); ?>">
					<?php $cpglry_first = true; ?>
					<?php foreach ( $cpglry_tabs as $cpglry_id => $cpglry_label ) : ?>
						<button type="button" role="tab" id="cpgs-tab-<?php echo esc_attr( $cpglry_id ); ?>" aria-controls="cpgs-panel-<?php echo esc_attr( $cpglry_id ); ?>" aria-selected="<?php echo $cpglry_first ? 'true' : 'false'; ?>" tabindex="<?php echo $cpglry_first ? '0' : '-1'; ?>"><?php echo esc_html( $cpglry_label ); ?></button>
						<?php $cpglry_first = false; ?>
					<?php endforeach; ?>
				</div>

				<section class="cpgs-tabpanel" role="tabpanel" id="cpgs-panel-source" aria-labelledby="cpgs-tab-source">
					<div class="cpgs-field">
						<label for="default_user_id"><?php esc_html_e( 'WordPress.org username or user ID', 'contributor-photo-gallery' ); ?></label>
						<input type="text" id="default_user_id" name="cpglry_options[default_user_id]" value="<?php echo esc_attr( $cpglry_options['default_user_id'] ); ?>" class="regular-text" placeholder="hellosatya" autocomplete="off" spellcheck="false" />
						<p class="cpgs-help"><?php esc_html_e( 'A username is converted to its numeric user ID when you save.', 'contributor-photo-gallery' ); ?></p>
					</div>
				</section>

				<section class="cpgs-tabpanel" role="tabpanel" id="cpgs-panel-layout" aria-labelledby="cpgs-tab-layout" hidden>
					<fieldset class="cpgs-field">
						<legend><?php esc_html_e( 'Display mode', 'contributor-photo-gallery' ); ?></legend>
						<div class="cpgs-segmented">
							<?php foreach ( $cpglry_modes as $cpglry_value => $cpglry_label ) : ?>
								<label><input type="radio" name="cpglry_options[display_mode]" value="<?php echo esc_attr( $cpglry_value ); ?>" <?php checked( $cpglry_options['display_mode'], $cpglry_value ); ?> /><span><?php echo esc_html( $cpglry_label ); ?></span></label>
							<?php endforeach; ?>
						</div>
						<p class="cpgs-help"><?php esc_html_e( 'Albums group your photos by Photo Directory category. Each album opens all of its photos in a lightbox.', 'contributor-photo-gallery' ); ?></p>
					</fieldset>
					<fieldset class="cpgs-field">
						<legend><?php esc_html_e( 'Columns', 'contributor-photo-gallery' ); ?></legend>
						<div class="cpgs-segmented">
							<?php for ( $cpglry_i = 1; $cpglry_i <= 6; $cpglry_i++ ) : ?>
								<label><input type="radio" name="cpglry_options[default_columns]" value="<?php echo esc_attr( $cpglry_i ); ?>" <?php checked( (int) $cpglry_options['default_columns'], $cpglry_i ); ?> /><span><?php echo esc_html( number_format_i18n( $cpglry_i ) ); ?></span></label>
							<?php endfor; ?>
						</div>
						<p class="cpgs-help"><?php esc_html_e( 'Galleries switch to one column on small screens.', 'contributor-photo-gallery' ); ?></p>
					</fieldset>
					<div class="cpgs-field" data-cpgs-mode="grid" <?php echo $cpglry_album_mode ? 'hidden' : ''; ?>>
						<label for="default_per_page"><?php esc_html_e( 'Photos per gallery', 'contributor-photo-gallery' ); ?></label>
						<div class="cpgs-range">
							<input type="range" min="1" max="50" step="1" value="<?php echo esc_attr( $cpglry_options['default_per_page'] ); ?>" data-sync="#default_per_page" aria-hidden="true" tabindex="-1" />
							<input type="number" id="default_per_page" name="cpglry_options[default_per_page]" min="1" max="50" value="<?php echo esc_attr( $cpglry_options['default_per_page'] ); ?>" class="small-text" />
						</div>
						<p class="cpgs-help"><?php esc_html_e( 'The preview shows up to two rows.', 'contributor-photo-gallery' ); ?></p>
					</div>
					<fieldset class="cpgs-field" data-cpgs-mode="albums" <?php echo $cpglry_album_mode ? '' : 'hidden'; ?>>
						<legend><?php esc_html_e( 'Album order', 'contributor-photo-gallery' ); ?></legend>
						<div class="cpgs-segmented">
							<?php foreach ( $cpglry_orders as $cpglry_value => $cpglry_label ) : ?>
								<label><input type="radio" name="cpglry_options[album_order]" value="<?php echo esc_attr( $cpglry_value ); ?>" <?php checked( $cpglry_options['album_order'], $cpglry_value ); ?> /><span><?php echo esc_html( $cpglry_label ); ?></span></label>
							<?php endforeach; ?>
						</div>
						<p class="cpgs-help"><?php esc_html_e( 'For a custom order, drag the categories below or use their arrow buttons.', 'contributor-photo-gallery' ); ?></p>
					</fieldset>
					<fieldset class="cpgs-field" data-cpgs-mode="albums" <?php echo $cpglry_album_mode ? '' : 'hidden'; ?>>
						<legend><?php esc_html_e( 'Categories', 'contributor-photo-gallery' ); ?></legend>
						<?php if ( ! $cpglry_album_rows ) : ?>
							<?php
							// Nothing to list: keep the saved selection, order and covers as they are.
							foreach ( array( 'album_hidden', 'album_custom_order', 'album_covers' ) as $cpglry_key ) {
								foreach ( (array) $cpglry_options[ $cpglry_key ] as $cpglry_sub => $cpglry_sub_value ) {
									printf( '<input type="hidden" name="%1$s" value="%2$s" />', esc_attr( 'cpglry_options[' . $cpglry_key . '][' . $cpglry_sub . ']' ), esc_attr( $cpglry_sub_value ) );
								}
							}
							?>
						<?php endif; ?>
						<?php if ( is_wp_error( $cpglry_albums ) ) : ?>
							<p class="cpgs-help"><?php echo esc_html( $cpglry_albums->get_error_message() ); ?></p>
						<?php elseif ( ! $cpglry_album_rows ) : ?>
							<p class="cpgs-help"><?php esc_html_e( 'No categorized photos found for this contributor yet.', 'contributor-photo-gallery' ); ?></p>
						<?php else : ?>
							<p class="cpgs-help"><?php esc_html_e( 'Untick a category to hide its album. New categories show automatically.', 'contributor-photo-gallery' ); ?></p>
							<ul class="cpgs-albums" id="cpgs-albums">
								<?php foreach ( $cpglry_album_rows as $cpglry_album ) : ?>
									<?php
									$cpglry_slug      = $cpglry_album['slug'];
									$cpglry_count     = count( $cpglry_album['photos'] );
									$cpglry_cover_id  = absint( $cpglry_options['album_covers'][ $cpglry_slug ] ?? 0 );
									$cpglry_cover_id  = in_array( $cpglry_cover_id, $cpglry_album['photos'], true ) ? $cpglry_cover_id : 0;
									$cpglry_row_id    = 'cpgs-album-' . $cpglry_slug;
									$cpglry_newest    = __( 'Newest photo', 'contributor-photo-gallery' );
									$cpglry_cover_txt = $cpglry_cover_id ? $cpglry_albums['photos'][ $cpglry_cover_id ]['title'] : $cpglry_newest;
									?>
									<li class="cpgs-album" data-slug="<?php echo esc_attr( $cpglry_slug ); ?>">
										<input type="hidden" name="cpglry_options[album_listed][]" value="<?php echo esc_attr( $cpglry_slug ); ?>" />
										<span class="cpgs-album-handle dashicons dashicons-menu" aria-hidden="true"></span>
										<label class="cpgs-album-name" for="<?php echo esc_attr( $cpglry_row_id ); ?>">
											<input type="checkbox" id="<?php echo esc_attr( $cpglry_row_id ); ?>" name="cpglry_options[album_shown][]" value="<?php echo esc_attr( $cpglry_slug ); ?>" <?php checked( ! in_array( $cpglry_slug, $cpglry_options['album_hidden'], true ) ); ?> />
											<span><?php echo esc_html( $cpglry_album['name'] ); ?></span>
											<span class="cpgs-muted"><?php echo esc_html( number_format_i18n( $cpglry_count ) ); ?></span>
										</label>
										<span class="cpgs-album-move">
											<button type="button" class="button-link cpgs-album-up" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: category name. */ __( 'Move %s up', 'contributor-photo-gallery' ), $cpglry_album['name'] ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
											<button type="button" class="button-link cpgs-album-down" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: category name. */ __( 'Move %s down', 'contributor-photo-gallery' ), $cpglry_album['name'] ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
										</span>
										<details class="cpgs-album-cover">
											<summary>
												<?php esc_html_e( 'Cover:', 'contributor-photo-gallery' ); ?>
												<span class="cpgs-album-cover-name" data-newest="<?php echo esc_attr( $cpglry_newest ); ?>"><?php echo esc_html( $cpglry_cover_txt ); ?></span>
											</summary>
											<fieldset class="cpgs-covers">
												<legend class="screen-reader-text">
													<?php
													/* translators: %s: category name. */
													echo esc_html( sprintf( __( 'Cover photo for %s', 'contributor-photo-gallery' ), $cpglry_album['name'] ) );
													?>
												</legend>
												<label class="cpgs-cover-newest">
													<input type="radio" name="cpglry_options[album_covers][<?php echo esc_attr( $cpglry_slug ); ?>]" value="" <?php checked( $cpglry_cover_id, 0 ); ?> />
													<span><?php echo esc_html( $cpglry_newest ); ?></span>
												</label>
												<?php foreach ( $cpglry_album['photos'] as $cpglry_photo_id ) : ?>
													<?php $cpglry_photo = $cpglry_albums['photos'][ $cpglry_photo_id ]; ?>
													<label class="cpgs-cover" title="<?php echo esc_attr( $cpglry_photo['title'] ); ?>">
														<input type="radio" name="cpglry_options[album_covers][<?php echo esc_attr( $cpglry_slug ); ?>]" value="<?php echo esc_attr( $cpglry_photo_id ); ?>" data-title="<?php echo esc_attr( $cpglry_photo['title'] ); ?>" <?php checked( $cpglry_cover_id, $cpglry_photo_id ); ?> />
														<img src="<?php echo esc_url( $cpglry_photo['thumb'] ); ?>" alt="<?php echo esc_attr( $cpglry_photo['title'] ); ?>" width="64" height="64" loading="lazy" />
													</label>
												<?php endforeach; ?>
											</fieldset>
										</details>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</fieldset>
				</section>

				<section class="cpgs-tabpanel" role="tabpanel" id="cpgs-panel-cards" aria-labelledby="cpgs-tab-cards" hidden>
					<fieldset class="cpgs-field">
						<legend><?php esc_html_e( 'Card style', 'contributor-photo-gallery' ); ?></legend>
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
					<?php $cpglry_color_field( 'card_bg_color', __( 'Card background', 'contributor-photo-gallery' ), $cpglry_options['card_bg_color'], '#ffffff' ); ?>
					<fieldset class="cpgs-field">
						<legend><?php esc_html_e( 'Border', 'contributor-photo-gallery' ); ?></legend>
						<div class="cpgs-inline">
							<label class="screen-reader-text" for="card_border_style"><?php esc_html_e( 'Border style', 'contributor-photo-gallery' ); ?></label>
							<select id="card_border_style" name="cpglry_options[card_border_style]">
								<?php foreach ( $cpglry_borders as $cpglry_value => $cpglry_label ) : ?>
									<option value="<?php echo esc_attr( $cpglry_value ); ?>" <?php selected( $cpglry_options['card_border_style'], $cpglry_value ); ?>><?php echo esc_html( $cpglry_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<label class="screen-reader-text" for="card_border_width"><?php esc_html_e( 'Border width in pixels', 'contributor-photo-gallery' ); ?></label>
							<input type="number" id="card_border_width" name="cpglry_options[card_border_width]" min="0" max="10" value="<?php echo esc_attr( $cpglry_options['card_border_width'] ); ?>" class="small-text" />
							<span class="cpgs-muted">px</span>
							<label class="screen-reader-text" for="card_border_color"><?php esc_html_e( 'Border color', 'contributor-photo-gallery' ); ?></label>
							<input type="color" id="card_border_color" name="cpglry_options[card_border_color]" value="<?php echo esc_attr( $cpglry_options['card_border_color'] ); ?>" />
						</div>
					</fieldset>
					<fieldset class="cpgs-field">
						<legend><?php esc_html_e( 'Shadow', 'contributor-photo-gallery' ); ?></legend>
						<div class="cpgs-segmented">
							<?php foreach ( $cpglry_shadows as $cpglry_value => $cpglry_label ) : ?>
								<label><input type="radio" name="cpglry_options[card_shadow_style]" value="<?php echo esc_attr( $cpglry_value ); ?>" <?php checked( $cpglry_options['card_shadow_style'], $cpglry_value ); ?> /><span><?php echo esc_html( $cpglry_label ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				</section>

				<section class="cpgs-tabpanel" role="tabpanel" id="cpgs-panel-captions" aria-labelledby="cpgs-tab-captions" hidden>
					<?php $cpglry_toggle( 'show_captions', __( 'Show captions', 'contributor-photo-gallery' ), __( 'Shows each photo title under the image.', 'contributor-photo-gallery' ), $cpglry_options['show_captions'] ); ?>
					<?php $cpglry_color_field( 'caption_text_color', __( 'Caption color', 'contributor-photo-gallery' ), $cpglry_options['caption_text_color'], '#0f1724' ); ?>
					<fieldset class="cpgs-field">
						<legend><?php esc_html_e( 'Caption alignment', 'contributor-photo-gallery' ); ?></legend>
						<div class="cpgs-segmented">
							<?php foreach ( $cpglry_aligns as $cpglry_value => $cpglry_label ) : ?>
								<label><input type="radio" name="cpglry_options[caption_alignment]" value="<?php echo esc_attr( $cpglry_value ); ?>" <?php checked( $cpglry_options['caption_alignment'], $cpglry_value ); ?> /><span><?php echo esc_html( $cpglry_label ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				</section>

				<section class="cpgs-tabpanel" role="tabpanel" id="cpgs-panel-advanced" aria-labelledby="cpgs-tab-advanced" hidden>
					<div class="cpgs-field">
						<label for="cache_time"><?php esc_html_e( 'Keep photo data for', 'contributor-photo-gallery' ); ?></label>
						<select id="cache_time" name="cpglry_options[cache_time]">
							<?php foreach ( CPGLRY_Admin::cache_choices() as $cpglry_value => $cpglry_label ) : ?>
								<option value="<?php echo esc_attr( $cpglry_value ); ?>" <?php selected( (int) $cpglry_options['cache_time'], $cpglry_value ); ?>><?php echo esc_html( $cpglry_label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="cpgs-help"><?php esc_html_e( 'New photos appear after this time, or right away when you clear the cache.', 'contributor-photo-gallery' ); ?></p>
					</div>
					<div class="cpgs-field">
						<button type="button" class="button cpgs-refresh-albums"><span class="dashicons dashicons-update" aria-hidden="true"></span><?php esc_html_e( 'Refresh photos now', 'contributor-photo-gallery' ); ?></button>
						<p class="cpgs-help"><?php esc_html_e( 'Albums keep showing the saved photos while they update in the background. This fetches them from WordPress.org right away.', 'contributor-photo-gallery' ); ?></p>
					</div>
					<?php $cpglry_toggle( 'open_in_new_tab', __( 'Open photos in a new tab', 'contributor-photo-gallery' ), __( 'Photo links go to WordPress.org; this keeps visitors on your site.', 'contributor-photo-gallery' ), $cpglry_options['open_in_new_tab'] ); ?>
					<?php $cpglry_toggle( 'enable_lazy_loading', __( 'Lazy-load images', 'contributor-photo-gallery' ), __( 'Loads images as visitors scroll, for faster pages.', 'contributor-photo-gallery' ), $cpglry_options['enable_lazy_loading'] ); ?>
				</section>
			</div>

			<aside class="cpgs-preview" aria-labelledby="cpgs-preview-title">
				<div class="cpgs-preview-bar">
					<h2 id="cpgs-preview-title"><?php esc_html_e( 'Live preview', 'contributor-photo-gallery' ); ?></h2>
					<div class="cpgs-devices" role="group" aria-label="<?php esc_attr_e( 'Preview width', 'contributor-photo-gallery' ); ?>">
						<button type="button" data-width="100%" aria-pressed="true" aria-label="<?php esc_attr_e( 'Desktop', 'contributor-photo-gallery' ); ?>"><span class="dashicons dashicons-desktop" aria-hidden="true"></span></button>
						<button type="button" data-width="768px" aria-pressed="false" aria-label="<?php esc_attr_e( 'Tablet', 'contributor-photo-gallery' ); ?>"><span class="dashicons dashicons-tablet" aria-hidden="true"></span></button>
						<button type="button" data-width="375px" aria-pressed="false" aria-label="<?php esc_attr_e( 'Phone', 'contributor-photo-gallery' ); ?>"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span></button>
					</div>
				</div>
				<div class="cpgs-preview-stage">
					<div class="cpgs-preview-frame" id="cpgs-preview" aria-live="polite" aria-busy="true">
						<p class="cpgs-muted"><?php esc_html_e( 'Loading preview…', 'contributor-photo-gallery' ); ?></p>
					</div>
				</div>
				<div class="cpgs-preview-foot">
					<div class="cpgs-code">
						<code>[cp_gallery]</code>
						<button type="button" class="button cpgs-copy" data-code="[cp_gallery]"><?php esc_html_e( 'Copy', 'contributor-photo-gallery' ); ?></button>
					</div>
					<p class="cpgs-help"><?php esc_html_e( 'Add this shortcode, or the Contributor Photo Gallery block, to any page. It uses the settings on this screen.', 'contributor-photo-gallery' ); ?></p>
					<details class="cpgs-examples">
						<summary><?php esc_html_e( 'More shortcode examples', 'contributor-photo-gallery' ); ?></summary>
						<ul>
							<?php foreach ( $cpglry_examples as $cpglry_example ) : ?>
								<li>
									<span><?php echo esc_html( $cpglry_example[0] ); ?></span>
									<code><?php echo esc_html( $cpglry_example[1] ); ?></code>
									<button type="button" class="button button-small cpgs-copy" data-code="<?php echo esc_attr( $cpglry_example[1] ); ?>"><?php esc_html_e( 'Copy', 'contributor-photo-gallery' ); ?></button>
								</li>
							<?php endforeach; ?>
						</ul>
					</details>
				</div>
			</aside>
		</div>

		<div class="cpgs-savebar">
			<span class="cpgs-dirty" id="cpgs-dirty" aria-live="polite"></span>
			<button type="button" class="button" id="cpgs-discard" hidden><?php esc_html_e( 'Discard changes', 'contributor-photo-gallery' ); ?></button>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'contributor-photo-gallery' ); ?></button>
		</div>
	</form>
</div>
