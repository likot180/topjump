<?php
/**
 * Decides whether the control is printed on the current front-end request (exclusion rules).
 *
 * @package TopJump
 */

namespace TopJump\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Visibility {

	/**
	 * Must be called when the main query is known (the `wp` action or later).
	 *
	 * @param array $settings Resolved settings.
	 */
	public static function should_display( array $settings ) {
		if ( empty( $settings['enabled'] ) ) {
			return false;
		}

		if ( is_feed() || is_embed() || is_robots() || is_trackback() || is_customize_preview() ) {
			return false;
		}

		return ! self::is_excluded( $settings['exclusions'] );
	}

	/**
	 * Whether any exclusion rule matches the current request.
	 */
	public static function is_excluded( array $rules ) {
		if ( ! empty( $rules['home'] ) && is_front_page() ) {
			return true;
		}

		if ( ! empty( $rules['posts_page'] ) && is_home() ) {
			return true;
		}

		if ( ! empty( $rules['search'] ) && is_search() ) {
			return true;
		}

		if ( ! empty( $rules['not_found'] ) && is_404() ) {
			return true;
		}

		if ( ! empty( $rules['archives'] ) && is_archive() ) {
			return true;
		}

		if ( ! empty( $rules['categories'] ) && is_category() ) {
			return true;
		}

		if ( ! empty( $rules['tags'] ) && is_tag() ) {
			return true;
		}

		if ( ! empty( $rules['authors'] ) && is_author() ) {
			return true;
		}

		if ( ! empty( $rules['post_types'] ) && self::matches_post_type( (array) $rules['post_types'] ) ) {
			return true;
		}

		if ( ! empty( $rules['ids'] ) && self::matches_ids( (string) $rules['ids'] ) ) {
			return true;
		}

		if ( ! empty( $rules['patterns'] ) && self::matches_patterns( (string) $rules['patterns'] ) ) {
			return true;
		}

		return self::user_excluded( $rules );
	}

	/**
	 * Whether a user-related exclusion matches (logged-in users, user roles). These are the only rules that also
	 * apply in wp-admin; the others describe front-end pages.
	 */
	public static function user_excluded( array $rules ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		if ( ! empty( $rules['logged_in'] ) ) {
			return true;
		}

		return ! empty( $rules['roles'] ) && array_intersect( (array) wp_get_current_user()->roles, (array) $rules['roles'] );
	}

	private static function matches_post_type( array $types ) {
		if ( is_singular() ) {
			return in_array( get_post_type(), $types, true );
		}

		return is_post_type_archive( $types );
	}

	private static function matches_ids( $list ) {
		$object = get_queried_object();

		if ( ! ( $object instanceof \WP_Post ) ) {
			return false;
		}

		$ids = array_map( 'intval', preg_split( '/[^0-9]+/', $list ) );

		return in_array( (int) $object->ID, $ids, true );
	}

	/**
	 * Path of the current request relative to the site root, e.g. "/sklep/buty/".
	 */
	private static function request_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only used for pattern matching, never output.
		// Both sides are compared decoded, so a pattern like "/zażółć/" matches /za%C5%BC%C3%B3%C5%82%C4%87/.
		$path = rawurldecode( (string) wp_parse_url( (string) $uri, PHP_URL_PATH ) );
		$base = rtrim( rawurldecode( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ), '/' );

		if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) {
			$path = substr( $path, strlen( $base ) );
		}

		return '' === $path ? '/' : $path;
	}

	/**
	 * URL patterns, one per line; "*" matches any string. Matching is case-insensitive and ignores a trailing slash.
	 */
	private static function matches_patterns( $patterns ) {
		$path       = self::request_path();
		$candidates = array( $path, rtrim( $path, '/' ) . '/', rtrim( $path, '/' ) );

		foreach ( preg_split( '/\r\n|\r|\n/', $patterns ) as $pattern ) {
			$pattern = trim( $pattern );

			if ( '' === $pattern ) {
				continue;
			}

			$body = '#^' . str_replace( '\*', '.*', preg_quote( $pattern, '#' ) ) . '$#i';

			foreach ( $candidates as $candidate ) {
				// The "u" modifier makes the case-insensitive match work for non-ASCII letters (e.g. Ż/ż). With invalid
				// UTF-8 in the pattern or in the path the previous byte-wise behaviour is kept.
				$utf8  = 1 === preg_match( '//u', $pattern . $candidate );
				$found = preg_match( $utf8 ? $body . 'u' : $body, $candidate );

				if ( $found ) {
					return true;
				}
			}
		}

		return false;
	}
}
