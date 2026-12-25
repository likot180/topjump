<?php
/**
 * Position tab: placement, margins and the moment the control appears.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

use TopJump\Admin\Fields;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Fields returns escaped markup.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_Position extends Abstract_Tab {

	public function slug() {
		return 'position';
	}

	public function title() {
		return __( 'Position', 'topjump' );
	}

	/**
	 * Margin control: slider, number and unit.
	 */
	private function margin_control( $axis ) {
		$units = array(
			'px'  => 'px',
			'%'   => '%',
			'em'  => 'em',
			'rem' => 'rem',
			'vw'  => 'vw',
			'vh'  => 'vh',
		);

		return '<span class="tja-rng">' . Fields::range( 'margin_' . $axis, '', null, 500, 1, false ) . Fields::number( 'margin_' . $axis, '', 0, 500, 0.5 ) . Fields::select( 'margin_' . $axis . '_unit', $units ) . '</span>';
	}

	public function render() {
		$arrows = array(
			'tl' => array( '&#8598;', __( 'top left', 'topjump' ) ),
			't'  => array( '&#8593;', __( 'top', 'topjump' ) ),
			'tr' => array( '&#8599;', __( 'top right', 'topjump' ) ),
			'l'  => array( '&#8592;', __( 'left', 'topjump' ) ),
			'r'  => array( '&#8594;', __( 'right', 'topjump' ) ),
			'bl' => array( '&#8601;', __( 'bottom left', 'topjump' ) ),
			'b'  => array( '&#8595;', __( 'bottom', 'topjump' ) ),
			'br' => array( '&#8600;', __( 'bottom right', 'topjump' ) ),
		);

		$options = array();

		foreach ( $arrows as $value => $data ) {
			$options[ $value ] = '<span aria-hidden="true">' . $data[0] . '</span><span class="screen-reader-text">' . esc_html( $data[1] ) . '</span>';
		}

		echo Fields::device_bar();

		echo Fields::card_open( __( 'Position and spacing', 'topjump' ), true );
		echo Fields::row( __( 'Position', 'topjump' ), '', Fields::choice( 'position', $options, 'tja-pos', __( 'Position', 'topjump' ), true ), array( 'position' ) );
		echo Fields::row( __( 'Horizontal margin', 'topjump' ), __( 'from the left / right edge', 'topjump' ), $this->margin_control( 'x' ), array( 'margin_x', 'margin_x_unit' ), 'data-axis="x"' );
		echo Fields::row( __( 'Vertical margin', 'topjump' ), __( 'from the top / bottom edge', 'topjump' ), $this->margin_control( 'y' ), array( 'margin_y', 'margin_y_unit' ), 'data-axis="y"' );
		echo Fields::row( __( 'Link values', 'topjump' ), __( 'the same margin horizontally and vertically (diagonally)', 'topjump' ), Fields::toggle( 'margin_linked' ), array( 'margin_linked' ), 'data-axis="link"' );
		echo Fields::card_close();

		echo Fields::card_open( __( 'When it appears', 'topjump' ), true );
		echo Fields::row(
			__( 'Mode', 'topjump' ),
			'',
			Fields::select(
				'appear_mode',
				array(
					'always'  => __( 'Always', 'topjump' ),
					'px'      => __( 'After scrolling x px', 'topjump' ),
					'percent' => __( 'After scrolling x %', 'topjump' ),
				)
			),
			array( 'appear_mode' ),
			'',
			'tja-appear-mode'
		);
		echo Fields::row( __( 'Threshold', 'topjump' ), __( 'how far to scroll before the control appears', 'topjump' ), Fields::range( 'appear_value', '', 0, 2000, 10, true, 'data-unit-of="appear_mode"' ), array( 'appear_value' ), 'data-show-if="appear_mode!=always"' );
		echo Fields::card_close();
	}
}
