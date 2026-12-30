<?php
/**
 * Reading and writing the single `topjump_settings` option, plus resolving per-device inheritance.
 *
 * Stored shape: devices.desktop.fields is a complete set; devices.tablet/mobile hold an `inherit` flag
 * and a SPARSE `fields` map of overrides. When `inherit` is true the overrides are kept but ignored.
 *
 * @package TopJump
 */

namespace TopJump\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings {

	const OPTION = 'topjump_settings';

	/** @var array|null Stored settings merged with defaults (per request). */
	private static $stored = null;

	/** @var array|null Resolved settings before the filter. */
	private static $resolved = null;

	/**
	 * Stored settings merged recursively with the defaults (no inheritance resolving). Used by the admin UI.
	 */
	public static function get_stored() {
		if ( null === self::$stored ) {
			$saved = get_option( self::OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();

			// Settings saved before the label modes existed: the old tooltip switch becomes the "tooltip" mode.
			if ( ! isset( $saved['hover_label'] ) && ! empty( $saved['tooltip_enabled'] ) ) {
				$saved['hover_label'] = 'tooltip';
			}

			unset( $saved['tooltip_enabled'] );

			// Settings saved before the icon had a width and a height: icon_size goes to both.
			foreach ( Defaults::DEVICES as $device ) {
				if ( isset( $saved['devices'][ $device ]['fields'] ) && is_array( $saved['devices'][ $device ]['fields'] ) ) {
					$saved['devices'][ $device ]['fields'] = Sanitizer::migrate_fields( $saved['devices'][ $device ]['fields'] );
				}
			}

			self::$stored = self::merge( Defaults::all(), $saved );
		}

		return self::$stored;
	}

	/**
	 * Effective settings: every device carries a complete, resolved `fields` set. Filterable.
	 */
	public static function get() {
		if ( null === self::$resolved ) {
			$settings = self::get_stored();

			// With separate tablet settings the phone range must stay below the tablet one.
			if ( ! empty( $settings['tablet_enabled'] ) ) {
				$settings['breakpoints']['mobile'] = max( 320, min( (int) $settings['breakpoints']['mobile'], (int) $settings['breakpoints']['tablet'] - 1 ) );
			}

			foreach ( Defaults::DEVICES as $device ) {
				$settings['devices'][ $device ]['fields'] = self::resolve_device( $settings, $device );
			}

			// Without separate tablet settings the tablet behaves exactly like the PC (the stored tablet data is kept).
			if ( empty( $settings['tablet_enabled'] ) ) {
				$settings['devices']['tablet']['fields']  = $settings['devices']['desktop']['fields'];
				$settings['devices']['tablet']['visible'] = $settings['devices']['desktop']['visible'];
			}

			self::$resolved = $settings;
		}

		/**
		 * Filters the effective TopJump settings (every device has fully resolved fields).
		 *
		 * @param array $settings Settings.
		 */
		return apply_filters( 'topjump_settings', self::$resolved );
	}

	/**
	 * Complete field set of one device after inheritance.
	 */
	public static function resolve_device( array $settings, $device ) {
		$desktop = $settings['devices']['desktop']['fields'];

		if ( 'desktop' === $device ) {
			return Sanitizer::clamp_margins( Sanitizer::clamp_appear( $desktop ) );
		}

		$dev = $settings['devices'][ $device ];

		if ( ! empty( $dev['inherit'] ) || empty( $dev['fields'] ) ) {
			return Sanitizer::clamp_margins( Sanitizer::clamp_appear( $desktop ) );
		}

		// The mode is taken after inheritance, so a tablet value is limited by the PC mode when it has no own mode.
		return Sanitizer::clamp_margins( Sanitizer::clamp_appear( array_merge( $desktop, $dev['fields'] ) ) );
	}

	/**
	 * Persist already sanitized settings (never autoloaded).
	 */
	public static function save( array $clean ) {
		update_option( self::OPTION, $clean, false );
		self::flush();
	}

	public static function flush() {
		self::$stored   = null;
		self::$resolved = null;
	}

	/**
	 * Recursive merge where associative defaults are merged key by key and every other value
	 * (lists, scalars, sparse maps whose default is empty) is replaced by the saved value.
	 */
	private static function merge( array $defaults, array $saved ) {
		$out = $defaults;

		foreach ( $saved as $key => $value ) {
			if ( is_array( $value ) && isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) && self::is_assoc( $defaults[ $key ] ) ) {
				$out[ $key ] = self::merge( $defaults[ $key ], $value );
			} else {
				$out[ $key ] = $value;
			}
		}

		return $out;
	}

	private static function is_assoc( array $array ) {
		return array() !== $array && array_keys( $array ) !== range( 0, count( $array ) - 1 );
	}
}
