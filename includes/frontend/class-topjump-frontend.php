<?php
/**
 * Front-end output: decides whether to print the control and prints it in the footer.
 *
 * @package TopJump
 */

namespace TopJump\Frontend;

use TopJump\Core\Css_Builder;
use TopJump\Core\Defaults;
use TopJump\Core\Icons;
use TopJump\Core\Settings;
use TopJump\Core\Visibility;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Frontend {

	/** @var array|null Data prepared for the template. */
	private static $view = null;

	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'setup_admin' ) );
			return;
		}

		add_action( 'wp', array( __CLASS__, 'setup' ) );
	}

	/**
	 * Front end: runs once the main query is known, so the exclusion rules can be evaluated.
	 */
	public static function setup() {
		$settings = Settings::get();

		if ( ! Visibility::should_display( $settings ) || ! self::any_device_visible( $settings ) ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 10 );
	}

	/**
	 * Optional output in wp-admin (off by default). Of the exclusion rules only the user-related ones (roles, logged-in users) apply here.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function setup_admin( $hook ) {
		$settings = Settings::get();

		if ( empty( $settings['enabled'] ) || empty( $settings['show_in_admin'] ) || ! self::any_device_visible( $settings ) || wp_doing_ajax() ) {
			return;
		}

		if ( Visibility::user_excluded( $settings['exclusions'] ) ) {
			return;
		}

		if ( 'toplevel_page_topjump' === $hook ) {
			return; // The settings screen has its own live preview.
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
			return;
		}

		self::enqueue();
		add_action( 'admin_footer', array( __CLASS__, 'render' ), 10 );
	}

	public static function enqueue() {
		Frontend_Assets::enqueue( self::view() );
	}

	/**
	 * Print the button (template).
	 */
	public static function render() {
		$view = self::view();

		include TOPJUMP_DIR . 'templates/button.php';
	}

	/**
	 * Data shared by the assets and the template (computed once per request).
	 */
	private static function view() {
		if ( null === self::$view ) {
			$settings = Settings::get();
			$fields   = array();

			foreach ( Defaults::DEVICES as $device ) {
				$fields[ $device ] = $settings['devices'][ $device ]['fields'];
			}

			list( $icons_html, $icon_map ) = Icons::render( $fields );

			self::$view = array(
				'settings'   => $settings,
				'icons_html' => $icons_html,
				'css'        => Css_Builder::build( $settings, $icon_map ),
				'config'     => Css_Builder::js_config( $settings ),
				// Label mode on hover: none, tooltip or expand. Without a mode nothing extra is printed.
				'label_mode' => $settings['hover_label'],
				// Text of the label (shared by both modes), or null when there is none.
				'tip'        => in_array( $settings['hover_label'], array( 'tooltip', 'expand' ), true ) ? ( is_string( $settings['tooltip_text'] ) && '' !== $settings['tooltip_text'] ? $settings['tooltip_text'] : __( 'To top', 'topjump' ) ) : null,
			);
		}

		return self::$view;
	}

	private static function any_device_visible( array $settings ) {
		foreach ( Defaults::DEVICES as $device ) {
			if ( ! empty( $settings['devices'][ $device ]['visible'] ) ) {
				return true;
			}
		}

		return false;
	}
}
