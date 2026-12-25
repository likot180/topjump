<?php
/**
 * Own confirmation dialog (native confirm()/alert() are never used).
 *
 * @package TopJump
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="tja-ovl" id="tja-ovl" hidden>
	<div class="tja-dlg" role="alertdialog" aria-modal="true" aria-labelledby="tja-dlg-t" aria-describedby="tja-dlg-d">
		<h2>
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/></svg>
			<span id="tja-dlg-t"></span>
		</h2>
		<p id="tja-dlg-d"></p>
		<p class="tja-note"><?php esc_html_e( 'This cannot be undone.', 'topjump' ); ?></p>
		<div class="tja-acts">
			<button type="button" class="button" id="tja-dlg-cancel"><?php esc_html_e( 'Cancel', 'topjump' ); ?></button>
			<button type="button" class="button tja-danger" id="tja-dlg-ok"><?php esc_html_e( 'Restore defaults', 'topjump' ); ?></button>
		</div>
	</div>
</div>
