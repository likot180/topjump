<?php
/**
 * Exclusions tab: pages on which the control is NOT displayed.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

use TopJump\Admin\Fields;
use TopJump\Core\I18n;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Fields returns escaped markup.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_Exclusions extends Abstract_Tab {

	public function slug() {
		return 'exclusions';
	}

	public function title() {
		return __( 'Exclusions', 'topjump' );
	}

	/**
	 * Grid of switches.
	 *
	 * @param array $items Target => label.
	 */
	private function grid( array $items ) {
		$html = '<div class="tja-exg">';

		foreach ( $items as $target => $label ) {
			$html .= Fields::toggle( $target, $label );
		}

		return $html . '</div>';
	}

	/**
	 * Grid of switches that toggle membership in a list (post types, roles).
	 *
	 * @param string $target Target of the list.
	 * @param array  $items  Slug => label.
	 */
	private function member_grid( $target, array $items ) {
		$html = '<div class="tja-exg">';

		foreach ( $items as $slug => $label ) {
			$html .= Fields::toggle( $target, $label, '', $slug );
		}

		return $html . '</div>';
	}

	public function render() {
		echo '<p class="tja-note tja-lead">' . esc_html__( 'A switched-on option means: the control is NOT displayed on these pages.', 'topjump' ) . '</p>';

		echo Fields::card_open( __( 'Special pages', 'topjump' ), true );
		echo $this->grid(
			array(
				'@exclusions.home'       => __( 'Home page', 'topjump' ),
				'@exclusions.posts_page' => __( 'Posts page (blog)', 'topjump' ),
				'@exclusions.search'     => __( 'Search results', 'topjump' ),
				'@exclusions.not_found'  => __( '404 error page', 'topjump' ),
			)
		);
		echo Fields::card_close();

		// Post types come from WordPress, so custom types of other plugins show up automatically.
		$types = array();

		$types = I18n::with_core_strings(
			function () {
				$list = array();

				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $object ) {
					$name = $object->labels->name;

					// Names of the built-in types were translated when they were registered, so they are translated again here.
					// (get_post_type_labels() cannot be used: it caches the default labels in the locale of the first call.)
					if ( 'post' === $slug ) {
						$name = _x( 'Posts', 'post type general name' ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch, WordPress.WP.I18n.MissingArgDomain -- WordPress core string.
					} elseif ( 'page' === $slug ) {
						$name = _x( 'Pages', 'post type general name' ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch, WordPress.WP.I18n.MissingArgDomain -- WordPress core string.
					} elseif ( 'attachment' === $slug ) {
						$name = _x( 'Media', 'post type general name' ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch, WordPress.WP.I18n.MissingArgDomain -- WordPress core string.
					}

					$list[ $slug ] = $name;
				}

				return $list;
			}
		);

		asort( $types, SORT_NATURAL | SORT_FLAG_CASE );

		echo Fields::card_open( __( 'Content types', 'topjump' ), true );
		echo $this->member_grid( '@exclusions.post_types', $types );
		echo Fields::card_close();

		echo Fields::card_open( __( 'Archives and taxonomies', 'topjump' ), true );
		echo $this->grid(
			array(
				'@exclusions.archives'   => __( 'All archives', 'topjump' ),
				'@exclusions.categories' => __( 'Categories', 'topjump' ),
				'@exclusions.tags'       => __( 'Tags', 'topjump' ),
				'@exclusions.authors'    => __( 'Authors', 'topjump' ),
			)
		);
		echo Fields::card_close();

		echo Fields::card_open( __( 'Selected addresses', 'topjump' ), true );
		echo Fields::row( __( 'ID list', 'topjump' ), __( 'posts and pages, comma separated', 'topjump' ), Fields::text( '@exclusions.ids', '12, 34, 56', 'tja-wide' ), array(), '', 'tja-exclusions-ids' );
		echo Fields::row( __( 'URL patterns', 'topjump' ), __( 'one per line, * = any string', 'topjump' ), Fields::textarea( '@exclusions.patterns', 3, "/shop/*\n/contact/", 'tja-wide' ), array(), 'data-top="1"', 'tja-exclusions-patterns' );
		echo Fields::card_close();

		$roles = I18n::with_core_strings(
			function () {
				$list = array();

				foreach ( wp_roles()->get_names() as $slug => $name ) {
					$list[ $slug ] = translate_user_role( $name );
				}

				return $list;
			}
		);

		echo Fields::card_open( __( 'Users', 'topjump' ), true );
		echo '<div class="tja-exg">' . Fields::toggle( '@exclusions.logged_in', __( 'Hide for logged-in users', 'topjump' ) ) . '</div>';
		echo '<p class="tja-note">' . esc_html__( 'Hide for roles:', 'topjump' ) . '</p>';
		echo $this->member_grid( '@exclusions.roles', $roles );
		echo Fields::card_close();
	}
}
