<?php
/**
 * Central sanitizer: every value that reaches the database passes through here (whitelists, ranges, regexes).
 *
 * @package TopJump
 */

namespace TopJump\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Sanitizer {

	/** Upper limits of the margin value for each unit. */
	const MARGIN_MAX = array(
		'px'  => 500,
		'%'   => 50,
		'em'  => 30,
		'rem' => 30,
		'vw'  => 50,
		'vh'  => 50,
	);

	/**
	 * Sanitize a complete settings payload (missing keys fall back to the defaults).
	 *
	 * @param mixed $input Raw data (decoded JSON from the REST request or the stored option).
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = Defaults::all();
		$out      = array();

		$out['enabled']       = self::bool( $input, 'enabled', $defaults['enabled'] );
		$out['show_in_admin'] = self::bool( $input, 'show_in_admin', $defaults['show_in_admin'] );
		$out['tablet_enabled'] = self::bool( $input, 'tablet_enabled', $defaults['tablet_enabled'] );
		$out['admin_theme']   = self::enum( $input, 'admin_theme', array( 'system', 'light', 'dark' ), $defaults['admin_theme'] );

		$language        = isset( $input['language'] ) && is_string( $input['language'] ) ? $input['language'] : '';
		$out['language'] = isset( I18n::available_languages()[ $language ] ) ? $language : '';

		$out['script_strategy'] = self::enum( $input, 'script_strategy', array( 'defer', 'async', 'none' ), $defaults['script_strategy'] );

		$out['content_selector'] = isset( $input['content_selector'] ) ? self::selector( $input['content_selector'], $defaults['content_selector'] ) : $defaults['content_selector'];
		$out['custom_css']       = isset( $input['custom_css'] ) ? self::css( $input['custom_css'] ) : '';

		// "tooltip_enabled" is the former on/off option: it maps to the tooltip when no label mode is stored yet.
		$legacy_label       = ! empty( $input['tooltip_enabled'] ) && true === filter_var( $input['tooltip_enabled'], FILTER_VALIDATE_BOOLEAN ) ? 'tooltip' : $defaults['hover_label'];
		$out['hover_label'] = self::enum( $input, 'hover_label', Defaults::HOVER_LABELS, $legacy_label );
		$out['tooltip_text']    = isset( $input['tooltip_text'] ) ? self::tooltip_text( $input['tooltip_text'] ) : '';

		$bp                = isset( $input['breakpoints'] ) && is_array( $input['breakpoints'] ) ? $input['breakpoints'] : array();
		$tablet            = self::int_in_range( isset( $bp['tablet'] ) ? $bp['tablet'] : null, 481, 2560, $defaults['breakpoints']['tablet'] );
		$mobile            = self::int_in_range( isset( $bp['mobile'] ) ? $bp['mobile'] : null, 320, 2559, $defaults['breakpoints']['mobile'] );
		$out['breakpoints'] = array(
			'tablet' => $tablet,
			// The phone limit follows the tablet one only while separate tablet settings are on.
			'mobile' => $out['tablet_enabled'] ? max( 320, min( $mobile, $tablet - 1 ) ) : $mobile,
		);

		$out['exclusions'] = self::exclusions( isset( $input['exclusions'] ) ? $input['exclusions'] : array(), $defaults['exclusions'] );

		$out['devices'] = array();

		foreach ( Defaults::DEVICES as $device ) {
			$dev    = isset( $input['devices'][ $device ] ) && is_array( $input['devices'][ $device ] ) ? $input['devices'][ $device ] : array();
			$fields = isset( $dev['fields'] ) && is_array( $dev['fields'] ) ? self::migrate_fields( $dev['fields'] ) : array();
			$sparse = 'desktop' !== $device;

			$entry = array(
				'visible' => self::bool( $dev, 'visible', true ),
			);

			if ( $sparse ) {
				$entry['inherit'] = self::bool( $dev, 'inherit', true );
			}

			$entry['fields']       = self::device_fields( $fields, $sparse, $sparse && isset( $out['devices']['desktop']['fields']['appear_mode'] ) ? $out['devices']['desktop']['fields']['appear_mode'] : '' );
			$out['devices'][ $device ] = $entry;
		}

		return $out;
	}

	/**
	 * Older saves: the single icon_size becomes both the icon width and the icon height (unless these are already there); a different width and height without the link key start unlinked.
	 * Used by the sanitizer and by Settings::get_stored() (the front end never writes, so it maps on read as well).
	 *
	 * @param array $fields Device fields (complete or sparse).
	 */
	public static function migrate_fields( array $fields ) {
		if ( array_key_exists( 'icon_size', $fields ) ) {
			foreach ( array( 'icon_width', 'icon_height' ) as $key ) {
				if ( ! array_key_exists( $key, $fields ) ) {
					$fields[ $key ] = $fields['icon_size'];
				}
			}

			unset( $fields['icon_size'] );
		}

		if ( isset( $fields['icon_width'], $fields['icon_height'] ) && ! array_key_exists( 'icon_linked', $fields ) && (int) $fields['icon_width'] !== (int) $fields['icon_height'] ) {
			// Saved with different width and height before the link existed: keep both values, so the link starts off.
			$fields['icon_linked'] = false;
		}

		return $fields;
	}

