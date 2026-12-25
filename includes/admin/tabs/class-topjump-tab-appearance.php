<?php
/**
 * Appearance tab: presets, size, colours, border and shadows.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

use TopJump\Admin\Fields;
use TopJump\Core\Defaults;
use TopJump\Core\Icons;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Fields returns escaped markup.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_Appearance extends Abstract_Tab {

	public function slug() {
		return 'appearance';
	}

	public function title() {
		return __( 'Appearance', 'topjump' );
	}

	/**
	 * Preset tiles with a tiny sample drawn from the preset's own values.
	 */
	private function presets() {
		$labels = array(
			'classic'  => __( 'Classic', 'topjump' ),
			'minimal'  => __( 'Minimal', 'topjump' ),
			'pill'     => __( 'Pill', 'topjump' ),
			'contrast' => __( 'Contrast', 'topjump' ),
			'gradient' => __( 'Gradient', 'topjump' ),
		);

		$html = '<div class="tja-presets" role="group" aria-label="' . esc_attr__( 'Presets', 'topjump' ) . '">';

		foreach ( Defaults::presets() as $key => $p ) {
			$bg     = ! empty( $p['gradient'] ) ? 'linear-gradient(135deg,' . $p['bg_color'] . ',' . $p['bg_color2'] . ')' : $p['bg_color'];
			$border = $p['border_width'] > 0 ? 'border:' . (int) $p['border_width'] . 'px solid ' . $p['border_color'] . ';' : '';
			$style  = 'background:' . $bg . ';color:' . $p['icon_color'] . ';border-radius:' . (int) $p['radius'] . '%;' . $border;

			$html .= '<button type="button" class="tja-preset" data-preset="' . esc_attr( $key ) . '" aria-pressed="false">'
				. '<b style="' . esc_attr( $style ) . '">' . Icons::svg( 'chevron' ) . '</b>' . esc_html( $labels[ $key ] ) . '</button>';
		}

		return $html . '</div>';
	}

	public function render() {
		echo Fields::device_bar();

		echo Fields::card_open( __( 'Presets', 'topjump' ) );
		echo $this->presets();
		echo Fields::card_close();

		echo Fields::card_open( __( 'Size and shape', 'topjump' ), true );
		echo Fields::row( __( 'Control size', 'topjump' ), '', Fields::range( 'size', 'px' ), array( 'size' ), '', 'tja-size' );
		echo Fields::row( __( 'Corner rounding', 'topjump' ), __( '0 % = square, 50 % = circle', 'topjump' ), Fields::range( 'radius', '%' ), array( 'radius' ), '', 'tja-radius' );
		echo Fields::row( __( 'Control opacity', 'topjump' ), __( '100 % = fully visible', 'topjump' ), Fields::range( 'opacity', '%' ), array( 'opacity' ), '', 'tja-opacity' );
		echo Fields::card_close();

		echo Fields::card_open( __( 'Colors', 'topjump' ), true );
		echo Fields::row( __( 'Control background color', 'topjump' ), '', Fields::color( 'bg_color' ), array( 'bg_color' ), '', 'tja-bg-color' );
		echo Fields::row( __( 'Gradient', 'topjump' ), __( 'instead of a single background color', 'topjump' ), Fields::toggle( 'gradient' ), array( 'gradient' ) );
		echo Fields::row( __( 'Second gradient color', 'topjump' ), '', Fields::color( 'bg_color2' ), array( 'bg_color2' ), 'data-show-if="gradient"', 'tja-bg-color2' );
		echo Fields::row( __( 'Gradient angle', 'topjump' ), '', Fields::range( 'gradient_angle', '°' ), array( 'gradient_angle' ), 'data-show-if="gradient"', 'tja-gradient-angle' );
		echo Fields::row( __( 'Arrow color', 'topjump' ), '', Fields::color( 'icon_color' ), array( 'icon_color' ), '', 'tja-icon-color' );
		echo Fields::card_close();

		echo Fields::card_open( __( 'Border and shadows', 'topjump' ), true );
		$border = '<span class="tja-rng">' . Fields::number( 'border_width', 'px' ) . Fields::select(
			'border_style',
			array(
				'solid'  => __( 'Solid', 'topjump' ),
				'dashed' => __( 'Dashed', 'topjump' ),
				'dotted' => __( 'Dotted', 'topjump' ),
				'double' => __( 'Double', 'topjump' ),
			)
		) . Fields::color( 'border_color' ) . '</span>';
		echo Fields::row( __( 'Border', 'topjump' ), __( 'width, style and color', 'topjump' ), $border, array( 'border_width', 'border_style', 'border_color' ) );
		echo Fields::row( __( 'Outer shadow', 'topjump' ), __( 'color and blur', 'topjump' ), '<span class="tja-rng">' . Fields::color( 'shadow_color' ) . Fields::range( 'shadow_blur', 'px' ) . '</span>', array( 'shadow_color', 'shadow_blur' ) );
		echo Fields::row( __( 'Shadow thickness', 'topjump' ), __( 'how far the shadow extends', 'topjump' ), Fields::range( 'shadow_spread', 'px' ), array( 'shadow_spread' ), '', 'tja-shadow-spread' );
		echo Fields::row( __( 'Shadow position', 'topjump' ), __( 'horizontal and vertical offset', 'topjump' ), '<span class="tja-rng">X ' . Fields::number( 'shadow_x', 'px' ) . ' Y ' . Fields::number( 'shadow_y', 'px' ) . '</span>', array( 'shadow_x', 'shadow_y' ) );
		echo Fields::row( __( 'Inner shadow', 'topjump' ), __( 'color and blur', 'topjump' ), '<span class="tja-rng">' . Fields::color( 'inner_color' ) . Fields::range( 'inner_blur', 'px' ) . '</span>', array( 'inner_color', 'inner_blur' ) );
		echo Fields::row( __( 'Inner shadow position', 'topjump' ), __( 'horizontal and vertical offset', 'topjump' ), '<span class="tja-rng">X ' . Fields::number( 'inner_x', 'px' ) . ' Y ' . Fields::number( 'inner_y', 'px' ) . '</span>', array( 'inner_x', 'inner_y' ) );
		echo Fields::card_close();
	}
}
