<?php
/**
 * Base class of a settings tab.
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Abstract_Tab {

	/**
	 * URL hash and ID suffix, e.g. "position".
	 *
	 * @return string
	 */
	abstract public function slug();

	/**
	 * Translated tab title.
	 *
	 * @return string
	 */
	abstract public function title();

	/**
	 * Print the panel content.
	 */
	abstract public function render();
}
