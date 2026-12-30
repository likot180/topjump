<?php
/**
 * Built-in icons (stored as SVG files) and rendering of the control's icon markup.
 *
 * @package TopJump
 */

namespace TopJump\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Icons {

	/**
	 * Keys of the built-in icons (file names in assets/icons without ".svg").
	 */
	public static function keys() {
		return array( 'chevron', 'arrow', 'arrowbar', 'double', 'thin', 'triangle', 'circle' );
	}

	/**
	 * Labels shown under the tiles in the admin (custom image tile included).
	 */
	public static function labels() {
		return array(
			'chevron'  => __( 'Chevron', 'topjump' ),
			'arrow'    => __( 'Arrow', 'topjump' ),
			'arrowbar' => __( 'Arrow with bar', 'topjump' ),
			'double'   => __( 'Double', 'topjump' ),
			'thin'     => __( 'Thin', 'topjump' ),
			'triangle' => __( 'Triangle', 'topjump' ),
			'circle'   => __( 'In a circle', 'topjump' ),
			'custom'   => __( 'Custom image', 'topjump' ),
		);
	}

	/**
	 * Markup of one built-in icon, read from its file. Empty string for unknown keys.
	 */
	public static function svg( $key ) {
		static $cache = array();

		if ( ! in_array( $key, self::keys(), true ) ) {
			return '';
		}

		if ( ! isset( $cache[ $key ] ) ) {
			$file  = TOPJUMP_DIR . 'assets/icons/' . $key . '.svg';
			$svg   = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			$svg           = wp_kses( (string) $svg, self::allowed_html() );
			// The frame decides the shape: a linked (square) frame keeps the icon undistorted, an unlinked one stretches it.
			$cache[ $key ] = false === stripos( $svg, 'preserveaspectratio' ) ? preg_replace( '/<svg\b/i', '<svg preserveAspectRatio="none"', $svg, 1 ) : $svg;
		}

		return $cache[ $key ];
	}

	/**
	 * All built-in icons (key => markup), used by the admin preview.
	 */
	public static function all_svg() {
		$out = array();

		foreach ( self::keys() as $key ) {
			$out[ $key ] = self::svg( $key );
		}

		return $out;
	}

	/**
	 * Whitelist for wp_kses() so that SVG files survive the escaping step.
	 */
	public static function allowed_html() {
		return array(
			'svg'    => array(
				'xmlns'           => true,
				'viewbox'         => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
				'focusable'       => true,
			),
			'path'   => array( 'd' => true ),
			'circle' => array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
		);
	}

	/**
	 * Resolve the icon actually used for a set of fields (a custom icon without a valid image falls back).
	 *
	 * @return array{0:string,1:int} Icon key and attachment ID.
	 */
	public static function resolve( array $fields ) {
		$key = isset( $fields['icon'] ) ? $fields['icon'] : 'chevron';
		$id  = isset( $fields['icon_attachment'] ) ? (int) $fields['icon_attachment'] : 0;

		if ( 'custom' === $key ) {
			if ( $id > 0 && wp_attachment_is_image( $id ) ) {
				return array( 'custom', $id );
			}
			$key = 'chevron';
		}

		if ( ! in_array( $key, self::keys(), true ) ) {
			$key = 'chevron';
		}

		return array( $key, 0 );
	}

	/**
	 * Inner markup of one icon.
	 */
	private static function markup( $key, $id ) {
		if ( 'custom' === $key ) {
			return wp_get_attachment_image(
				$id,
				'medium',
				false,
				array(
					'class'       => 'topjump__img',
					'alt'         => '',
					'aria-hidden' => 'true',
					'decoding'    => 'async',
					'loading'     => 'lazy',
				)
			);
		}

		return self::svg( $key );
	}

	/**
	 * Markup of the icon(s) inside the button.
	 *
	 * One icon is printed when every device uses the same one; otherwise one span per
	 * distinct icon is printed and the CSS variables --tj-v0/--tj-v1/--tj-v2 pick the right one per device.
	 *
	 * @param array $resolved_fields Device => resolved fields.
	 * @return array{0:string,1:array} HTML and the (possibly empty) device => variant index map.
	 */
	public static function render( array $resolved_fields ) {
		$by_device = array();
		$unique    = array();

		foreach ( $resolved_fields as $device => $fields ) {
			list( $key, $id ) = self::resolve( $fields );
			$sig              = $key . ':' . $id;
			$by_device[ $device ] = $sig;
			$unique[ $sig ]       = array( $key, $id );
		}

		if ( 1 === count( $unique ) ) {
			list( $key, $id ) = reset( $unique );

			return array( '<span class="topjump__icon">' . self::markup( $key, $id ) . '</span>', array() );
		}

		$html = '';
		$sigs = array_keys( $unique );

		foreach ( $sigs as $index => $sig ) {
			list( $key, $id ) = $unique[ $sig ];
			$html .= '<span class="topjump__icon topjump__icon--v' . (int) $index . '">' . self::markup( $key, $id ) . '</span>';
		}

		$map = array();

		foreach ( $by_device as $device => $sig ) {
			$map[ $device ] = (int) array_search( $sig, $sigs, true );
		}

		return array( $html, $map );
	}
}
