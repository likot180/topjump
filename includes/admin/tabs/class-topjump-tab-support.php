<?php
/**
 * Support tab (donation links; shown in the admin only, never on the front end).
 *
 * @package TopJump
 */

namespace TopJump\Admin\Tabs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tab_Support extends Abstract_Tab {

	public function slug() {
		return 'support';
	}

	public function title() {
		return __( 'Support', 'topjump' );
	}

	public function render() {
		?>
		<p class="tja-donation"><?php esc_html_e( 'If you like what I do, please consider a small donation to support further development.', 'topjump' ); ?></p>

		<div class="tja-donation-box">
			<a href="https://buycoffee.to/likoton" target="_blank" rel="noopener noreferrer">
				<img src="<?php echo esc_url( TOPJUMP_URL . 'assets/images/buycoffee.png' ); ?>" alt="<?php esc_attr_e( 'Support the author on buycoffee.to', 'topjump' ); ?>" />
			</a>
			<a href="https://revolut.me/piotr7c5k" target="_blank" rel="noopener noreferrer">
				<img src="<?php echo esc_url( TOPJUMP_URL . 'assets/images/revolut.png' ); ?>" alt="<?php esc_attr_e( 'Support the author via Revolut', 'topjump' ); ?>" />
			</a>
		</div>
		<p class="tja-donation"><?php esc_html_e( 'Thank you!', 'topjump' ); ?></p>
		<?php
	}
}