	/**
	 * Sanitize the per-device fields. A sparse map (tablet/phone overrides) keeps only the keys that were sent.
	 */
	public static function device_fields( array $fields, $sparse, $base_mode = '' ) {
		$out = array();

		foreach ( Defaults::device_fields() as $key => $schema ) {
			if ( $sparse && ! array_key_exists( $key, $fields ) ) {
				continue;
			}

			$out[ $key ] = self::value( $schema, isset( $fields[ $key ] ) ? $fields[ $key ] : null );
		}

		// A sparse map without its own mode uses the mode of the PC set.
		if ( $sparse && ! isset( $out['appear_mode'] ) && '' !== $base_mode ) {
			$mode = $base_mode;
		} else {
			$mode = isset( $out['appear_mode'] ) ? $out['appear_mode'] : '';
		}

		return self::clamp_margins( self::clamp_appear( $out, $mode ) );
	}

	/**
	 * The threshold in percent can never exceed 100.
	 *
	 * @param array  $fields Field set (complete or sparse).
	 * @param string $mode   Effective appear_mode; empty = take it from the set.
	 */
	public static function clamp_appear( array $fields, $mode = '' ) {
		$mode = '' !== $mode ? $mode : ( isset( $fields['appear_mode'] ) ? $fields['appear_mode'] : '' );

		if ( isset( $fields['appear_value'] ) && 'percent' === $mode ) {
			$fields['appear_value'] = min( 100, $fields['appear_value'] );
		}

		return $fields;
	}

	/**
	 * Limit the margin values to what the chosen unit allows (e.g. 50% at most, never 400%).
	 */
	public static function clamp_margins( array $fields ) {
		foreach ( array( 'x', 'y' ) as $axis ) {
			$value = 'margin_' . $axis;
			$unit  = $value . '_unit';

			if ( isset( $fields[ $value ] ) ) {
				$u               = isset( $fields[ $unit ] ) && isset( self::MARGIN_MAX[ $fields[ $unit ] ] ) ? $fields[ $unit ] : 'px';
				$fields[ $value ] = max( 0, min( self::MARGIN_MAX[ $u ], (float) $fields[ $value ] ) );
			}
		}

		return $fields;
	}

