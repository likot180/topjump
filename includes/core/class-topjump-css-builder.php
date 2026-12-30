<?php
/**
 * Turns resolved settings into CSS custom properties (--tj-*) per device and the small JSON config for the JS.
 *
 * Devices are separated with CSS media queries (never by sniffing the user agent), so the markup and the CSS
 * stay identical for every visitor and page caches keep working.
 *
 * @package TopJump
 */

namespace TopJump\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Css_Builder {

	/** Alpha of the (outer / inner) shadow colour. */
	const OUTER_ALPHA = 0.35;
	const INNER_ALPHA = 0.5;

	/**
	 * CSS for all devices: desktop is the base, tablet and phone only emit what differs from the previous step.
	 *
	 * @param array $settings Resolved settings (Settings::get()).
	 * @param array $icon_map Device => icon variant index (from Icons::render()), empty when one icon is used.
	 */
	public static function build( array $settings, array $icon_map = array() ) {
		$sets = array();

		foreach ( Defaults::DEVICES as $device ) {
			$vars = self::vars( $settings['devices'][ $device ]['fields'], ! empty( $settings['devices'][ $device ]['visible'] ), $settings['hover_label'] );

			if ( $icon_map ) {
				for ( $i = 0; $i < 3; $i++ ) {
					$vars[ '--tj-v' . $i ] = ( isset( $icon_map[ $device ] ) && $icon_map[ $device ] === $i ) ? 'grid' : 'none';
				}
			}

			$sets[ $device ] = $vars;
		}

		$css  = '.topjump{' . self::declarations( $sets['desktop'] ) . '}';
		$tdif = array_diff_assoc( $sets['tablet'], $sets['desktop'] );

		if ( $tdif ) {
			$css .= '@media (max-width:' . (int) $settings['breakpoints']['tablet'] . 'px){.topjump{' . self::declarations( $tdif ) . '}}';
		}

		// The phone range is also inside the tablet range, so it is compared with the tablet set.
		$mdif = array_diff_assoc( $sets['mobile'], $sets['tablet'] );

		if ( $mdif ) {
			$css .= '@media (max-width:' . (int) $settings['breakpoints']['mobile'] . 'px){.topjump{' . self::declarations( $mdif ) . '}}';
		}

		return $css;
	}

