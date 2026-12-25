<?php
/**
 * Menu entry and rendering of the settings screen.
 *
 * @package TopJump
 */

namespace TopJump\Admin;

use TopJump\Admin\Tabs\Abstract_Tab;
use TopJump\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Page {

	const SLUG = 'topjump';
	const HOOK = 'toplevel_page_topjump';

	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_head', array( __CLASS__, 'early_theme' ) );
	}

	/**
	 * Tabs in display order (the last one is Support).
	 *
	 * @return Abstract_Tab[]
	 */
	public static function tabs() {
		return array(
			new Tabs\Tab_General(),
			new Tabs\Tab_Position(),
			new Tabs\Tab_Appearance(),
			new Tabs\Tab_Icon(),
			new Tabs\Tab_Behavior(),
			new Tabs\Tab_Devices(),
			new Tabs\Tab_Exclusions(),
			new Tabs\Tab_Advanced(),
			new Tabs\Tab_Support(),
		);
	}

	public static function register_menu() {
		add_menu_page(
			__( 'TopJump', 'topjump' ),
			__( 'TopJump', 'topjump' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' ),
			self::menu_icon(),
			81
		);
	}

	/**
	 * Menu icon as a base64 data URI with a fixed fill: WordPress recolours such icons to the admin colour scheme
	 * (an inline data URI would not inherit currentColor).
	 */
	private static function menu_icon() {
		$file = TOPJUMP_DIR . 'assets/images/topjump-menu-icon.svg';
		$svg  = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

		if ( '' === $svg ) {
			return 'dashicons-arrow-up-alt';
		}

		return 'data:image/svg+xml;base64,' . base64_encode( str_replace( 'currentColor', '#a7aaad', $svg ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- required format of a menu icon.
	}

	/**
	 * Tiny script in <head>: marks <html> as dark before the first paint (no light flash), also for the "system" theme.
	 */
	public static function early_theme() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || self::HOOK !== $screen->id ) {
			return;
		}

		$theme = Settings::get_stored()['admin_theme'];

		if ( 'light' === $theme ) {
			return;
		}

		$js = 'dark' === $theme
			? "document.documentElement.classList.add('topjump-dark');"
			: "if(window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches){document.documentElement.classList.add('topjump-dark');}";

		wp_print_inline_script_tag( $js );
	}

	/**
	 * @param string $classes Space separated body classes.
	 */
	public static function body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && self::HOOK === $screen->id ) {
			$classes .= ' topjump-page';

			if ( 'dark' === Settings::get_stored()['admin_theme'] ) {
				$classes .= ' topjump-is-dark';
			}
		}

		return $classes;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'topjump' ) );
		}

		$tabs  = self::tabs();
		$theme = Settings::get_stored()['admin_theme'];

		include TOPJUMP_DIR . 'templates/admin/page.php';
	}
}
