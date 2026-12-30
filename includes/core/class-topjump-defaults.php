<?php
/**
 * Single source of truth for settings: schema, defaults and presets.
 *
 * @package TopJump
 */

namespace TopJump\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Defaults {

	const DEVICES = array( 'desktop', 'tablet', 'mobile' );

	/**
	 * Schema of the per-device fields. Used by the sanitizer, the admin UI and the CSS builder.
	 *
	 * @return array<string,array>
	 */
	public static function device_fields() {
		static $schema = null;

		if ( null !== $schema ) {
			return $schema;
		}

		$units = array( 'px', '%', 'em', 'rem', 'vw', 'vh' );

		$schema = array(
			// Position and spacing.
			'position'        => array( 'type' => 'enum', 'default' => 'br', 'values' => array( 'tl', 't', 'tr', 'l', 'r', 'bl', 'b', 'br' ) ),
			'margin_x'        => array( 'type' => 'float', 'default' => 24, 'min' => 0, 'max' => 500 ),
			'margin_x_unit'   => array( 'type' => 'enum', 'default' => 'px', 'values' => $units ),
			'margin_y'        => array( 'type' => 'float', 'default' => 24, 'min' => 0, 'max' => 500 ),
			'margin_y_unit'   => array( 'type' => 'enum', 'default' => 'px', 'values' => $units ),
			'margin_linked'   => array( 'type' => 'bool', 'default' => true ),
			// When the control appears.
			'appear_mode'     => array( 'type' => 'enum', 'default' => 'px', 'values' => array( 'always', 'px', 'percent' ) ),
			'appear_value'    => array( 'type' => 'int', 'default' => 300, 'min' => 0, 'max' => 100000 ),
			// Size and shape.
			'size'            => array( 'type' => 'int', 'default' => 48, 'min' => 28, 'max' => 96 ),
			'radius'          => array( 'type' => 'int', 'default' => 50, 'min' => 0, 'max' => 50 ),
			'opacity'         => array( 'type' => 'int', 'default' => 92, 'min' => 10, 'max' => 100 ),
			// Colours.
			'bg_color'        => array( 'type' => 'color', 'default' => '#2271b1' ),
			'gradient'        => array( 'type' => 'bool', 'default' => false ),
			'bg_color2'       => array( 'type' => 'color', 'default' => '#ec4899' ),
			'gradient_angle'  => array( 'type' => 'int', 'default' => 135, 'min' => 0, 'max' => 360 ),
			'icon_color'      => array( 'type' => 'color', 'default' => '#ffffff' ),
			// Border and shadows.
			'border_width'    => array( 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => 8 ),
			'border_style'    => array( 'type' => 'enum', 'default' => 'solid', 'values' => array( 'solid', 'dashed', 'dotted', 'double' ) ),
			'border_color'    => array( 'type' => 'color', 'default' => '#ffffff' ),
			'shadow_color'    => array( 'type' => 'color', 'default' => '#000000' ),
			'shadow_blur'     => array( 'type' => 'int', 'default' => 8, 'min' => 0, 'max' => 60 ),
			'shadow_spread'   => array( 'type' => 'int', 'default' => 0, 'min' => -10, 'max' => 20 ),
			'shadow_x'        => array( 'type' => 'int', 'default' => 0, 'min' => -30, 'max' => 30 ),
			'shadow_y'        => array( 'type' => 'int', 'default' => 2, 'min' => -30, 'max' => 30 ),
			'inner_color'     => array( 'type' => 'color', 'default' => '#000000' ),
			'inner_blur'      => array( 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => 40 ),
			'inner_x'         => array( 'type' => 'int', 'default' => 0, 'min' => -20, 'max' => 20 ),
			'inner_y'         => array( 'type' => 'int', 'default' => 0, 'min' => -20, 'max' => 20 ),
			// Icon.
			'icon'            => array( 'type' => 'enum', 'default' => 'chevron', 'values' => array_merge( Icons::keys(), array( 'custom' ) ) ),
			'icon_attachment' => array( 'type' => 'attachment', 'default' => 0 ),
			// Frame of the icon in percent of the control (the icon keeps its shape and fits in the frame). Replaces the former single icon_size.
			'icon_width'      => array( 'type' => 'int', 'default' => 50, 'min' => 20, 'max' => 90 ),
			'icon_height'     => array( 'type' => 'int', 'default' => 50, 'min' => 20, 'max' => 90 ),
			// Linked: the height follows the width and the icon keeps its shape. Unlinked: the icon is stretched to width x height.
			'icon_linked'     => array( 'type' => 'bool', 'default' => true ),
			'icon_opacity'    => array( 'type' => 'int', 'default' => 100, 'min' => 10, 'max' => 100 ),
			'icon_x'          => array( 'type' => 'int', 'default' => 0, 'min' => -20, 'max' => 20 ),
			'icon_y'          => array( 'type' => 'int', 'default' => 0, 'min' => -20, 'max' => 20 ),
			// Behaviour.
			'anim'            => array( 'type' => 'enum', 'default' => 'slide', 'values' => array( 'none', 'fade', 'slide', 'zoom' ) ),
			'anim_duration'   => array( 'type' => 'int', 'default' => 200, 'min' => 0, 'max' => 2000 ),
			'autohide'        => array( 'type' => 'bool', 'default' => false ),
			'autohide_delay'  => array( 'type' => 'int', 'default' => 3, 'min' => 1, 'max' => 60 ),
			'scroll_speed'    => array( 'type' => 'enum', 'default' => 'smooth', 'values' => array( 'smooth', 'fast', 'short', 'instant' ) ),
			'scroll_target'   => array( 'type' => 'enum', 'default' => 'top', 'values' => array( 'top', 'content', 'prev_block' ) ),
			'target_offset'   => array( 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => 500 ),
			// On hover.
			'hover_bg'        => array( 'type' => 'color', 'default' => '#135e96' ),
			'hover_scale'     => array( 'type' => 'int', 'default' => 108, 'min' => 100, 'max' => 140 ),
			// Enlargement of the icon alone on hover (the control itself is enlarged by hover_scale); limited so the icon stays inside.
			'icon_hover_scale' => array( 'type' => 'int', 'default' => 100, 'min' => 100, 'max' => 200 ),
			// Own icon color on hover (the icon only, not the background or the label text); off = the normal icon color.
			'hover_icon_color' => array( 'type' => 'bool', 'default' => false ),
			'icon_color_hover' => array( 'type' => 'color', 'default' => '#ffffff' ),
			// Own opacity on hover; off = the opacity stays as it is normally.
			'hover_opacity'      => array( 'type' => 'bool', 'default' => false ),
			'opacity_hover'      => array( 'type' => 'int', 'default' => 100, 'min' => 10, 'max' => 100 ),
			'icon_opacity_hover' => array( 'type' => 'int', 'default' => 100, 'min' => 10, 'max' => 100 ),
		);

		return $schema;
	}