	/**
	 * CSS custom properties of one device.
	 *
	 * @param array $f       Complete field set.
	 * @param bool  $visible Whether the control is enabled on this device.
	 * @param string $label  Label mode on hover: none, tooltip (adds --tj-tip-*) or expand (adds --tj-lbl-*).
	 * @return array<string,string>
	 */
	public static function vars( array $f, $visible, $label = 'none' ) {
		$f  = array_merge( Defaults::device_defaults(), $f );
		$mx = self::num( $f['margin_x'] ) . $f['margin_x_unit'];
		$corner = in_array( $f['position'], array( 'tl', 'tr', 'bl', 'br' ), true );
		// The link only matters in corners; on a centred edge the one relevant axis is used as it is.
		$my = ( $f['margin_linked'] && $corner ) ? $mx : self::num( $f['margin_y'] ) . $f['margin_y_unit'];

		$v = array( '--tj-disp' => $visible ? 'grid' : 'none' );
		$v = array_merge( $v, self::position_vars( $f['position'], $mx, $my ) );

		$v['--tj-size']   = (int) $f['size'] . 'px';
		$v['--tj-radius'] = (int) $f['radius'] . '%';
		$v['--tj-bg']     = $f['gradient'] ? 'linear-gradient(' . (int) $f['gradient_angle'] . 'deg,' . $f['bg_color'] . ',' . $f['bg_color2'] . ')' : $f['bg_color'];
		$v['--tj-bg-op']  = self::num( $f['opacity'] / 100 );
		$v['--tj-fg']     = $f['icon_color'];
		$v['--tj-icon-op'] = self::num( $f['icon_opacity'] / 100 );
		// Icon color on hover: always printed (a device can switch it off); without the option it is the normal color. Icon only.
		$v['--tj-fg-h']   = $f['hover_icon_color'] ? $f['icon_color_hover'] : $f['icon_color'];
		$v['--tj-border'] = $f['border_width'] > 0 ? (int) $f['border_width'] . 'px ' . $f['border_style'] . ' ' . $f['border_color'] : 'none';

		$shadows = array();

		if ( $f['shadow_blur'] || $f['shadow_spread'] || $f['shadow_x'] || $f['shadow_y'] ) {
			$shadows[] = (int) $f['shadow_x'] . 'px ' . (int) $f['shadow_y'] . 'px ' . (int) $f['shadow_blur'] . 'px ' . (int) $f['shadow_spread'] . 'px ' . self::rgba( $f['shadow_color'], self::OUTER_ALPHA );
		}

		if ( $f['inner_blur'] || $f['inner_x'] || $f['inner_y'] ) {
			$shadows[] = 'inset ' . (int) $f['inner_x'] . 'px ' . (int) $f['inner_y'] . 'px ' . (int) $f['inner_blur'] . 'px ' . self::rgba( $f['inner_color'], self::INNER_ALPHA );
		}

		$v['--tj-shadow'] = $shadows ? implode( ',', $shadows ) : 'none';

		$v['--tj-iw']    = (int) $f['icon_width'] . '%';
		$v['--tj-ih']    = self::icon_height( $f ) . '%';
		// Image fit: contain keeps the shape (linked), fill stretches it. Built-in icons stretch through preserveAspectRatio="none".
		$v['--tj-ifit']  = $f['icon_linked'] ? 'contain' : 'fill';
		$v['--tj-ix']    = (int) $f['icon_x'] . 'px';
		$v['--tj-iy']    = (int) $f['icon_y'] . 'px';

		$v['--tj-hbg'] = $f['hover_bg'];
		$v['--tj-hs']  = self::num( $f['hover_scale'] / 100 );

		$v['--tj-ihs'] = self::num( self::icon_hover_scale( $f ) );

		// Opacity on hover. Always printed (so a device can switch it off again); without the option it equals the normal one.
		$v['--tj-bg-op-h']   = $f['hover_opacity'] ? self::num( $f['opacity_hover'] / 100 ) : $v['--tj-bg-op'];
		$v['--tj-icon-op-h'] = $f['hover_opacity'] ? self::num( $f['icon_opacity_hover'] / 100 ) : $v['--tj-icon-op'];

		$top = in_array( $f['position'], array( 'tl', 't', 'tr' ), true );

		if ( 'slide' === $f['anim'] ) {
			$v['--tj-from'] = 'translateY(' . ( $top ? '-14px' : '14px' ) . ')';
		} elseif ( 'zoom' === $f['anim'] ) {
			$v['--tj-from'] = 'scale(.6)';
		} else {
			$v['--tj-from'] = 'none';
		}

		$v['--tj-dur'] = 'none' === $f['anim'] ? '0ms' : (int) $f['anim_duration'] . 'ms';

		if ( 'tooltip' === $label ) {
			$v = array_merge( $v, self::tip_vars( $f['position'], $mx, (int) $f['size'] ) );
		} elseif ( 'expand' === $label ) {
			$v = array_merge( $v, self::label_vars( $f['position'], $mx, (int) $f['size'] ) );
			// The expanded control is a pill: the radius (a share of the square) is turned into a fixed length.
			$v['--tj-rpx'] = self::num( (int) $f['size'] * (int) $f['radius'] / 100 ) . 'px';
		}

		return $v;
	}

	/**
	 * Effective icon height in percent: with linked values it is the width.
	 */
	public static function icon_height( array $f ) {
		return (int) ( $f['icon_linked'] ? $f['icon_width'] : $f['icon_height'] );
	}

	/**
	 * Hover scale of the icon, limited so that the icon box (size, offset) still fits inside the control: its farthest
	 * corner must stay inside the inner shape (border and a 2 px margin taken off) also for round and rounded shapes.
	 * It never goes below 100 %: an icon that does not fit at rest simply is not enlarged. Mirrored by iconScaleLimit() in preview.js.
	 *
	 * @param array $f Complete field set.
	 * @return float Factor, 1 = no change.
	 */
	public static function icon_hover_scale( array $f ) {
		$req = max( 100, min( 200, (int) $f['icon_hover_scale'] ) ) / 100;

		if ( $req <= 1 ) {
			return 1.0;
		}

		$w   = (float) $f['size'];
		$aw  = $w * (int) $f['icon_width'] / 100;
		$ah  = $w * self::icon_height( $f ) / 100;
		$bw  = (float) $f['border_width'];
		$h   = $w / 2 - $bw - 2;
		$rho = max( 0.0, (int) $f['radius'] / 100 * $w - $bw - 2 );
		$c   = $h - $rho;
		$x   = $aw / 2 + abs( (int) $f['icon_x'] );
		$y   = $ah / 2 + abs( (int) $f['icon_y'] );

		$fits = function ( $s ) use ( $x, $y, $h, $rho, $c ) {
			if ( $s * $x > $h || $s * $y > $h ) {
				return false;
			}

			$u = max( $s * $x - $c, 0 );
			$v = max( $s * $y - $c, 0 );

			return $u * $u + $v * $v <= $rho * $rho + 1e-9;
		};

		if ( $fits( $req ) ) {
			return (float) $req;
		}

		if ( ! $fits( 1 ) ) {
			return 1.0;
		}

		$lo = 1.0;
		$hi = (float) $req;

		for ( $i = 0; $i < 30; $i++ ) {
			$mid = ( $lo + $hi ) / 2;

			if ( $fits( $mid ) ) {
				$lo = $mid;
			} else {
				$hi = $mid;
			}
		}

		return floor( $lo * 1000 ) / 1000;
	}

