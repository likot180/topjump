<?php
/**
 * Translations: a language chosen in the plugin overrides the WordPress locale for this plugin only.
 *
 * @package TopJump
 */

namespace TopJump\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I18n {

	const DOMAIN = 'topjump';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'load' ), 1 );
	}

	/**
	 * Interface languages shipped with the plugin (locale => native name); only those with a compiled .mo.
	 */
	public static function available_languages() {
		$names = array(
			'pl_PL' => 'Polski',
			'en_US' => 'English (US)',
			'de_DE' => 'Deutsch',
			'cs_CZ' => 'Čeština',
			'sk_SK' => 'Slovenčina',
			'fr_FR' => 'Français',
			'es_ES' => 'Español',
			'it_IT' => 'Italiano',
			'pt_PT' => 'Português',
			'hu_HU' => 'Magyar',
		);

		foreach ( array_keys( $names ) as $locale ) {
			if ( ! file_exists( TOPJUMP_DIR . 'languages/' . self::DOMAIN . '-' . $locale . '.mo' ) ) {
				unset( $names[ $locale ] );
			}
		}

		return $names;
	}

	/**
	 * The language chosen in the settings, or '' for "System default" (follow the WordPress locale).
	 */
	public static function selected_language() {
		$stored   = get_option( Settings::OPTION, array() );
		$language = ( is_array( $stored ) && isset( $stored['language'] ) ) ? (string) $stored['language'] : '';

		return isset( self::available_languages()[ $language ] ) ? $language : '';
	}

	/**
	 * Run a callback with the WordPress core strings ("default" domain: post type names, user roles ...) in the
	 * language chosen in the plugin. The core catalogues (wp-content/languages/{locale}.mo and admin-{locale}.mo) are
	 * used when installed; for en_US the original English strings are used. Without a chosen language, or when no
	 * core catalogue is installed for it, the callback simply runs with the current WordPress translations.
	 * The previous state of the domain is always restored afterwards.
	 *
	 * @param callable $callback Code that reads core translations.
	 * @return mixed Result of the callback.
	 */
	public static function with_core_strings( $callback ) {
		$selected = self::selected_language();
		$core     = null;

		if ( '' !== $selected && $selected !== determine_locale() ) {
			$core = self::core_catalogue( $selected );
		}

		if ( null === $core ) {
			return call_user_func( $callback );
		}

		$had = isset( $GLOBALS['l10n']['default'] );
		$old = $had ? $GLOBALS['l10n']['default'] : null;

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- swapped only while the callback runs, then restored.
		$GLOBALS['l10n']['default'] = $core;

		try {
			return call_user_func( $callback );
		} finally {
			if ( $had ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restoring the original state.
				$GLOBALS['l10n']['default'] = $old;
			} else {
				unset( $GLOBALS['l10n']['default'] );
			}
		}
	}

	/**
	 * Core catalogue of a locale, an empty one for en_US, or null when none is installed.
	 */
	private static function core_catalogue( $locale ) {
		require_once ABSPATH . WPINC . '/pomo/mo.php';

		$mo = new \MO();

		if ( 'en_US' === $locale ) {
			return $mo;
		}

		$found = false;

		foreach ( array( $locale . '.mo', 'admin-' . $locale . '.mo' ) as $file ) {
			$path = WP_LANG_DIR . '/' . $file;
			$part = new \MO();

			if ( is_readable( $path ) && $part->import_from_file( $path ) ) {
				$mo->merge_with( $part );
				$found = true;
			}
		}

		return $found ? $mo : null;
	}

	/**
	 * Load the text domain. The catalogue is imported directly: since WordPress 6.5 translations are looked up
	 * by the current WordPress locale, so load_plugin_textdomain() with another locale would never be used.
	 */
	public static function load() {
		$selected = self::selected_language();

		if ( '' !== $selected ) {
			require_once ABSPATH . WPINC . '/pomo/mo.php';

			$mo = new \MO();

			if ( $mo->import_from_file( TOPJUMP_DIR . 'languages/' . self::DOMAIN . '-' . $selected . '.mo' ) ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- registering the plugin's own text domain.
				$GLOBALS['l10n'][ self::DOMAIN ] = $mo;
				return;
			}
		}

		// phpcs:ignore WordPress.WP.DeprecatedFunctions.load_plugin_textdomainFound, PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
		load_plugin_textdomain( self::DOMAIN, false, dirname( plugin_basename( TOPJUMP_FILE ) ) . '/languages' );
	}
}
