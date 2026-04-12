<?php
/**
 * Generates dynamic CSS from theme settings with Dark Mode support.
 *
 * @package Dr_Khasteh
 */

defined( 'ABSPATH' ) || exit;

class Dr_Khasteh_Text_Styler_CSS_Generator {

	const OPTION_KEY = 'dr_khasteh_text_styler_css';

	public static function init() {
		add_action( 'update_option_dr_khasteh_highlights', array( __CLASS__, 'regenerate' ) );
		add_action( 'update_option_dr_khasteh_boxes', array( __CLASS__, 'regenerate' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_css' ) );
	}

	/**
	 * Build CSS string from current settings.
	 *
	 * @return string
	 */
	public static function build_css() {
		$highlights = get_option( 'dr_khasteh_highlights', Dr_Khasteh_Text_Styler_Defaults::highlights() );
		$boxes      = get_option( 'dr_khasteh_boxes', Dr_Khasteh_Text_Styler_Defaults::boxes() );

		$css = "/* Dr. Khasteh Text Styler – Dynamic CSS */\n";

		// Highlights
		foreach ( $highlights as $h ) {
			$key   = sanitize_html_class( $h['key'] );
			$color = sanitize_hex_color( $h['color'] );
			$dark  = sanitize_hex_color( $h['dark_color'] ?? $color );

			if ( ! $key ) continue;

			if ( $color ) {
				$css .= ".plugin-highlight-{$key} { background-color: {$color}; }\n";
			}
			if ( $dark ) {
				$css .= "body.dark-mode .plugin-highlight-{$key} { background-color: {$dark}; }\n";
			}
		}

		// Boxes
		foreach ( $boxes as $b ) {
			$key    = sanitize_html_class( $b['key'] );
			$bg     = sanitize_hex_color( $b['bg_color'] );
			$border = sanitize_hex_color( $b['border_color'] );
			$dark_bg     = sanitize_hex_color( $b['dark_bg_color'] ?? $bg );
			$dark_border = sanitize_hex_color( $b['dark_border_color'] ?? $border );

			$bw     = absint( $b['border_width'] );
			$br     = absint( $b['border_radius'] );
			$pad    = absint( $b['padding'] );
			$mar    = absint( $b['margin'] );

			if ( ! $key ) continue;

			$css .= ".plugin-box-{$key} {\n";
			if ( $bg ) $css .= "  background-color: {$bg};\n";
			if ( $border && $bw ) $css .= "  border: {$bw}px solid {$border};\n";
			if ( $br )  $css .= "  border-radius: {$br}px;\n";
			if ( $pad ) $css .= "  padding: {$pad}px;\n";
			if ( $mar ) $css .= "  margin: {$mar}px 0;\n";
			$css .= "}\n";

			// Dark mode for boxes
			if ( $dark_bg || $dark_border ) {
				$css .= "body.dark-mode .plugin-box-{$key} {\n";
				if ( $dark_bg ) $css .= "  background-color: {$dark_bg};\n";
				if ( $dark_border && $bw ) $css .= "  border-color: {$dark_border};\n";
				$css .= "}\n";
			}
		}

		return $css;
	}

	/**
	 * Regenerate and cache CSS.
	 */
	public static function regenerate() {
		update_option( self::OPTION_KEY, self::build_css() );
	}

	/**
	 * Get cached CSS.
	 */
	public static function get_css() {
		$css = get_option( self::OPTION_KEY, '' );
		if ( empty( $css ) ) {
			$css = self::build_css();
			update_option( self::OPTION_KEY, $css );
		}
		return $css;
	}

	/**
	 * Enqueue generated CSS.
	 */
	public static function enqueue_css() {
		wp_add_inline_style( 'dr-khasteh-text-styler', self::get_css() );
	}
}
