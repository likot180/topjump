<?php
/**
 * General tab.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

use TopJump\Admin\Fields;
use TopJump\Core\I18n;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Fields returns escaped markup.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_General extends Abstract_Tab {

	public function slug() {
		return 'general';
	}

	public function title() {
		return __( 'General', 'topjump' );
	}

	public function render() {
		$languages = array( '' => __( 'System default', 'topjump' ) ) + I18n::available_languages();

		echo Fields::card_open( __( 'Basics', 'topjump' ) );
		echo Fields::row( __( 'Enable the control', 'topjump' ), '', Fields::toggle( '@enabled' ) );
		echo Fields::row(
			__( 'Panel theme', 'topjump' ),
			__( 'system / light / dark', 'topjump' ),
			Fields::choice(
				'@admin_theme',
				array(
					'system' => __( 'System', 'topjump' ),
					'light'  => __( 'Light', 'topjump' ),
					'dark'   => __( 'Dark', 'topjump' ),
				),
				'tja-seg',
				__( 'Panel theme', 'topjump' )
			)
		);
		echo Fields::row( __( 'Language', 'topjump' ), '', Fields::select( '@language', $languages ), array(), '', 'tja-language' );
		echo Fields::row( __( 'Show in WP-ADMIN', 'topjump' ), __( 'Also display the control in the dashboard. Only the exclusions for roles and logged-in users apply there.', 'topjump' ), Fields::toggle( '@show_in_admin' ) );
		echo Fields::card_close();
	}
}
