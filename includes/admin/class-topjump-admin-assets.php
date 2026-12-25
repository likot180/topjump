<?php
/**
 * Assets and data of the settings screen.
 *
 * @package TopJump
 */

namespace TopJump\Admin;

use TopJump\Core\Defaults;
use TopJump\Core\Icons;
use TopJump\Core\I18n;
use TopJump\Core\Sanitizer;
use TopJump\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Assets {

	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		}
	}

	/**
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue( $hook ) {
		if ( Admin_Page::HOOK !== $hook ) {
			return;
		}

		$css = TOPJUMP_DIR . 'assets/css/';
		$js  = TOPJUMP_DIR . 'assets/js/';

		// The real front-end stylesheet is reused so the preview looks exactly like the control.
		wp_enqueue_style( 'topjump-frontend', TOPJUMP_URL . 'assets/css/frontend.css', array(), filemtime( $css . 'frontend.css' ) );
		wp_enqueue_style( 'topjump-tooltip', TOPJUMP_URL . 'assets/css/tooltip.css', array( 'topjump-frontend' ), filemtime( $css . 'tooltip.css' ) );
		wp_enqueue_style( 'topjump-expand', TOPJUMP_URL . 'assets/css/expand.css', array( 'topjump-frontend' ), filemtime( $css . 'expand.css' ) );
		wp_enqueue_style( 'topjump-admin', TOPJUMP_URL . 'assets/css/admin.css', array( 'topjump-tooltip' ), filemtime( $css . 'admin.css' ) );
		wp_enqueue_style( 'topjump-admin-dark', TOPJUMP_URL . 'assets/css/admin-dark.css', array( 'topjump-admin' ), filemtime( $css . 'admin-dark.css' ) );

		wp_enqueue_media();

		wp_enqueue_script( 'topjump-preview', TOPJUMP_URL . 'assets/js/preview.js', array(), filemtime( $js . 'preview.js' ), true );
		wp_enqueue_script( 'topjump-admin', TOPJUMP_URL . 'assets/js/admin.js', array( 'topjump-preview' ), filemtime( $js . 'admin.js' ), true );

		$state = Settings::get_stored();

		wp_localize_script(
			'topjump-admin',
			'topjumpAdmin',
			array(
				'restUrl'     => esc_url_raw( rest_url( Rest::NAMESPACE_V1 . '/settings' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'state'       => self::for_js( $state ),
				'defaults'    => self::for_js( Defaults::all() ),
				'presets'     => Defaults::presets(),
				'icons'       => Icons::all_svg(),
				'attachments' => self::attachment_urls( $state ),
				'marginMax'   => Sanitizer::MARGIN_MAX,
				'i18n'        => self::i18n(),
			)
		);
	}

	/**
	 * Empty sparse maps must become JSON objects ({}), not arrays ([]).
	 */
	private static function for_js( array $settings ) {
		// Anything but a string (broken data) reaches the panel as an empty tooltip text.
		if ( isset( $settings['tooltip_text'] ) && ! is_string( $settings['tooltip_text'] ) ) {
			$settings['tooltip_text'] = '';
		}

		foreach ( array( 'tablet', 'mobile' ) as $device ) {
			if ( empty( $settings['devices'][ $device ]['fields'] ) ) {
				$settings['devices'][ $device ]['fields'] = new \stdClass();
			}
		}

		return $settings;
	}

	/**
	 * Image URLs of the custom icons in use (attachment ID => URL).
	 */
	private static function attachment_urls( array $state ) {
		$urls = array();

		foreach ( Defaults::DEVICES as $device ) {
			$id = isset( $state['devices'][ $device ]['fields']['icon_attachment'] ) ? (int) $state['devices'][ $device ]['fields']['icon_attachment'] : 0;

			if ( $id > 0 ) {
				$url = wp_get_attachment_image_url( $id, 'medium' );

				if ( $url ) {
					$urls[ $id ] = esc_url_raw( $url );
				}
			}
		}

		return (object) $urls;
	}

	/**
	 * Strings used by the scripts.
	 */
	private static function i18n() {
		return array(
			'saving'          => __( 'Saving…', 'topjump' ),
			'saved'           => __( 'Saved', 'topjump' ),
			'retry'           => __( 'Error – retry', 'topjump' ),
			'unsaved'         => __( 'You have unsaved changes.', 'topjump' ),
			'pc'              => __( 'PC', 'topjump' ),
			'tablet'          => __( 'Tablet', 'topjump' ),
			'mobile'          => __( 'Phone', 'topjump' ),
			/* translators: %s: device name (Tablet or Phone) */
			'useDesktop'      => __( '%s: use PC settings', 'topjump' ),
			'inheritedNote'   => __( 'These are the PC settings. Turn the switch off to set this device separately.', 'topjump' ),
			'overrideNote'    => __( 'Fields marked "overridden" differ from the PC settings.', 'topjump' ),
			'resetSectionT'   => __( 'Restore this section to defaults?', 'topjump' ),
			'tipDefault'      => __( 'To top', 'topjump' ),
			/* translators: %s: the largest icon enlargement that fits in the control, in percent, with the % sign */
			'iconClipped'     => __( 'Limited to %s so the icon stays inside the control.', 'topjump' ),
			'resetSectionTI'  => __( 'Use the PC settings in this section?', 'topjump' ),
			/* translators: 1: section name, 2: device name (Tablet or Phone) */
			'resetSectionDI'  => __( 'Overrides of the section "%1$s" will be removed for the device: %2$s, and the PC settings will be used. Other sections will not change.', 'topjump' ),
			/* translators: %s: section name */
			'resetSectionDG'  => __( 'The default values of the section "%s" will be restored. Other sections will not change.', 'topjump' ),
			/* translators: 1: section name, 2: device name (Tablet or Phone) */
			'resetSectionD'   => __( 'The default values of the section "%1$s" will be restored for the device: %2$s. Other sections will not change.', 'topjump' ),
			'resetAllT'       => __( 'Restore all settings to defaults?', 'topjump' ),
			'resetAllD'       => __( 'The default values of all settings on all tabs (PC, tablet and phone) will be restored.', 'topjump' ),
			'cannotUndo'      => __( 'This cannot be undone.', 'topjump' ),
			'cancel'          => __( 'Cancel', 'topjump' ),
			'confirmReset'    => __( 'Restore defaults', 'topjump' ),
			'mediaTitle'      => __( 'Choose an icon image', 'topjump' ),
			'mediaButton'     => __( 'Use this image', 'topjump' ),
			'noImage'         => __( 'No image selected', 'topjump' ),
			'previewOff'      => __( 'The control is turned off on this device.', 'topjump' ),
			'always'          => __( 'always visible', 'topjump' ),
			/* translators: %s: threshold, e.g. "300 px" */
			'threshold'       => __( 'threshold: %s', 'topjump' ),
			'pause'           => __( 'Pause', 'topjump' ),
			'play'            => __( 'Play', 'topjump' ),
			'noEffect'        => __( 'no effect at this position', 'topjump' ),
			'backToTop'       => __( 'Back to top', 'topjump' ),
			'expandPreview'   => __( 'tap to expand', 'topjump' ),
			'collapsePreview' => __( 'tap to collapse', 'topjump' ),
			'language'        => I18n::selected_language(),
		);
	}
}
