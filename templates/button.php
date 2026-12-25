<?php
/**
 * The front-end control. Hidden and inert until the script decides to show it.
 *
 * @var array $view Prepared by TopJump\Frontend\Frontend::view().
 *
 * @package TopJump
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$topjump_icons  = $view['icons_html']; // Built from plugin files / wp_get_attachment_image(), already safe.
$topjump_config = wp_json_encode( $view['config'] );
?>
<button type="button" id="topjump" class="topjump<?php echo 'expand' === $view['label_mode'] ? ' topjump--expand' : ''; ?>" aria-label="<?php esc_attr_e( 'Back to top', 'topjump' ); ?>" data-topjump="<?php echo esc_attr( $topjump_config ); ?>" hidden inert><?php echo $topjump_icons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php if ( is_string( $view['tip'] ) && 'expand' === $view['label_mode'] ) : ?><span class="topjump__lbl" aria-hidden="true"><span class="topjump__lbl-t"><?php echo esc_html( $view['tip'] ); ?></span></span><?php elseif ( is_string( $view['tip'] ) ) : ?><span class="topjump__tip" aria-hidden="true"><?php echo esc_html( $view['tip'] ); ?></span><?php endif; ?></button>
