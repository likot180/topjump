<?php
/**
 * Icon tab.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

use TopJump\Admin\Fields;
use TopJump\Core\Icons;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Fields returns escaped markup.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_Icon extends Abstract_Tab {

	public function slug() {
		return 'icon';
	}

	public function title() {
		return __( 'Icon', 'topjump' );
	}

	public function render() {
		$labels  = Icons::labels();
		$options = array();

		foreach ( Icons::keys() as $key ) {
			$options[ $key ] = Icons::svg( $key ) . '<span>' . esc_html( $labels[ $key ] ) . '</span>';
		}

		$picture         = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><path d="M4 17l5-5 4 4 3-3 4 4"/><circle cx="9" cy="9" r="1.5"/></svg>';
		$options['custom'] = $picture . '<span>' . esc_html( $labels['custom'] ) . '</span>';

		$media = '<span class="tja-media"><span class="tja-thumb" aria-hidden="true"></span>'
			. '<button type="button" class="button tja-media-pick">' . esc_html__( 'Choose image', 'topjump' ) . '</button> '
			. '<button type="button" class="tja-link tja-media-clear">' . esc_html__( 'Remove image', 'topjump' ) . '</button></span>';

		echo Fields::device_bar();

		echo Fields::card_open( __( 'Icon', 'topjump' ), true );
		echo Fields::row( __( 'Icon style', 'topjump' ), __( 'click a tile to choose', 'topjump' ), Fields::choice( 'icon', $options, 'tja-icogrid', __( 'Icon style', 'topjump' ), true ), array( 'icon' ), 'data-top="1"' );
		echo Fields::row( __( 'Custom image', 'topjump' ), __( 'from the Media Library', 'topjump' ), $media, array( 'icon_attachment' ), 'data-show-if="icon=custom"' );
		echo Fields::row( __( 'Icon width', 'topjump' ), __( 'percent of the control size', 'topjump' ), Fields::range( 'icon_width', '%' ), array( 'icon_width' ), '', 'tja-icon-width' );
		echo Fields::row( __( 'Icon height', 'topjump' ), __( 'percent of the control size', 'topjump' ), Fields::range( 'icon_height', '%' ), array( 'icon_height' ), 'data-disable-if="icon_linked"', 'tja-icon-height' );
		echo Fields::row( __( 'Link values', 'topjump' ), __( 'the same width and height; turn off to stretch the icon to both values', 'topjump' ), Fields::toggle( 'icon_linked' ), array( 'icon_linked' ) );
		echo Fields::row( __( 'Icon opacity', 'topjump' ), __( 'independent from the control opacity', 'topjump' ), Fields::range( 'icon_opacity', '%' ), array( 'icon_opacity' ), '', 'tja-icon-opacity' );
		echo Fields::row( __( 'Icon offset', 'topjump' ), __( 'horizontal and vertical shift', 'topjump' ), '<span class="tja-rng">X ' . Fields::number( 'icon_x', 'px' ) . ' Y ' . Fields::number( 'icon_y', 'px' ) . '</span>', array( 'icon_x', 'icon_y' ) );
		echo Fields::card_close();
	}
}