	/**
	 * Sanitize one value according to its schema entry.
	 */
	private static function value( array $schema, $raw ) {
		$default = $schema['default'];

		switch ( $schema['type'] ) {
			case 'bool':
				return null === $raw ? $default : (bool) rest_sanitize_boolean( $raw );

			case 'int':
				return self::int_in_range( $raw, $schema['min'], $schema['max'], $default );

			case 'float':
				if ( ! is_numeric( $raw ) ) {
					return (float) $default;
				}
				return round( max( $schema['min'], min( $schema['max'], (float) $raw ) ), 1 );

			case 'enum':
				return ( is_string( $raw ) && in_array( $raw, $schema['values'], true ) ) ? $raw : $default;

			case 'color':
				return self::color( $raw, $default );

			case 'attachment':
				$id = absint( $raw );
				return ( $id > 0 && wp_attachment_is_image( $id ) ) ? $id : 0;
		}

		return $default;
	}

	private static function bool( array $source, $key, $default ) {
		return array_key_exists( $key, $source ) ? (bool) rest_sanitize_boolean( $source[ $key ] ) : (bool) $default;
	}

	private static function enum( array $source, $key, array $allowed, $default ) {
		return ( isset( $source[ $key ] ) && is_string( $source[ $key ] ) && in_array( $source[ $key ], $allowed, true ) ) ? $source[ $key ] : $default;
	}

	private static function int_in_range( $raw, $min, $max, $default ) {
		if ( ! is_numeric( $raw ) ) {
			return (int) $default;
		}

		return (int) max( $min, min( $max, round( (float) $raw ) ) );
	}