	/**
	 * Longest text of the expanding label, so the expanded control never leaves the window.
	 * The side the control is anchored to decides how much room there is. Mirrored by lblVars() in preview.js.
	 */
	public static function label_vars( $position, $mx, $size ) {
		$edge = 8 + (int) $size;

		if ( in_array( $position, array( 'tl', 'l', 'bl' ), true ) ) {
			$room = 'calc(100vw - (' . $mx . ' + env(safe-area-inset-left,0px)) - ' . $edge . 'px)';
		} elseif ( in_array( $position, array( 'tr', 'r', 'br' ), true ) ) {
			$room = 'calc(100vw - (' . $mx . ' + env(safe-area-inset-right,0px)) - ' . $edge . 'px)';
		} else {
			$room = 'calc(100vw - ' . ( 8 + $edge ) . 'px)';
		}

		return array( '--tj-lbl-max' => 'max(4rem,min(20rem,' . $room . '))' );
	}

	/**
	 * Placement of the tooltip: on the side of the control that faces the centre of the screen, aligned towards the
	 * centre in corners. Logical properties only (RTL safe); the width is limited so it always fits in the window.
	 * Mirrored by tipVars() in preview.js.
	 */
	public static function tip_vars( $position, $mx, $size ) {
		// The gap is divided by the hover scale of the control (--tj-hsx, 1 when not hovered): the tooltip is counter-scaled
		// in tooltip.css, so its size and its distance from the enlarged control stay the same.
		$gap   = 'calc(100% + 8px / var(--tj-hsx,1))';
		$start = '(' . $mx . ' + env(safe-area-inset-left,0px))';
		$end   = '(' . $mx . ' + env(safe-area-inset-right,0px))';

		$v = array(
			'--tj-tip-bs'  => 'auto',
			'--tj-tip-be'  => 'auto',
			'--tj-tip-is'  => 'auto',
			'--tj-tip-ie'  => 'auto',
			'--tj-tip-mi'  => '0',
			'--tj-tip-mb'  => '0',
			'--tj-tip-tx'  => '0',
			'--tj-tip-ox'  => '50%',
			'--tj-tip-oy'  => '50%',
			'--tj-tip-max' => 'min(16rem,calc(100vw - 16px))',
		);

		if ( 'l' === $position || 'r' === $position ) {
			$v['--tj-tip-bs'] = '0';
			$v['--tj-tip-be'] = '0';
			$v['--tj-tip-mb'] = 'auto';
			$v['--tj-tip-ox'] = 'l' === $position ? '0%' : '100%'; // Counter-scale origin: the edge facing the control.
			$edge             = 'l' === $position ? $start : $end;
			$v[ 'l' === $position ? '--tj-tip-is' : '--tj-tip-ie' ] = $gap;
			$v['--tj-tip-max'] = 'max(6rem,min(16rem,calc(100vw - ' . $edge . ' - ' . (int) $size . 'px - 24px)))';

			return $v;
		}

		$below = in_array( $position, array( 'tl', 't', 'tr' ), true );

		$v[ $below ? '--tj-tip-bs' : '--tj-tip-be' ] = $gap;
		$v['--tj-tip-oy'] = $below ? '0%' : '100%';

		if ( 'tl' === $position || 'bl' === $position ) {
			$v['--tj-tip-is']  = '0';
			$v['--tj-tip-ox']  = '0%';
			$v['--tj-tip-max'] = 'max(6rem,min(16rem,calc(100vw - ' . $start . ' - 8px)))';
		} elseif ( 'tr' === $position || 'br' === $position ) {
			$v['--tj-tip-ie']  = '0';
			$v['--tj-tip-ox']  = '100%';
			$v['--tj-tip-max'] = 'max(6rem,min(16rem,calc(100vw - ' . $end . ' - 8px)))';
		} else {
			// Centred on the control whatever the width of the text: start edge at 50% and shifted back by half of its own width.
			$v['--tj-tip-is'] = '50%';
			$v['--tj-tip-tx'] = '-50%';
		}

		return $v;
	}

