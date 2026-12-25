<?php
/**
 * Activation and schema upgrades.
 *
 * @package TopJump
 */

namespace TopJump\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Installer {

	const DB_VERSION_OPTION = 'topjump_db_version';

	/**
	 * Create the settings option (not autoloaded) on activation.
	 */
	public static function activate() {
		if ( false === get_option( Settings::OPTION, false ) ) {
			add_option( Settings::OPTION, Defaults::all(), '', false );
		}

		update_option( self::DB_VERSION_OPTION, TOPJUMP_DB_VERSION, false );
	}

	/**
	 * Bring stored data up to the current schema. Runs in the admin only, so the front end never writes.
	 */
	public static function maybe_upgrade() {
		if ( ! is_admin() ) {
			return;
		}

		if ( (string) get_option( self::DB_VERSION_OPTION, '' ) === TOPJUMP_DB_VERSION ) {
			return;
		}

		$stored = get_option( Settings::OPTION, null );

		if ( is_array( $stored ) ) {
			// Schema migrations happen while sanitizing (e.g. the former tooltip switch becomes hover_label = tooltip).
			Settings::save( Sanitizer::sanitize( $stored ) );
		}

		update_option( self::DB_VERSION_OPTION, TOPJUMP_DB_VERSION, false );
	}
}
