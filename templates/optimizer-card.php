<?php
/**
 * Optimiser module card.
 *
 * Expected variables: $module_key, $module, $count, $enabled.
 *
 * @package VelocityOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_clean = 0 === $count;
?>
<article class="vo-optimizer-card<?php echo $enabled ? '' : ' is-disabled'; ?>" data-module="<?php echo esc_attr( $module_key ); ?>" data-dangerous="<?php echo ! empty( $module['dangerous'] ) ? '1' : '0'; ?>">
	<div class="vo-card-top">
		<div class="vo-card-icon"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( $module['icon'] ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
		<span class="vo-status <?php echo $enabled ? ( $is_clean ? 'is-clean' : 'is-ready' ) : 'is-disabled'; ?>" data-vo-card-status>
			<?php echo esc_html( $enabled ? ( $is_clean ? __( 'Clean', 'velocity-optimizer' ) : __( 'Ready', 'velocity-optimizer' ) ) : __( 'Disabled', 'velocity-optimizer' ) ); ?>
		</span>
	</div>
	<div class="vo-card-count">
		<strong data-vo-count><?php echo esc_html( number_format_i18n( $count ) ); ?></strong>
		<span><?php esc_html_e( 'total count', 'velocity-optimizer' ); ?></span>
	</div>
	<h3><?php echo esc_html( $module['label'] ); ?></h3>
	<p><?php echo esc_html( $module['description'] ); ?></p>
	<?php if ( ! empty( $module['dangerous'] ) ) : ?>
		<span class="vo-risk-label"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'warning' ), \VelocityOptimizer\Helpers::svg_kses() ); ?> <?php esc_html_e( 'Review warning first', 'velocity-optimizer' ); ?></span>
	<?php endif; ?>
	<button class="vo-button vo-button-card vo-clean-module" type="button" <?php disabled( ! $enabled || $is_clean ); ?>>
		<span><?php esc_html_e( 'Clean', 'velocity-optimizer' ); ?></span>
		<span aria-hidden="true">→</span>
	</button>
</article>

