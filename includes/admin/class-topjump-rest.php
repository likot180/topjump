<?php
/**
 * REST API used by the autosave of the settings screen (namespace topjump/v1).
 *
 * @package TopJump
 */

namespace TopJump\Admin;

use TopJump\Core\Sanitizer;
use TopJump\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rest {

	const NAMESPACE_V1 = 'topjump/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'save_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
					'args'                => array(
						'settings' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);
	}

	/**
	 * The cookie-authenticated request must also carry a valid wp_rest nonce (WordPress core checks it).
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	public static function get_settings() {
		return rest_ensure_response( array( 'settings' => Settings::get_stored() ) );
	}

	/**
	 * @param \WP_REST_Request $request Request with a `settings` object.
	 */
	public static function save_settings( $request ) {
		$session = sanitize_key( (string) $request->get_param( 'session' ) );
		$seq     = (int) $request->get_param( 'seq' );
		$key     = 'topjump_seq_' . get_current_user_id();

		// A save that was sent earlier than one already accepted in this panel session is ignored (the newer one wins).
		if ( '' !== $session && $seq > 0 ) {
			$last = get_transient( $key );

			if ( is_array( $last ) && isset( $last['s'], $last['n'] ) && $last['s'] === $session && (int) $last['n'] >= $seq ) {
				return rest_ensure_response( array( 'saved' => false, 'stale' => true ) );
			}

			set_transient( $key, array( 's' => $session, 'n' => $seq ), HOUR_IN_SECONDS );
		}

		$clean = Sanitizer::sanitize( $request->get_param( 'settings' ) );

		Settings::save( $clean );

		return rest_ensure_response(
			array(
				'saved'    => true,
				'settings' => $clean,
			)
		);
	}
}
