<?php
/**
 * Handles script and style registration for Text Styler in the theme.
 *
 * @package Dr_Khasteh
 */

defined( 'ABSPATH' ) || exit;

class Dr_Khasteh_Text_Styler_Assets {

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'frontend_enqueue' ) );
	}

	public static function admin_enqueue( $hook ) {
		// Base CSS for editor and previews
		wp_register_style(
			'dr-khasteh-text-styler',
			get_template_directory_uri() . '/assets/css/text-styler.css',
			array(),
			'1.0.0'
		);

		$screen = get_current_screen();
		if ( $screen && 'post' === $screen->base ) {
			$allowed = get_option( 'dr_khasteh_post_types', array( 'post', 'page' ) );
			if ( in_array( $screen->post_type, (array) $allowed, true ) ) {
				wp_enqueue_style( 'dr-khasteh-text-styler' );
				// We also need to add the dynamic CSS for editor preview if needed
				wp_add_inline_style( 'dr-khasteh-text-styler', Dr_Khasteh_Text_Styler_CSS_Generator::get_css() );
			}
		}

		// Settings page (Appearance > Theme Settings)
		if ( 'appearance_page_dr-khasteh-settings' === $hook ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script(
				'dr-khasteh-text-styler-settings',
				get_template_directory_uri() . '/assets/js/settings.js',
				array( 'jquery', 'wp-color-picker' ),
				'1.0.0',
				true
			);
		}
	}

	public static function frontend_enqueue() {
		wp_enqueue_style(
			'dr-khasteh-text-styler',
			get_template_directory_uri() . '/assets/css/text-styler.css',
			array(),
			'1.0.0'
		);
		// Dynamic CSS is added via Dr_Khasteh_Text_Styler_CSS_Generator::enqueue_css()
	}
}
