<?php
/**
 * Settings screen.
 *
 * @var \TopJump\Admin\Tabs\Abstract_Tab[] $tabs  Tabs in display order.
 * @var string                              $theme Panel theme: system, light or dark.
 *
 * @package TopJump
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$topjump_first = true;
?>
<div class="wrap tja-wrap">
	<div id="tja-app" class="tja-app<?php echo 'dark' === $theme ? ' is-dark' : ''; ?>" data-theme="<?php echo esc_attr( $theme ); ?>">

		<div class="tja-head">
			<h1>
				<img class="tja-logo" src="<?php echo esc_url( TOPJUMP_URL . 'assets/images/topjump-logo.svg' ); ?>" width="30" height="30" alt="" />
				<?php esc_html_e( 'TopJump', 'topjump' ); ?>
			</h1>
			<div class="tja-tools">
				<span class="tja-save" id="tja-save" role="status" aria-live="polite"><i aria-hidden="true"></i><span id="tja-save-text"><?php esc_html_e( 'Saved', 'topjump' ); ?></span><button type="button" class="tja-link tja-retry" id="tja-retry" hidden><?php esc_html_e( 'Error – retry', 'topjump' ); ?></button></span>
			</div>
		</div>
		<hr class="wp-header-end" />

		<noscript><div class="notice notice-error inline"><p><?php esc_html_e( 'This screen requires JavaScript.', 'topjump' ); ?></p></div></noscript>

		<div class="tja-tabswrap" id="tja-tw">
			<nav class="health-check-tabs-wrapper tja-tabs" id="tja-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings tabs', 'topjump' ); ?>">
				<?php foreach ( $tabs as $topjump_tab ) : ?>
					<a class="health-check-tab tja-tab<?php echo $topjump_first ? ' active' : ''; ?>" role="tab"
						id="tja-tab-<?php echo esc_attr( $topjump_tab->slug() ); ?>"
						href="#<?php echo esc_attr( $topjump_tab->slug() ); ?>"
						aria-controls="tja-panel-<?php echo esc_attr( $topjump_tab->slug() ); ?>"
						aria-selected="<?php echo $topjump_first ? 'true' : 'false'; ?>"
						<?php echo $topjump_first ? 'aria-current="page"' : ''; ?>
						tabindex="<?php echo $topjump_first ? '0' : '-1'; ?>"><?php echo esc_html( $topjump_tab->title() ); ?></a>
					<?php $topjump_first = false; ?>
				<?php endforeach; ?>
			</nav>
		</div>

		<div class="tja-cols">
			<div class="tja-fields">
				<?php $topjump_first = true; ?>
				<?php foreach ( $tabs as $topjump_tab ) : ?>
					<div class="tja-pane" role="tabpanel" id="tja-panel-<?php echo esc_attr( $topjump_tab->slug() ); ?>" aria-labelledby="tja-tab-<?php echo esc_attr( $topjump_tab->slug() ); ?>" data-tab="<?php echo esc_attr( $topjump_tab->slug() ); ?>"<?php echo $topjump_first ? '' : ' hidden'; ?>>
						<?php $topjump_tab->render(); ?>
					</div>
					<?php $topjump_first = false; ?>
				<?php endforeach; ?>
			</div>

			<?php include TOPJUMP_DIR . 'templates/admin/preview.php'; ?>
		</div>

		<?php include TOPJUMP_DIR . 'templates/admin/dialog.php'; ?>
	</div>
</div>