	/**
	 * Inset/margin variables. Logical properties are used, so "left" mirrors in RTL languages.
	 * Centred axes use both insets = 0 with auto margins (no transform, no RTL pitfalls).
	 */
	public static function position_vars( $position, $mx, $my ) {
		$sa_top    = 'env(safe-area-inset-top,0px)';
		$sa_bottom = 'env(safe-area-inset-bottom,0px)';
		$sa_left   = 'env(safe-area-inset-left,0px)';
		$sa_right  = 'env(safe-area-inset-right,0px)';

		$v = array(
			'--tj-top'    => 'auto',
			'--tj-bottom' => 'auto',
			'--tj-start'  => 'auto',
			'--tj-end'    => 'auto',
			'--tj-mi'     => '0',
			'--tj-mb'     => '0',
		);

		$top    = 'calc(' . $my . ' + ' . $sa_top . ')';
		$bottom = 'calc(' . $my . ' + ' . $sa_bottom . ')';
		$start  = 'calc(' . $mx . ' + ' . $sa_left . ')';
		$end    = 'calc(' . $mx . ' + ' . $sa_right . ')';

		switch ( $position ) {
			case 'tl':
				$v['--tj-top']   = $top;
				$v['--tj-start'] = $start;
				break;
			case 'tr':
				$v['--tj-top'] = $top;
				$v['--tj-end'] = $end;
				break;
			case 'bl':
				$v['--tj-bottom'] = $bottom;
				$v['--tj-start']  = $start;
				break;
			case 't':
				$v['--tj-top']   = $top;
				$v['--tj-start'] = '0';
				$v['--tj-end']   = '0';
				$v['--tj-mi']    = 'auto';
				break;
			case 'b':
				$v['--tj-bottom'] = $bottom;
				$v['--tj-start']  = '0';
				$v['--tj-end']    = '0';
				$v['--tj-mi']     = 'auto';
				break;
			case 'l':
				$v['--tj-start']  = $start;
				$v['--tj-top']    = '0';
				$v['--tj-bottom'] = '0';
				$v['--tj-mb']     = 'auto';
				break;
			case 'r':
				$v['--tj-end']    = $end;
				$v['--tj-top']    = '0';
				$v['--tj-bottom'] = '0';
				$v['--tj-mb']     = 'auto';
				break;
			default: // 'br'.
				$v['--tj-bottom'] = $bottom;
				$v['--tj-end']    = $end;
		}

		return $v;
	}

	/**
	 * Compact configuration for the front-end script, one entry per device (the script picks one with matchMedia).
	 */
	public static function js_config( array $settings ) {
		$devices = array();

		foreach ( Defaults::DEVICES as $device ) {
			$f = $settings['devices'][ $device ]['fields'];

			$devices[ $device ] = array(
				'on'     => ! empty( $settings['devices'][ $device ]['visible'] ) ? 1 : 0,
				'mode'   => $f['appear_mode'],
				'val'    => (int) $f['appear_value'],
				'hide'   => ! empty( $f['autohide'] ) ? (int) $f['autohide_delay'] * 1000 : 0,
				'speed'  => $f['scroll_speed'],
				'target' => $f['scroll_target'],
				'off'    => (int) $f['target_offset'],
			);
		}

		return array(
			'bp'  => array(
				't' => (int) $settings['breakpoints']['tablet'],
				'm' => (int) $settings['breakpoints']['mobile'],
			),
			'd'   => $devices,
			'sel' => (string) $settings['content_selector'],
		);
	}

	private static function declarations( array $vars ) {
		$out = '';

		foreach ( $vars as $name => $value ) {
			$out .= $name . ':' . $value . ';';
		}

		return $out;
	}

	private static function num( $n ) {
		return rtrim( rtrim( number_format( (float) $n, 2, '.', '' ), '0' ), '.' );
	}

	/**
	 * Hex colour to rgba() with the given alpha; other colour formats are returned untouched.
	 */
	private static function rgba( $color, $alpha ) {
		if ( preg_match( '/^#([0-9a-f]{3,8})$/i', $color, $m ) ) {
			$hex = $m[1];

			if ( strlen( $hex ) <= 4 ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}

			return 'rgba(' . hexdec( substr( $hex, 0, 2 ) ) . ',' . hexdec( substr( $hex, 2, 2 ) ) . ',' . hexdec( substr( $hex, 4, 2 ) ) . ',' . self::num( $alpha ) . ')';
		}

		return $color;
	}
}
