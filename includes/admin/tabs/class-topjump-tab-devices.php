<?php
/**
 * Devices tab: where the control is shown and the screen widths that separate PC, tablet and phone.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

use TopJump\Admin\Fields;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Fields returns escaped markup.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_Devices extends Abstract_Tab {

	public function slug() {
		return 'devices';
	}

	public function title() {
		return __( 'Devices', 'topjump' );
	}

	public function render() {
		echo Fields::card_open( __( 'Where the control is displayed', 'topjump' ) );
		echo Fields::row( __( 'PC', 'topjump' ), '', Fields::toggle( '@devices.desktop.visible' ) );
		echo Fields::row( __( 'Separate tablet settings', 'topjump' ), __( 'When off, tablets use the PC settings.', 'topjump' ), Fields::toggle( '@tablet_enabled' ) );
		echo Fields::row( __( 'Tablet', 'topjump' ), '', Fields::toggle( '@devices.tablet.visible' ), array(), 'data-show-if="tablet_enabled"' );
		echo Fields::row( __( 'Phone', 'topjump' ), '', Fields::toggle( '@devices.mobile.visible' ) );
		echo Fields::card_close();

		echo Fields::card_open( __( 'Screen widths for tablet and phone', 'topjump' ) );
		echo '<p class="tja-note">' . esc_html__( 'The plugin recognizes the device by the width of the browser window. A narrower screen than the given value uses the tablet or phone settings instead of the PC settings.', 'topjump' ) . '</p>';
		echo Fields::row( __( 'Tablet: screen up to', 'topjump' ), __( 'wider = PC settings', 'topjump' ), Fields::number( '@breakpoints.tablet', 'px', 481, 2560 ), array(), 'data-show-if="tablet_enabled"', 'tja-breakpoints-tablet-n' );
		echo Fields::row( __( 'Phone: screen up to', 'topjump' ), __( 'narrower = phone settings', 'topjump' ), Fields::number( '@breakpoints.mobile', 'px', 320, 2559 ), array(), '', 'tja-breakpoints-mobile-n' );
		echo Fields::card_close();
	}
}
