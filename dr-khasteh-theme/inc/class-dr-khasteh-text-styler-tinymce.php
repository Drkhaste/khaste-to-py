<?php
/**
 * Registers TinyMCE plugin and buttons for the theme.
 *
 * @package Dr_Khasteh
 */

defined( 'ABSPATH' ) || exit;

class Dr_Khasteh_Text_Styler_TinyMCE {

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'setup' ) );
	}

	public static function setup() {
		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) {
			return;
		}

		$rich = get_user_option( 'rich_editing' );
		if ( $rich === '0' || $rich === false ) {
			return;
		}

		add_filter( 'mce_external_plugins', array( __CLASS__, 'register_plugin' ) );
		add_filter( 'mce_buttons', array( __CLASS__, 'register_buttons' ) );
		add_filter( 'tiny_mce_before_init', array( __CLASS__, 'extend_valid_elements' ) );
		add_filter( 'mce_css', array( __CLASS__, 'editor_css' ) );
		add_action( 'admin_print_footer_scripts', array( __CLASS__, 'print_js_config' ), 1 );
	}

	public static function register_plugin( $plugins ) {
		$screen = get_current_screen();
		if ( $screen && 'post' === $screen->base ) {
			$allowed = get_option( 'dr_khasteh_post_types', array( 'post', 'page' ) );
			if ( ! in_array( $screen->post_type, (array) $allowed, true ) ) {
				return $plugins;
			}
		}

		$plugins['dr_khasteh_text_styler'] = get_template_directory_uri() . '/assets/js/tinymce-plugin.js?ver=1.0.0';
		return $plugins;
	}

	public static function register_buttons( $buttons ) {
		$screen = get_current_screen();
		if ( $screen && 'post' === $screen->base ) {
			$allowed = get_option( 'dr_khasteh_post_types', array( 'post', 'page' ) );
			if ( ! in_array( $screen->post_type, (array) $allowed, true ) ) {
				return $buttons;
			}
		}

		$buttons[] = 'separator';
		$buttons[] = 'drkh_hl_yellow';
		$buttons[] = 'drkh_hl_green';
		$buttons[] = 'drkh_hl_blue';
		$buttons[] = 'drkh_hl_red';
		$buttons[] = 'separator';
		$buttons[] = 'drkh_box_info';
		$buttons[] = 'drkh_box_warning';
		$buttons[] = 'drkh_box_success';
		$buttons[] = 'drkh_box_custom';
		$buttons[] = 'separator';
		$buttons[] = 'drkh_remove';
		return $buttons;
	}

	public static function extend_valid_elements( $init ) {
		$add = 'span[*],div[*]';
		if ( ! empty( $init['extended_valid_elements'] ) ) {
			$init['extended_valid_elements'] .= ',' . $add;
		} else {
			$init['extended_valid_elements'] = $add;
		}
		return $init;
	}

	public static function editor_css( $mce_css ) {
		$url = add_query_arg(
			array(
				'action' => 'dr_khasteh_editor_css',
				'ver'    => '1.0.0',
			),
			admin_url( 'admin-ajax.php' )
		);
		$mce_css .= ( $mce_css ? ',' : '' ) . esc_url_raw( $url );
		return $mce_css;
	}

	public static function print_js_config() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'post' === $screen->base ) {
			$allowed = get_option( 'dr_khasteh_post_types', array( 'post', 'page' ) );
			if ( ! in_array( $screen->post_type, (array) $allowed, true ) ) {
				return;
			}
		} else {
			return;
		}

		$highlights = get_option( 'dr_khasteh_highlights', Dr_Khasteh_Text_Styler_Defaults::highlights() );
		$boxes = get_option( 'dr_khasteh_boxes', Dr_Khasteh_Text_Styler_Defaults::boxes() );

		echo '<script>window.drKhastehTextStylerConfig = ' . wp_json_encode( array(
			'highlights' => $highlights,
			'boxes'      => $boxes,
		) ) . ';</script>' . "\n";
	}
}

// AJAX: serve dynamic CSS into the TinyMCE iframe
add_action( 'wp_ajax_dr_khasteh_editor_css', 'dr_khasteh_serve_editor_css' );
function dr_khasteh_serve_editor_css() {
	header( 'Content-Type: text/css; charset=UTF-8' );
	echo Dr_Khasteh_Text_Styler_CSS_Generator::get_css();
	exit;
}
