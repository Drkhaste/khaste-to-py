<?php
/**
 * Theme Settings page (Appearance > Theme Settings).
 *
 * @package Dr_Khasteh
 */

defined( 'ABSPATH' ) || exit;

class Dr_Khasteh_Settings {

	const MENU_SLUG = 'dr-khasteh-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_upload' ) );
	}

	public static function add_menu() {
		add_theme_page(
			esc_html__( 'Theme Settings', 'dr-khasteh' ),
			esc_html__( 'Theme Settings', 'dr-khasteh' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function handle_upload() {
		if ( ! isset( $_GET['page'] ) || $_GET['page'] !== self::MENU_SLUG ) {
			return;
		}

		if ( ! isset( $_GET['action'] ) || $_GET['action'] !== 'upload_fonts' ) {
			return;
		}

		if ( ! isset( $_POST['upload_fonts_btn'] ) ) {
			return;
		}

		check_admin_referer( 'dr_khasteh_upload_fonts', 'dr_khasteh_fonts_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'dr-khasteh' ) );
		}

		if ( empty( $_FILES['dr_khasteh_fonts_zip']['tmp_name'] ) ) {
			add_settings_error( 'dr_khasteh_group', 'no_file', __( 'Please select a ZIP file to upload.', 'dr-khasteh' ), 'error' );
			wp_redirect( admin_url( 'themes.php?page=' . self::MENU_SLUG . '&tab=localization' ) );
			exit;
		}

		$file = $_FILES['dr_khasteh_fonts_zip'];

		// Verify file type
		$file_type = wp_check_filetype( $file['name'] );
		if ( $file_type['ext'] !== 'zip' ) {
			add_settings_error( 'dr_khasteh_group', 'invalid_file', __( 'Invalid file type. Please upload a ZIP file.', 'dr-khasteh' ), 'error' );
			wp_redirect( admin_url( 'themes.php?page=' . self::MENU_SLUG . '&tab=localization' ) );
			exit;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;

		$upload_dir = wp_upload_dir();
		$target_dir = $upload_dir['basedir'] . '/dr-khasteh-fonts';

		// Create target dir if not exists
		if ( ! $wp_filesystem->is_dir( $target_dir ) ) {
			$wp_filesystem->mkdir( $target_dir );
		}

		// Temporary directory for extraction
		$temp_dir = $upload_dir['basedir'] . '/dr-khasteh-fonts-temp';
		if ( $wp_filesystem->is_dir( $temp_dir ) ) {
			$wp_filesystem->delete( $temp_dir, true );
		}
		$wp_filesystem->mkdir( $temp_dir );

		// Unzip to temp
		$unzipped = unzip_file( $file['tmp_name'], $temp_dir );

		if ( is_wp_error( $unzipped ) ) {
			add_settings_error( 'dr_khasteh_group', 'unzip_error', $unzipped->get_error_message(), 'error' );
			wp_redirect( admin_url( 'themes.php?page=' . self::MENU_SLUG . '&tab=localization' ) );
			exit;
		}

		// Security: Filter files - only allow specific extensions
		$allowed_exts = array( 'css', 'woff2', 'woff', 'ttf', 'eot', 'otf', 'svg' );

		// Use a recursive function to move files and validate
		self::secure_move_files( $temp_dir, $target_dir, $allowed_exts );

		// Clean up temp
		$wp_filesystem->delete( $temp_dir, true );

		add_settings_error( 'dr_khasteh_group', 'upload_success', __( 'Assets uploaded and localized successfully!', 'dr-khasteh' ), 'updated' );
		wp_redirect( admin_url( 'themes.php?page=' . self::MENU_SLUG . '&tab=localization' ) );
		exit;
	}

	private static function secure_move_files( $source, $destination, $allowed_exts ) {
		global $wp_filesystem;

		if ( ! $wp_filesystem->is_dir( $destination ) ) {
			$wp_filesystem->mkdir( $destination );
		}

		$file_list = $wp_filesystem->dirlist( $source );

		foreach ( $file_list as $file ) {
			$source_path = $source . '/' . $file['name'];
			$dest_path   = $destination . '/' . $file['name'];

			if ( $file['type'] === 'd' ) {
				self::secure_move_files( $source_path, $dest_path, $allowed_exts );
			} else {
				$ext = pathinfo( $file['name'], PATHINFO_EXTENSION );
				if ( in_array( strtolower( $ext ), $allowed_exts, true ) ) {
					$wp_filesystem->copy( $source_path, $dest_path, true );
				}
			}
		}
	}

	/**
	 * Check if local assets exist in the uploads directory.
	 *
	 * @return array Status of local assets.
	 */
	public static function get_localization_status() {
		$upload_dir = wp_upload_dir();
		$base_dir   = $upload_dir['basedir'] . '/dr-khasteh-fonts';

		return array(
			'fonts'      => file_exists( $base_dir . '/local-fonts.css' ),
			'fontawesome' => file_exists( $base_dir . '/fontawesome-local.css' ),
		);
	}

	public static function register_settings() {
		register_setting(
			'dr_khasteh_group',
			'dr_khasteh_highlights',
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_highlights' ),
				'default'           => Dr_Khasteh_Text_Styler_Defaults::highlights(),
			)
		);

		register_setting(
			'dr_khasteh_group',
			'dr_khasteh_boxes',
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_boxes' ),
				'default'           => Dr_Khasteh_Text_Styler_Defaults::boxes(),
			)
		);

		register_setting(
			'dr_khasteh_group',
			'dr_khasteh_post_types',
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_post_types' ),
				'default'           => array( 'post', 'page' ),
			)
		);

		register_setting(
			'dr_khasteh_group',
			'dr_khasteh_font_source',
			array(
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => 'cdn',
			)
		);
	}

	public static function sanitize_highlights( $raw ) {
		if ( ! is_array( $raw ) ) {
			return Dr_Khasteh_Text_Styler_Defaults::highlights();
		}
		$clean = array();
		foreach ( $raw as $item ) {
			$clean[] = array(
				'key'        => sanitize_html_class( $item['key'] ?? '' ),
				'label'      => sanitize_text_field( $item['label'] ?? '' ),
				'color'      => sanitize_hex_color( $item['color'] ?? '#ffffff' ),
				'dark_color' => sanitize_hex_color( $item['dark_color'] ?? '#ffffff' ),
			);
		}
		add_action( 'shutdown', array( 'Dr_Khasteh_Text_Styler_CSS_Generator', 'regenerate' ) );
		return $clean;
	}

	public static function sanitize_boxes( $raw ) {
		if ( ! is_array( $raw ) ) {
			return Dr_Khasteh_Text_Styler_Defaults::boxes();
		}
		$clean = array();
		foreach ( $raw as $item ) {
			$clean[] = array(
				'key'                => sanitize_html_class( $item['key'] ?? '' ),
				'label'              => sanitize_text_field( $item['label'] ?? '' ),
				'bg_color'           => sanitize_hex_color( $item['bg_color'] ?? '#ffffff' ),
				'border_color'       => sanitize_hex_color( $item['border_color'] ?? '#000000' ),
				'dark_bg_color'      => sanitize_hex_color( $item['dark_bg_color'] ?? '#ffffff' ),
				'dark_border_color'  => sanitize_hex_color( $item['dark_border_color'] ?? '#000000' ),
				'border_width'       => absint( $item['border_width'] ?? 2 ),
				'border_radius'      => absint( $item['border_radius'] ?? 6 ),
				'padding'            => absint( $item['padding'] ?? 14 ),
				'margin'             => absint( $item['margin'] ?? 16 ),
			);
		}
		add_action( 'shutdown', array( 'Dr_Khasteh_Text_Styler_CSS_Generator', 'regenerate' ) );
		return $clean;
	}

	public static function sanitize_post_types( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		return array_map( 'sanitize_key', $raw );
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'dr-khasteh' ) );
		}

		$highlights  = get_option( 'dr_khasteh_highlights', Dr_Khasteh_Text_Styler_Defaults::highlights() );
		$boxes       = get_option( 'dr_khasteh_boxes', Dr_Khasteh_Text_Styler_Defaults::boxes() );
		$post_types  = get_option( 'dr_khasteh_post_types', array( 'post', 'page' ) );
		$font_source = get_option( 'dr_khasteh_font_source', 'cdn' );
		$all_types   = get_post_types( array( 'public' => true ), 'objects' );

		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'text_styler';

		settings_errors( 'dr_khasteh_group' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Theme Settings', 'dr-khasteh' ); ?></h1>

			<h2 class="nav-tab-wrapper">
				<a href="?page=<?php echo self::MENU_SLUG; ?>&tab=text_styler" class="nav-tab <?php echo $active_tab === 'text_styler' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Text Styler', 'dr-khasteh' ); ?>
				</a>
				<a href="?page=<?php echo self::MENU_SLUG; ?>&tab=localization" class="nav-tab <?php echo $active_tab === 'localization' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Asset Localization', 'dr-khasteh' ); ?>
				</a>
			</h2>

			<?php if ( 'localization' === $active_tab ) : ?>
			<div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; margin-bottom: 20px;">
				<h2><?php esc_html_e( 'Localization Status', 'dr-khasteh' ); ?></h2>
				<?php
				$status = self::get_localization_status();
				?>
				<ul style="margin: 0; padding: 0; list-style: none;">
					<li style="margin-bottom: 10px;">
						<strong><?php _e( 'Local Fonts CSS:', 'dr-khasteh' ); ?></strong>
						<?php if ( $status['fonts'] ) : ?>
							<span style="color: green; font-weight: bold;">[<?php _e( 'Available', 'dr-khasteh' ); ?>]</span>
						<?php else : ?>
							<span style="color: red; font-weight: bold;">[<?php _e( 'Not Found', 'dr-khasteh' ); ?>]</span>
						<?php endif; ?>
					</li>
					<li>
						<strong><?php _e( 'FontAwesome Local CSS:', 'dr-khasteh' ); ?></strong>
						<?php if ( $status['fontawesome'] ) : ?>
							<span style="color: green; font-weight: bold;">[<?php _e( 'Available', 'dr-khasteh' ); ?>]</span>
						<?php else : ?>
							<span style="color: red; font-weight: bold;">[<?php _e( 'Not Found', 'dr-khasteh' ); ?>]</span>
						<?php endif; ?>
					</li>
				</ul>
			</div>

			<div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; margin-bottom: 20px;">
				<h2><?php esc_html_e( 'Asset Localization', 'dr-khasteh' ); ?></h2>
				<p><?php _e( 'To use fonts locally, first download the ZIP file using the tool below, then upload it here.', 'dr-khasteh' ); ?></p>
				<a href="<?php echo get_template_directory_uri() . '/assets/font-tool.html'; ?>" target="_blank" class="button"><?php _e( 'Open Font Downloader Tool', 'dr-khasteh' ); ?></a>

				<hr>

				<form method="post" action="<?php echo admin_url( 'themes.php?page=' . self::MENU_SLUG . '&action=upload_fonts' ); ?>" enctype="multipart/form-data">
					<?php wp_nonce_field( 'dr_khasteh_upload_fonts', 'dr_khasteh_fonts_nonce' ); ?>
					<table class="form-table">
						<tr>
							<th scope="row"><?php _e( 'Upload Local Assets (ZIP)', 'dr-khasteh' ); ?></th>
							<td>
								<input type="file" name="dr_khasteh_fonts_zip" accept=".zip" />
								<p class="description"><?php _e( 'Upload the "dr-khasteh-local-assets.zip" file generated by the tool.', 'dr-khasteh' ); ?></p>
								<input type="submit" name="upload_fonts_btn" class="button button-secondary" value="<?php _e( 'Upload & Extract', 'dr-khasteh' ); ?>" />
							</td>
						</tr>
					</table>
				</form>
			</div>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'dr_khasteh_group' );
				?>
				<!-- FONT SOURCE -->
				<h2 style="margin-top:2em;"><?php esc_html_e( 'Asset Source', 'dr-khasteh' ); ?></h2>
				<fieldset>
					<label style="display:block; margin:.3em 0;">
						<input type="radio" name="dr_khasteh_font_source" value="cdn" <?php checked( $font_source, 'cdn' ); ?> />
						<?php _e( 'CDN (Remote Assets)', 'dr-khasteh' ); ?>
					</label>
					<label style="display:block; margin:.3em 0;">
						<input type="radio" name="dr_khasteh_font_source" value="local" <?php checked( $font_source, 'local' ); ?> />
						<?php _e( 'Local (Stored in uploads folder)', 'dr-khasteh' ); ?>
					</label>
				</fieldset>
				<?php submit_button( esc_html__( 'Save Asset Source', 'dr-khasteh' ) ); ?>
			</form>
			<?php endif; ?>

			<?php if ( 'text_styler' === $active_tab ) : ?>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'dr_khasteh_group' );
				?>

				<!-- HIGHLIGHTS -->
				<h2><?php esc_html_e( 'Highlight Colors', 'dr-khasteh' ); ?></h2>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'dr-khasteh' ); ?></th>
							<th><?php esc_html_e( 'Light Mode Color', 'dr-khasteh' ); ?></th>
							<th><?php esc_html_e( 'Dark Mode Color', 'dr-khasteh' ); ?></th>
							<th><?php esc_html_e( 'Preview', 'dr-khasteh' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $highlights as $i => $h ) : ?>
						<tr>
							<td>
								<input type="hidden" name="dr_khasteh_highlights[<?php echo $i; ?>][key]" value="<?php echo esc_attr( $h['key'] ); ?>" />
								<input type="text" name="dr_khasteh_highlights[<?php echo $i; ?>][label]" value="<?php echo esc_attr( $h['label'] ); ?>" class="regular-text" />
							</td>
							<td>
								<input type="text" name="dr_khasteh_highlights[<?php echo $i; ?>][color]" value="<?php echo esc_attr( $h['color'] ); ?>" class="wpts-color-picker" />
							</td>
							<td>
								<input type="text" name="dr_khasteh_highlights[<?php echo $i; ?>][dark_color]" value="<?php echo esc_attr( $h['dark_color'] ); ?>" class="wpts-color-picker" />
							</td>
							<td>
								<span class="wpts-preview-swatch" style="background:<?php echo esc_attr( $h['color'] ); ?>; padding:2px 10px; border-radius:3px; color: #000;">
									Light
								</span>
								<span class="wpts-preview-swatch-dark" style="background:<?php echo esc_attr( $h['dark_color'] ); ?>; padding:2px 10px; border-radius:3px; color: #fff; margin-left: 5px;">
									Dark
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<!-- BOXES -->
				<h2 style="margin-top:2em;"><?php esc_html_e( 'Box Presets', 'dr-khasteh' ); ?></h2>
				<?php foreach ( $boxes as $i => $b ) : ?>
				<details class="wpts-box-section" style="border: 1px solid #ccc; padding: 10px; margin-bottom: 10px; background: #fff;">
					<summary style="cursor:pointer; font-weight:600;">
						<?php echo esc_html( $b['label'] ); ?>
					</summary>
					<div style="display: flex; gap: 20px; margin-top: 10px;">
						<div style="flex: 1;">
							<input type="hidden" name="dr_khasteh_boxes[<?php echo $i; ?>][key]" value="<?php echo esc_attr( $b['key'] ); ?>" />
							<p><label><?php _e('Label:', 'dr-khasteh'); ?></label><br><input type="text" name="dr_khasteh_boxes[<?php echo $i; ?>][label]" value="<?php echo esc_attr( $b['label'] ); ?>" /></p>

							<h4><?php _e('Light Mode', 'dr-khasteh'); ?></h4>
							<p><label><?php _e('Background:', 'dr-khasteh'); ?></label><br><input type="text" name="dr_khasteh_boxes[<?php echo $i; ?>][bg_color]" value="<?php echo esc_attr( $b['bg_color'] ); ?>" class="wpts-color-picker" /></p>
							<p><label><?php _e('Border:', 'dr-khasteh'); ?></label><br><input type="text" name="dr_khasteh_boxes[<?php echo $i; ?>][border_color]" value="<?php echo esc_attr( $b['border_color'] ); ?>" class="wpts-color-picker" /></p>

							<h4><?php _e('Dark Mode', 'dr-khasteh'); ?></h4>
							<p><label><?php _e('Background:', 'dr-khasteh'); ?></label><br><input type="text" name="dr_khasteh_boxes[<?php echo $i; ?>][dark_bg_color]" value="<?php echo esc_attr( $b['dark_bg_color'] ); ?>" class="wpts-color-picker" /></p>
							<p><label><?php _e('Border:', 'dr-khasteh'); ?></label><br><input type="text" name="dr_khasteh_boxes[<?php echo $i; ?>][dark_border_color]" value="<?php echo esc_attr( $b['dark_border_color'] ); ?>" class="wpts-color-picker" /></p>
						</div>
						<div style="flex: 1;">
							<h4><?php _e('Dimensions', 'dr-khasteh'); ?></h4>
							<p><label><?php _e('Border Width:', 'dr-khasteh'); ?></label><br><input type="number" name="dr_khasteh_boxes[<?php echo $i; ?>][border_width]" value="<?php echo esc_attr( $b['border_width'] ); ?>" /></p>
							<p><label><?php _e('Border Radius:', 'dr-khasteh'); ?></label><br><input type="number" name="dr_khasteh_boxes[<?php echo $i; ?>][border_radius]" value="<?php echo esc_attr( $b['border_radius'] ); ?>" /></p>
							<p><label><?php _e('Padding:', 'dr-khasteh'); ?></label><br><input type="number" name="dr_khasteh_boxes[<?php echo $i; ?>][padding]" value="<?php echo esc_attr( $b['padding'] ); ?>" /></p>
							<p><label><?php _e('Margin:', 'dr-khasteh'); ?></label><br><input type="number" name="dr_khasteh_boxes[<?php echo $i; ?>][margin]" value="<?php echo esc_attr( $b['margin'] ); ?>" /></p>
						</div>
					</div>
				</details>
				<?php endforeach; ?>

				<!-- POST TYPES -->
				<h2 style="margin-top:2em;"><?php esc_html_e( 'Enable for Post Types', 'dr-khasteh' ); ?></h2>
				<fieldset>
					<?php foreach ( $all_types as $type ) : ?>
					<label style="display:block; margin:.3em 0;">
						<input type="checkbox" name="dr_khasteh_post_types[]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $post_types, true ) ); ?> />
						<?php echo esc_html( $type->label ); ?>
					</label>
					<?php endforeach; ?>
				</fieldset>

				<?php submit_button( esc_html__( 'Save Settings', 'dr-khasteh' ) ); ?>
			</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
