<?php
/**
 * Plugin Name: TopJump
 * Plugin URI: https://likoton.pl
 * Description: A configurable "back to top" button with separate settings for desktop, tablet and phone, a live preview and autosave.
 * Version: 1.0.0
 * Author: LiKoToN
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0-standalone.html
 * Text Domain: topjump
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires at least: 6.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TOPJUMP_VERSION', '1.0.0' );
define( 'TOPJUMP_DB_VERSION', '2' );
define( 'TOPJUMP_FILE', __FILE__ );
define( 'TOPJUMP_DIR', plugin_dir_path( __FILE__ ) );
define( 'TOPJUMP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Minimal PSR-4 style autoloader (no Composer).
 *
 * TopJump\Admin\Tabs\Tab_General => includes/admin/tabs/class-topjump-tab-general.php
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'TopJump\\';

		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$parts = explode( '\\', substr( $class, strlen( $prefix ) ) );
		$name  = array_pop( $parts );
		$dir   = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file  = TOPJUMP_DIR . 'includes/' . $dir . 'class-topjump-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( '\TopJump\Core\Installer', 'activate' ) );

add_action(
	'plugins_loaded',
	function () {
		\TopJump\Core\I18n::init();
		\TopJump\Admin\Rest::init();
		\TopJump\Admin\Admin_Page::init();
		\TopJump\Admin\Admin_Assets::init();
		\TopJump\Frontend\Frontend::init();
	}
);

// Late on init, so custom post types and roles registered by other plugins already exist when the data is sanitized.
add_action( 'init', array( '\TopJump\Core\Installer', 'maybe_upgrade' ), 9999 );

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$url     = admin_url( 'admin.php?page=topjump' );
		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'topjump' ) . '</a>';

		return $links;
	}
);
