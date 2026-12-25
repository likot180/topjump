<?php
/**
 * Front-end assets: static CSS, generated per-device CSS (inline) and the small script.
 *
 * @package TopJump
 */

namespace TopJump\Frontend;

use TopJump\Core\Sanitizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Frontend_Assets {

	/**
	 * @param array $view Data prepared by Frontend::view().
	 */
	public static function enqueue( array $view ) {
		wp_enqueue_style(
			'topjump-frontend',
			TOPJUMP_URL . 'assets/css/frontend.css',
			array(),
			filemtime( TOPJUMP_DIR . 'assets/css/frontend.css' )
		);

		$css = $view['css'];

		if ( ! empty( $view['settings']['custom_css'] ) ) {
			// Sanitized on save and once more on output; the generated CSS never contains user text.
			$css .= Sanitizer::css( $view['settings']['custom_css'] );
		}

		wp_add_inline_style( 'topjump-frontend', $css );

		$strategy = $view['settings']['script_strategy'];
		$args     = array( 'in_footer' => true );

		if ( in_array( $strategy, array( 'defer', 'async' ), true ) ) {
			$args['strategy'] = $strategy;
		}

		// Before WordPress 6.3 the fifth argument is a plain "in footer" flag.
		if ( version_compare( get_bloginfo( 'version' ), '6.3', '<' ) ) {
			$args = true;
		}

		wp_register_script(
			'topjump-frontend',
			TOPJUMP_URL . 'assets/js/frontend.js',
			array(),
			filemtime( TOPJUMP_DIR . 'assets/js/frontend.js' ),
			$args
		);
		wp_enqueue_script( 'topjump-frontend' );

		if ( null !== $view['tip'] && 'expand' === $view['label_mode'] ) {
			wp_enqueue_style(
				'topjump-expand',
				TOPJUMP_URL . 'assets/css/expand.css',
				array( 'topjump-frontend' ),
				filemtime( TOPJUMP_DIR . 'assets/css/expand.css' )
			);
		} elseif ( null !== $view['tip'] ) {
			wp_enqueue_style(
				'topjump-tooltip',
				TOPJUMP_URL . 'assets/css/tooltip.css',
				array( 'topjump-frontend' ),
				filemtime( TOPJUMP_DIR . 'assets/css/tooltip.css' )
			);

			// Escape hides the tooltip (WCAG 1.4.13); it comes back on the next hover or focus.
			wp_add_inline_script(
				'topjump-frontend',
				'(function(){var b=document.getElementById("topjump");if(!b){return;}var s=function(){b.classList.remove("tj-tip-off");};b.addEventListener("mouseenter",s);b.addEventListener("focus",s);document.addEventListener("keydown",function(e){if("Escape"===e.key){b.classList.add("tj-tip-off");}});}());'
			);
		}
	}
}
