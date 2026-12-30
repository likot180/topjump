<?php
/**
 * Behavior tab: animation, auto-hide, scrolling and hover.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

use TopJump\Admin\Fields;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Fields returns escaped markup.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_Behavior extends Abstract_Tab {

	public function slug() {
		return 'behavior';
	}

	public function title() {
		return __( 'Behavior', 'topjump' );
	}

	public function render() {
		echo Fields::device_bar();

		echo Fields::card_open( __( 'Animations and hiding', 'topjump' ), true );
		echo Fields::row(
			__( 'Appearing animation', 'topjump' ),
			'',
			Fields::select(
				'anim',
				array(
					'none'  => __( 'None', 'topjump' ),
					'fade'  => __( 'Fade', 'topjump' ),
					'slide' => __( 'Fade + slide', 'topjump' ),
					'zoom'  => __( 'Zoom', 'topjump' ),
				)
			),
			array( 'anim' ),
			'',
			'tja-anim'
		);
		echo Fields::row( __( 'Animation time', 'topjump' ), '', Fields::range( 'anim_duration', 'ms', 0, 2000, 50 ), array( 'anim_duration' ), 'data-show-if="anim!=none"', 'tja-anim-duration' );
		echo Fields::row( __( 'Auto-hide', 'topjump' ), __( 'scrolling shows the control again; it never hides under the pointer or focus', 'topjump' ), '<span class="tja-rng">' . Fields::toggle( 'autohide' ) . ' ' . esc_html__( 'after', 'topjump' ) . ' ' . Fields::number( 'autohide_delay', 's' ) . '</span>', array( 'autohide', 'autohide_delay' ) );
		echo Fields::row(
			__( 'Scroll speed', 'topjump' ),
			'',
			Fields::select(
				'scroll_speed',
				array(
					'smooth'  => __( 'Smooth', 'topjump' ),
					'fast'    => __( 'Fast', 'topjump' ),
					'short'   => __( 'Short', 'topjump' ),
					'instant' => __( 'Instant', 'topjump' ),
				)
			),
			array( 'scroll_speed' ),
			'',
			'tja-scroll-speed'
		);
		echo Fields::row(
			__( 'Click target', 'topjump' ),
			'',
			Fields::select(
				'scroll_target',
				array(
					'top'        => __( 'Top of the page', 'topjump' ),
					'content'    => __( 'Start of content (below the header)', 'topjump' ),
					'prev_block' => __( 'Previous block / paragraph', 'topjump' ),
				)
			),
			array( 'scroll_target' ),
			'',
			'tja-scroll-target'
		);
		echo Fields::row( __( 'Offset', 'topjump' ), __( 'space for a sticky header', 'topjump' ), Fields::range( 'target_offset', 'px' ), array( 'target_offset' ), 'data-show-if="scroll_target!=top"', 'tja-target-offset' );
		echo Fields::card_close();

		echo Fields::card_open( __( 'On hover', 'topjump' ), true );
		echo '<p class="tja-note">' . esc_html__( 'How the control looks when the pointer is over it (on a phone: after a tap).', 'topjump' ) . '</p>';
		echo Fields::row( __( 'Background color on hover', 'topjump' ), '', Fields::color( 'hover_bg' ), array( 'hover_bg' ), '', 'tja-hover-bg' );
		echo Fields::row( __( 'Control enlargement on hover', 'topjump' ), __( '100 % = no size change', 'topjump' ), Fields::range( 'hover_scale', '%' ), array( 'hover_scale' ), 'data-disable-if="hover_label=expand" data-disable-note="' . esc_attr__( 'Not available while the control expands on hover.', 'topjump' ) . '"', 'tja-hover-scale' );
		echo Fields::row( __( 'Icon enlargement on hover', 'topjump' ), __( '100 % = no size change; the icon always stays inside the control', 'topjump' ), Fields::range( 'icon_hover_scale', '%' ), array( 'icon_hover_scale' ), 'data-clip-note="icon_hover_scale"', 'tja-icon-hover-scale' );
		echo Fields::row( __( 'Different icon color on hover', 'topjump' ), __( 'Changes only the icon, not the background or the label text. An image from the Media Library cannot be recolored.', 'topjump' ), Fields::toggle( 'hover_icon_color' ), array( 'hover_icon_color' ) );
		echo Fields::row( __( 'Icon color on hover', 'topjump' ), '', Fields::color( 'icon_color_hover' ), array( 'icon_color_hover' ), 'data-show-if="hover_icon_color"', 'tja-icon-color-hover' );
		echo Fields::row( __( 'Different opacity on hover', 'topjump' ), __( 'The control and the icon change their opacity smoothly while the pointer is over them.', 'topjump' ), Fields::toggle( 'hover_opacity' ), array( 'hover_opacity' ) );
		echo Fields::row( __( 'Control opacity on hover', 'topjump' ), '', Fields::range( 'opacity_hover', '%' ), array( 'opacity_hover' ), 'data-show-if="hover_opacity"', 'tja-opacity-hover' );
		echo Fields::row( __( 'Icon opacity on hover', 'topjump' ), '', Fields::range( 'icon_opacity_hover', '%' ), array( 'icon_opacity_hover' ), 'data-show-if="hover_opacity"', 'tja-icon-opacity-hover' );
		echo Fields::card_close();

		// Global (not per device): a text shown on hover of the control, off by default.
		echo Fields::card_open( __( 'Label on hover', 'topjump' ), true );
		echo Fields::row(
			__( 'Label on hover', 'topjump' ),
			__( 'A short text while the pointer is over the control or it has keyboard focus. It is not shown on touch screens.', 'topjump' ),
			Fields::select(
				'@hover_label',
				array(
					'none'    => __( 'None', 'topjump' ),
					'tooltip' => __( 'Tooltip', 'topjump' ),
					'expand'  => __( 'Control expands', 'topjump' ),
				)
			),
			array(),
			'',
			'tja-hover-label'
		);
		echo Fields::row( __( 'Label text', 'topjump' ), __( 'up to 60 characters; empty = default text', 'topjump' ), Fields::text( '@tooltip_text', __( 'To top', 'topjump' ), 'tja-wide', 60 ), array(), 'data-show-if="hover_label!=none"', 'tja-tooltip-text' );
		echo Fields::card_close();
	}
}