	/**
	 * Default value of every device field (key => value).
	 */
	public static function device_defaults() {
		$out = array();

		foreach ( self::device_fields() as $key => $def ) {
			$out[ $key ] = $def['default'];
		}

		return $out;
	}

	/** Values of the global "label on hover" option: nothing, a tooltip, or the control expanding to show the text. */
	const HOVER_LABELS = array( 'none', 'tooltip', 'expand' );

	/**
	 * Complete default settings.
	 */
	public static function all() {
		return array(
			'enabled'          => true,
			'admin_theme'      => 'system',
			'language'         => '',
			'show_in_admin'    => false,
			'tablet_enabled'   => false,
			'script_strategy'  => 'defer',
			'content_selector' => 'main, #content, .entry-content',
			'custom_css'       => '',
			'hover_label'      => 'none',
			'tooltip_text'     => '',
			'breakpoints'      => array(
				'tablet' => 1024,
				'mobile' => 768,
			),
			'exclusions'       => array(
				'home'       => false,
				'posts_page' => false,
				'search'     => false,
				'not_found'  => false,
				'archives'   => false,
				'categories' => false,
				'tags'       => false,
				'authors'    => false,
				'logged_in'  => false,
				'post_types' => array(),
				'roles'      => array(),
				'ids'        => '',
				'patterns'   => '',
			),
			'devices'          => array(
				'desktop' => array(
					'visible' => true,
					'fields'  => self::device_defaults(),
				),
				'tablet'  => array(
					'visible' => true,
					'inherit' => true,
					'fields'  => array(),
				),
				'mobile'  => array(
					'visible' => true,
					'inherit' => true,
					'fields'  => array(),
				),
			),
		);
	}

	/**
	 * Appearance presets: a subset of device fields applied in one click.
	 */
	public static function presets() {
		$base = array(
			'gradient'       => false,
			'gradient_angle' => 135,
			'border_width'   => 0,
			'border_color'   => '#ffffff',
			'shadow_color'   => '#000000',
			'shadow_blur'    => 8,
			'shadow_spread'  => 0,
			'shadow_x'       => 0,
			'shadow_y'       => 2,
			'inner_blur'     => 0,
		);

		return array(
			'classic'  => array_merge( $base, array( 'bg_color' => '#2271b1', 'radius' => 50, 'icon_color' => '#ffffff', 'hover_bg' => '#135e96' ) ),
			'minimal'  => array_merge( $base, array( 'bg_color' => '#ffffff', 'radius' => 12, 'icon_color' => '#2271b1', 'border_width' => 1, 'border_color' => '#2271b1', 'hover_bg' => '#f0f6fc', 'shadow_blur' => 0, 'shadow_y' => 0 ) ),
			'pill'     => array_merge( $base, array( 'bg_color' => '#1d2327', 'radius' => 50, 'icon_color' => '#ffffff', 'hover_bg' => '#3c434a' ) ),
			'contrast' => array_merge( $base, array( 'bg_color' => '#000000', 'radius' => 6, 'icon_color' => '#ffd400', 'hover_bg' => '#1d2327' ) ),
			'gradient' => array_merge( $base, array( 'bg_color' => '#7c3aed', 'bg_color2' => '#ec4899', 'gradient' => true, 'radius' => 50, 'icon_color' => '#ffffff', 'hover_bg' => '#6d28d9' ) ),
		);
	}
}
