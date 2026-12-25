<?php
/**
 * Advanced tab: custom CSS, script loading, content selector and the global reset.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

use TopJump\Admin\Fields;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Fields returns escaped markup.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_Advanced extends Abstract_Tab {

	public function slug() {
		return 'advanced';
	}

	public function title() {
		return __( 'Advanced', 'topjump' );
	}

	public function render() {
		echo Fields::card_open( __( 'Custom CSS', 'topjump' ) );
		echo '<div class="tja-row" data-top="1"><div class="tja-c tja-full">' . Fields::textarea( '@custom_css', 6, '.topjump { }', 'tja-wide tja-code', __( 'Custom CSS', 'topjump' ) )
			. '<p class="tja-note">' . esc_html__( 'Markup, @import, expression(), javascript: and url() with unsafe addresses are removed automatically. The button has the class .topjump.', 'topjump' ) . '</p></div></div>';
		echo Fields::card_close();

		echo Fields::card_open( __( 'Script and selectors', 'topjump' ) );
		echo Fields::row(
			__( 'Script loading', 'topjump' ),
			__( 'defer and async do not block rendering', 'topjump' ),
			Fields::select(
				'@script_strategy',
				array(
					'defer' => __( 'Deferred (defer)', 'topjump' ),
					'async' => __( 'Asynchronous (async)', 'topjump' ),
					'none'  => __( 'Standard (in the footer)', 'topjump' ),
				)
			),
			array(),
			'',
			'tja-script-strategy'
		);
		echo Fields::row( __( 'Content selector', 'topjump' ), __( 'CSS selectors for the "start of content" click target; the first match is used', 'topjump' ), Fields::text( '@content_selector', 'main, #content, .entry-content', 'tja-wide' ), array(), '', 'tja-content-selector' );
		echo Fields::card_close();

		echo Fields::card_open( __( 'Reset', 'topjump' ) );
		echo Fields::row( __( 'Restore all defaults', 'topjump' ), __( 'PC, tablet, phone and all other tabs', 'topjump' ), '<button type="button" class="button" id="tja-reset-all">' . esc_html__( 'Restore defaults', 'topjump' ) . '</button>' );
		echo Fields::card_close();
	}
}
