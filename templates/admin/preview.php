<?php
/**
 * Live preview: a neutral mock page with the control, driven by assets/js/preview.js.
 *
 * @package TopJump
 */

use TopJump\Admin\Fields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="tja-pvwrap" id="tja-pvwrap">
	<div class="tja-pv">
		<div class="tja-drawerbar" id="tja-drawer" role="button" tabindex="0" aria-expanded="false" aria-controls="tja-pvbody">
			<span><?php esc_html_e( 'Live preview', 'topjump' ); ?></span>
			<span class="tja-note" id="tja-drawer-note"></span>
		</div>
		<div id="tja-pvbody">
			<div class="tja-pvh"><b><?php esc_html_e( 'Preview', 'topjump' ); ?></b><?php echo Fields::device_segment(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Fields. ?></div>
			<div class="tja-dev" id="tja-dev" data-d="desktop">
				<div class="tja-chrome"><span class="tja-url"></span></div>
				<div class="tja-vp">
					<div class="tja-scroller" id="tja-sc" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Page preview', 'topjump' ); ?>">
						<div class="tja-page">
							<div class="m-h"></div>
							<div class="m-main">
								<div class="m-t"></div>
								<div class="m-p"></div><div class="m-p" style="width:80%"></div><div class="m-img"></div><div class="m-p"></div><div class="m-p" style="width:60%"></div>
								<div class="m-t" style="width:30%"></div>
								<div class="m-p"></div><div class="m-p"></div><div class="m-p" style="width:70%"></div><div class="m-img"></div>
								<div class="m-p"></div><div class="m-p" style="width:90%"></div><div class="m-p"></div><div class="m-p" style="width:50%"></div>
								<div class="m-t" style="width:40%"></div>
								<div class="m-p"></div><div class="m-p"></div><div class="m-p"></div><div class="m-p" style="width:65%"></div>
								<div class="m-img"></div><div class="m-p"></div><div class="m-p" style="width:75%"></div>
							</div>
							<div class="m-f"></div>
						</div>
					</div>
					<button type="button" class="topjump tja-pv-btn" id="tja-pvbtn" aria-label="<?php esc_attr_e( 'Back to top', 'topjump' ); ?>"><span class="topjump__icon"></span></button>
				</div>
			</div>
			<p class="tja-note tja-pv-off" id="tja-pv-off" hidden></p>
			<div class="tja-ctl">
				<label for="tja-scr"><?php esc_html_e( 'Scroll:', 'topjump' ); ?></label>
				<input type="range" id="tja-scr" min="0" max="100" value="0" />
				<span class="tja-thr" id="tja-thr"></span>
				<button type="button" class="button" id="tja-play"><span class="tja-play-ic" aria-hidden="true">&#9654;</span> <span class="tja-play-t"><?php esc_html_e( 'Play', 'topjump' ); ?></span></button>
			</div>
			<p class="tja-note"><?php esc_html_e( 'An illustrative preview. The control appears after scrolling past the threshold; clicking it scrolls to the chosen target.', 'topjump' ); ?></p>
		</div>
	</div>
</div>
