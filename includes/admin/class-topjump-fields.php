<?php
/**
 * Small helpers that return escaped markup for the settings controls.
 *
 * Every control is bound to the JS state with a "target":
 *  - "size"            => a per-device field (data-field="size"),
 *  - "@exclusions.home" => a global value addressed by a dotted path (data-path="exclusions.home").
 *
 * @package TopJump
 */

namespace TopJump\Admin;

use TopJump\Core\Defaults;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fields {

	/**
	 * Binding attribute of a target.
	 */
	public static function bind( $target ) {
		if ( '@' === substr( $target, 0, 1 ) ) {
			return 'data-path="' . esc_attr( substr( $target, 1 ) ) . '"';
		}

		return 'data-field="' . esc_attr( $target ) . '"';
	}

	private static function id( $target ) {
		return 'tja-' . trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $target ) ), '-' );
	}

	/**
	 * Toggle switch (WordPress 7 style) with an optional label next to it.
	 */
	public static function toggle( $target, $label = '', $extra = '', $member = null ) {
		$id   = self::id( $target . ( null !== $member ? '-' . $member : '' ) );
		$attr = self::bind( $target ) . ( null !== $member ? ' data-member="' . esc_attr( $member ) . '"' : '' );

		$html  = '<span class="tja-swl"><label class="components-form-toggle">';
		$html .= '<input type="checkbox" class="components-form-toggle__input" id="' . esc_attr( $id ) . '" ' . $attr . ' ' . $extra . ' />';
		$html .= '<span class="components-form-toggle__track"></span><span class="components-form-toggle__thumb"></span></label>';

		if ( '' !== $label ) {
			$html .= '<label class="tja-swt" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		}

		return $html . '</span>';
	}

	/**
	 * Slider with its current value and unit. Limits come from the schema unless given.
	 */
	public static function range( $target, $unit = '', $min = null, $max = null, $step = 1, $show_out = true, $unit_attrs = '' ) {
		$schema = Defaults::device_fields();

		if ( null === $min && isset( $schema[ $target ]['min'] ) ) {
			$min = $schema[ $target ]['min'];
			$max = $schema[ $target ]['max'];
		}

		$id = self::id( $target );

		return '<span class="tja-rng"><input type="range" id="' . esc_attr( $id ) . '" ' . self::bind( $target ) . ' min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" step="' . esc_attr( $step ) . '" />'
			. ( $show_out || '' !== $unit || '' !== $unit_attrs ? '<span class="tja-val">' : '' )
			. ( $show_out ? '<b data-out="' . esc_attr( ltrim( $target, '@' ) ) . '"></b>' : '' )
			// $unit_attrs is trusted markup from the tab (e.g. a data attribute): the unit is filled in by JS (mode dependent).
			. ( '' !== $unit || '' !== $unit_attrs ? ' <span class="tja-unit"' . ( '' !== $unit_attrs ? ' ' . $unit_attrs : '' ) . '>' . esc_html( $unit ) . '</span>' : '' )
			. ( $show_out || '' !== $unit || '' !== $unit_attrs ? '</span>' : '' ) . '</span>';
	}

	public static function number( $target, $unit = '', $min = null, $max = null, $step = 1 ) {
		$schema = Defaults::device_fields();

		if ( null === $min && isset( $schema[ $target ]['min'] ) ) {
			$min = $schema[ $target ]['min'];
			$max = $schema[ $target ]['max'];
		}

		$limits = ( null !== $min ? ' min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '"' : '' );

		return '<span class="tja-num"><input type="number" id="' . esc_attr( self::id( $target ) ) . '-n" ' . self::bind( $target ) . $limits . ' step="' . esc_attr( $step ) . '" />'
			. ( '' !== $unit ? ' <span class="tja-unit">' . esc_html( $unit ) . '</span>' : '' ) . '</span>';
	}

	public static function color( $target ) {
		return '<input type="color" id="' . esc_attr( self::id( $target ) ) . '" ' . self::bind( $target ) . ' />';
	}

	/**
	 * @param array $options Value => label.
	 */
	public static function select( $target, array $options, $label_attr = '' ) {
		$html = '<select id="' . esc_attr( self::id( $target ) ) . '" ' . self::bind( $target ) . ' ' . $label_attr . '>';

		foreach ( $options as $value => $label ) {
			$html .= '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
		}

		return $html . '</select>';
	}

	public static function text( $target, $placeholder = '', $class = '', $maxlength = 0 ) {
		return '<input type="text" class="' . esc_attr( $class ) . '" id="' . esc_attr( self::id( $target ) ) . '" ' . self::bind( $target ) . ( $maxlength ? ' maxlength="' . (int) $maxlength . '"' : '' ) . ' placeholder="' . esc_attr( $placeholder ) . '" />';
	}

	public static function textarea( $target, $rows, $placeholder = '', $class = '', $aria_label = '' ) {
		return '<textarea' . ( '' !== $aria_label ? ' aria-label="' . esc_attr( $aria_label ) . '"' : '' ) . ' class="' . esc_attr( $class ) . '" rows="' . (int) $rows . '" id="' . esc_attr( self::id( $target ) ) . '" ' . self::bind( $target ) . ' placeholder="' . esc_attr( $placeholder ) . '" spellcheck="false"></textarea>';
	}

	/**
	 * Group of mutually exclusive buttons (segmented control / grid).
	 *
	 * @param array $options Value => label (plain text) or pre-escaped HTML when $html is true.
	 */
	public static function choice( $target, array $options, $class = 'tja-seg', $label = '', $html = false ) {
		$out = '<div class="' . esc_attr( $class ) . ' tja-choice" role="radiogroup" aria-label="' . esc_attr( $label ) . '" ' . self::bind( $target ) . '>';

		foreach ( $options as $value => $content ) {
			$out .= '<button type="button" role="radio" aria-checked="false" data-value="' . esc_attr( $value ) . '">' . ( $html ? $content : esc_html( $content ) ) . '</button>';
		}

		return $out . '</div>';
	}

	/**
	 * Settings row. For per-device rows pass the field keys: the row then gets the "overridden" badge.
	 *
	 * @param string   $label    Label.
	 * @param string   $hint     Small explanation under the label.
	 * @param string   $control  Escaped HTML of the control(s).
	 * @param string[] $keys     Device field keys shown in this row.
	 * @param string   $attrs    Extra attributes (data-show-if, data-dis-if ...).
	 * @param string   $for      ID of the control the label belongs to.
	 */
	public static function row( $label, $hint, $control, array $keys = array(), $attrs = '', $for = '' ) {
		static $counter = 0;

		$label_id = 'tja-rl-' . ( ++$counter );
		$control  = self::name_controls( $control, $label_id, $for );

		$html  = '<div class="tja-row' . ( $keys ? ' tja-dev-row' : '' ) . '"' . ( $keys ? ' data-keys="' . esc_attr( implode( ' ', $keys ) ) . '"' : '' ) . ' ' . $attrs . '>';
		$html .= '<div class="tja-l">' . ( '' !== $for ? '<label id="' . esc_attr( $label_id ) . '" for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>' : '<span class="tja-lt" id="' . esc_attr( $label_id ) . '">' . esc_html( $label ) . '</span>' );

		if ( '' !== $hint ) {
			$html .= '<small>' . esc_html( $hint ) . '</small>';
		}

		$html .= '</div><div class="tja-c">' . $control;

		if ( $keys ) {
			$html .= '<span class="tja-ov" hidden><span class="tja-ov-b">' . esc_html__( 'overridden', 'topjump' ) . '</span> '
				. '<button type="button" class="tja-link tja-ov-reset">' . esc_html__( 'restore from PC', 'topjump' ) . '</button></span>';
		}

		return $html . '</div></div>';
	}

	/**
	 * Give every control of a row an accessible name (accessibility only, no visual change).
	 * A single control is named by the row label; in rows with several controls each one also gets a short
	 * own name (Value, Unit, Color, X, Y ...) and is labelled by "row label + own name".
	 *
	 * @param string $control  Escaped control markup of the row.
	 * @param string $label_id ID of the row label element.
	 * @param string $for      ID of the control already named by <label for>.
	 */
	private static function name_controls( $control, $label_id, $for ) {
		$pattern = '/<(?:input|select|textarea)\b[^>]*>/i';

		preg_match_all( $pattern, $control, $found );

		$tags = array_filter(
			$found[0],
			function ( $tag ) {
				return false === strpos( $tag, 'type="hidden"' );
			}
		);
		$count = count( $tags );

		if ( 0 === $count ) {
			return $control;
		}

		$has_number = (bool) preg_match( '/type="number"/', $control );

		return preg_replace_callback(
			$pattern,
			function ( $m ) use ( $count, $label_id, $for, $has_number ) {
				$tag = $m[0];

				if ( false !== strpos( $tag, 'type="hidden"' ) || false !== strpos( $tag, 'aria-label' ) ) {
					return $tag;
				}

				$id = preg_match( '/\sid="([^"]+)"/', $tag, $idm ) ? $idm[1] : '';

				if ( '' !== $for && $id === $for ) {
					return $tag;
				}

				if ( 1 === $count ) {
					$attrs = 'aria-labelledby="' . esc_attr( $label_id ) . '"';
				} elseif ( '' === $id ) {
					return $tag;
				} else {
					$key  = preg_match( '/data-(?:field|path)="([^"]+)"/', $tag, $km ) ? $km[1] : '';
					$type = preg_match( '/type="([^"]+)"/', $tag, $tm ) ? $tm[1] : '';

					if ( 0 === stripos( $tag, '<select' ) ) {
						$kind = ( '_unit' === substr( $key, -5 ) ) ? __( 'Unit', 'topjump' ) : __( 'Style', 'topjump' );
					} elseif ( 'color' === $type ) {
						$kind = __( 'Color', 'topjump' );
					} elseif ( 'checkbox' === $type ) {
						$kind = __( 'Enabled', 'topjump' );
					} elseif ( 'range' === $type ) {
						$kind = $has_number ? __( 'Slider', 'topjump' ) : __( 'Value', 'topjump' );
					} elseif ( 0 !== strpos( $key, 'margin_' ) && preg_match( '/_x$/', $key ) ) {
						$kind = 'X';
					} elseif ( 0 !== strpos( $key, 'margin_' ) && preg_match( '/_y$/', $key ) ) {
						$kind = 'Y';
					} else {
						$kind = __( 'Value', 'topjump' );
					}

					$attrs = 'aria-label="' . esc_attr( $kind ) . '" aria-labelledby="' . esc_attr( $label_id . ' ' . $id ) . '"';
				}

				return preg_replace( '/^<(\w+)/', '<$1 ' . $attrs, $tag, 1 );
			},
			$control
		);
	}

	/**
	 * Opening of a card. Resettable cards get the small "Restore defaults" link next to the title.
	 */
	public static function card_open( $title, $resettable = false ) {
		$html = '<div class="tja-card"' . ( $resettable ? ' data-resettable="1"' : '' ) . '><h3><span class="tja-card-t">' . esc_html( $title ) . '</span>';

		if ( $resettable ) {
			// The accessible name starts with the visible text and adds the card name, so every link is unique.
			/* translators: %s: card (section) name */
			$aria  = sprintf( __( 'Restore defaults: %s', 'topjump' ), $title );
			$html .= '<button type="button" class="tja-link tja-rs" aria-label="' . esc_attr( $aria ) . '">' . esc_html__( 'Restore defaults', 'topjump' ) . '</button>';
		}

		return $html . '</h3><div class="tja-in">';
	}

	public static function card_close() {
		return '</div></div>';
	}

	/**
	 * Device switcher (PC / Tablet / Phone) with monochrome SVG icons (currentColor).
	 */
	public static function device_segment() {
		$svg = 'class="tja-di" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"';

		$icons = array(
			'desktop' => '<svg ' . $svg . '><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>',
			'tablet'  => '<svg ' . $svg . '><rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M11 18.5h2"/></svg>',
			'mobile'  => '<svg ' . $svg . '><rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/></svg>',
		);

		$labels = array(
			'desktop' => __( 'PC', 'topjump' ),
			'tablet'  => __( 'Tablet', 'topjump' ),
			'mobile'  => __( 'Phone', 'topjump' ),
		);

		$out = '<span class="tja-seg tja-devseg" role="radiogroup" aria-label="' . esc_attr__( 'Device', 'topjump' ) . '">';

		foreach ( $icons as $device => $icon ) {
			$out .= '<button type="button" role="radio" aria-checked="false" data-device="' . esc_attr( $device ) . '">' . $icon . esc_html( $labels[ $device ] ) . '</button>';
		}

		return $out . '</span>';
	}

	/**
	 * Bar shown at the top of the device-dependent tabs: device switcher and the "use PC settings" switch.
	 */
	public static function device_bar() {
		$html  = '<div class="tja-devbar">' . self::device_segment();
		$html .= '<span class="tja-inherit-wrap" hidden><label class="tja-swl"><span class="components-form-toggle">'
			. '<input type="checkbox" class="components-form-toggle__input tja-inherit" />'
			. '<span class="components-form-toggle__track"></span><span class="components-form-toggle__thumb"></span></span>'
			. '<span class="tja-swt tja-inherit-label"></span></label></span>';
		$html .= '<span class="tja-note tja-devnote">' . esc_html__( 'Fields marked "overridden" differ from the PC settings.', 'topjump' ) . '</span></div>';

		return $html;
	}
}