	/**
	 * Colour: #rgb, #rgba, #rrggbb, #rrggbbaa, rgb() or rgba().
	 */
	public static function color( $raw, $default ) {
		if ( ! is_string( $raw ) ) {
			return $default;
		}

		$raw = trim( $raw );

		if ( preg_match( '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $raw ) ) {
			return strtolower( $raw );
		}

		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*(0|1|0?\.\d+|1\.0+)\s*)?\)$/i', $raw, $m ) && max( (int) $m[1], (int) $m[2], (int) $m[3] ) <= 255 ) {
			return strtolower( preg_replace( '/\s+/', '', $raw ) );
		}

		return $default;
	}

	/**
	 * Tooltip text: one line of plain text, at most 60 characters (empty = the default text of the chosen language).
	 */
	public static function tooltip_text( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}

		// Control characters (NUL, BEL ...) are dropped; entities typed by hand are kept as they are.
		$text = preg_replace( '/[\x00-\x1F\x7F]+/', '', sanitize_text_field( $raw ) );

		return trim( mb_substr( (string) $text, 0, 60 ) );
	}

	/**
	 * CSS selector list used for the "start of content" target: plain text without markup or block characters.
	 */
	private static function selector( $raw, $default ) {
		$raw = is_string( $raw ) ? wp_strip_all_tags( $raw ) : '';
		$raw = trim( preg_replace( '/[\r\n\t{};<>\\\\]+/', ' ', $raw ) );
		$raw = substr( $raw, 0, 300 );

		return '' === $raw ? $default : $raw;
	}

	/**
	 * Custom CSS: drop markup, comments, @import, declarations with expression()/javascript:, and url() with disallowed schemes.
	 */
	public static function css( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}

		$css = wp_strip_all_tags( substr( $raw, 0, 20000 ) );

		// Control characters (NUL etc.) have no place in CSS and can be used to hide a scheme.
		$css = preg_replace( '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]+/', '', $css );

		// Resolve ASCII escapes (e.g. "\6a avascript") so the checks below cannot be bypassed.
		$css = preg_replace_callback(
			'/\\\\([0-9a-f]{1,6})[ \t\r\n]?/i',
			function ( $m ) {
				$code = hexdec( $m[1] );
				return ( $code > 31 && $code < 127 ) ? chr( $code ) : $m[0];
			},
			$css
		);

		for ( $i = 0; $i < 3; $i++ ) {
			$css = preg_replace( '#/\*.*?\*/#s', '', $css );
			$css = preg_replace( '/@import\b[^;\r\n{}]*;?/i', '', $css );
			// Drop the whole declaration that contains a script vector.
			$css = preg_replace( '/[^;{}]*(?:expression\s*\(|j\s*a\s*v\s*a\s*s\s*c\s*r\s*i\s*p\s*t\s*:|v\s*b\s*s\s*c\s*r\s*i\s*p\s*t\s*:|-moz-binding|behavior\s*:)[^;}]*;?/i', '', $css );
			$css = preg_replace_callback(
				'/url\(\s*([\'"]?)(.*?)\1\s*\)/is',
				function ( $m ) {
					$url  = trim( $m[2] );
					// Browsers ignore tabs and line breaks inside a URL, so the scheme is checked without any whitespace.
					$norm = preg_replace( '/\s+/', '', $url );

					if ( '' === $norm || preg_match( '#^(?:https?:)?//#i', $norm ) || preg_match( '#^data:image/(?:png|gif|jpe?g|webp|avif)[;,]#i', $norm ) || ! preg_match( '/^[a-z][a-z0-9+.\-]*:/i', $norm ) ) {
						return 'url(' . $m[1] . $url . $m[1] . ')';
					}

					return '';
				},
				$css
			);
		}

		$css = preg_replace( '#</?\s*style#i', '', $css );
		$css = str_replace( '<', '', $css );

		return trim( $css );
	}

	/**
	 * Exclusion rules.
	 */
	private static function exclusions( $raw, array $defaults ) {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();

		foreach ( $defaults as $key => $default ) {
			if ( is_bool( $default ) ) {
				$out[ $key ] = self::bool( $raw, $key, $default );
			}
		}

		$out['post_types'] = array();

		if ( isset( $raw['post_types'] ) && is_array( $raw['post_types'] ) ) {
			foreach ( $raw['post_types'] as $type ) {
				$type = sanitize_key( $type );

				if ( '' !== $type && post_type_exists( $type ) ) {
					$out['post_types'][] = $type;
				}
			}
		}

		$out['post_types'] = array_values( array_unique( $out['post_types'] ) );

		$out['roles'] = array();

		if ( isset( $raw['roles'] ) && is_array( $raw['roles'] ) ) {
			$known = array_keys( wp_roles()->get_names() );

			foreach ( $raw['roles'] as $role ) {
				$role = sanitize_key( $role );

				if ( in_array( $role, $known, true ) ) {
					$out['roles'][] = $role;
				}
			}
		}

		$out['roles'] = array_values( array_unique( $out['roles'] ) );

		$ids = array();

		if ( isset( $raw['ids'] ) && is_string( $raw['ids'] ) ) {
			foreach ( preg_split( '/[^0-9]+/', $raw['ids'] ) as $id ) {
				if ( '' !== $id && (int) $id > 0 ) {
					$ids[ (int) $id ] = (int) $id;
				}
			}
		}

		$out['ids'] = implode( ', ', array_slice( array_values( $ids ), 0, 500 ) );

		$patterns = array();

		if ( isset( $raw['patterns'] ) && is_string( $raw['patterns'] ) ) {
			foreach ( preg_split( '/\r\n|\r|\n/', $raw['patterns'] ) as $line ) {
				// An address pasted from the browser bar may be percent-encoded: decode it, but keep %2F (a slash inside
				// a segment) and %25 (a literal percent sign) so the meaning of the path does not change.
				$line = (string) preg_replace_callback(
					'/(?:%(?!2f|25)[0-9a-f]{2})+/i',
					function ( $m ) {
						return rawurldecode( $m[0] );
					},
					$line
				);

				$line = trim( (string) preg_replace( '/[^\x20-\x7E\x{00A0}-\x{FFFF}]+/u', '', wp_strip_all_tags( $line ) ) );

				if ( '' === $line ) {
					continue;
				}

				$patterns[] = '/' === $line[0] ? substr( $line, 0, 200 ) : '/' . substr( $line, 0, 199 );
			}
		}

		$out['patterns'] = implode( "\n", array_slice( array_unique( $patterns ), 0, 100 ) );

		return $out;
	}
}
