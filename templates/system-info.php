<?php
/**
 * System and database information screen.
 *
 * @package VelocityOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title       = __( 'System Information', 'velocity-optimizer' );
$page_description = __( 'A read-only technical overview for maintenance planning and support diagnostics.', 'velocity-optimizer' );
$active_page      = 'system';
$copy_lines       = array();

foreach ( $system_info as $label => $value ) {
	$copy_lines[] = $label . ': ' . $value;
}

$copy_lines[] = __( 'Detected cache layers', 'velocity-optimizer' ) . ': ' . ( $cache_layers ? implode( ', ', wp_list_pluck( $cache_layers, 'label' ) ) : __( 'None', 'velocity-optimizer' ) );

$table_count_label = sprintf(
	/* translators: %s: number of database tables analysed. */
	_n( '%s table analysed', '%s tables analysed', count( $tables ), 'velocity-optimizer' ),
	number_format_i18n( count( $tables ) )
);
?>
<div class="wrap vo-wrap vo-app" data-vo-theme="light">
	<?php require VELOCITY_OPTIMIZER_PATH . 'templates/app-header.php'; ?>

	<section class="vo-two-column vo-system-grid">
		<article class="vo-panel">
			<div class="vo-panel-header">
				<div><span class="vo-eyebrow"><?php esc_html_e( 'Environment', 'velocity-optimizer' ); ?></span><h2><?php esc_html_e( 'Runtime details', 'velocity-optimizer' ); ?></h2></div>
				<div class="vo-summary-icon vo-indigo"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'settings' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			</div>
			<dl class="vo-definition-list">
				<?php foreach ( $system_info as $label => $value ) : ?>
					<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
			<textarea id="vo-system-copy-source" hidden><?php echo esc_textarea( implode( "\n", $copy_lines ) ); ?></textarea>
			<button class="vo-button vo-button-secondary" id="vo-copy-system-info" type="button"><?php esc_html_e( 'Copy System Information', 'velocity-optimizer' ); ?></button>
		</article>

		<article class="vo-panel">
			<div class="vo-panel-header">
				<div><span class="vo-eyebrow"><?php esc_html_e( 'Cache detection', 'velocity-optimizer' ); ?></span><h2><?php esc_html_e( 'Available purge layers', 'velocity-optimizer' ); ?></h2></div>
				<div class="vo-summary-icon vo-green"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'cache' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			</div>
			<?php if ( $cache_layers ) : ?>
				<div class="vo-detected-list">
					<?php foreach ( $cache_layers as $layer ) : ?>
						<div><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'check' ), \VelocityOptimizer\Helpers::svg_kses() ); ?><span><strong><?php echo esc_html( $layer['label'] ); ?></strong><small><?php esc_html_e( 'Public purge API detected', 'velocity-optimizer' ); ?></small></span></div>
					<?php endforeach; ?>
				</div>
				<button class="vo-button vo-button-primary vo-purge-cache" type="button"><?php esc_html_e( 'Purge Entire Cache', 'velocity-optimizer' ); ?></button>
			<?php else : ?>
				<div class="vo-empty-state"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'cache' ), \VelocityOptimizer\Helpers::svg_kses() ); ?><h3><?php esc_html_e( 'No supported cache detected', 'velocity-optimizer' ); ?></h3><p><?php esc_html_e( 'The purge control will activate automatically when a supported cache plugin or persistent object cache is available.', 'velocity-optimizer' ); ?></p></div>
			<?php endif; ?>
		</article>
	</section>

	<section class="vo-panel vo-history-panel">
		<div class="vo-panel-header">
			<div><span class="vo-eyebrow"><?php esc_html_e( 'Database analyser', 'velocity-optimizer' ); ?></span><h2><?php esc_html_e( 'Current-site table sizes', 'velocity-optimizer' ); ?></h2><p><?php echo esc_html( $table_count_label ); ?></p></div>
			<div class="vo-summary-icon vo-cyan"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'database' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
		</div>
		<div class="vo-table-wrap">
			<table class="vo-table">
				<thead><tr><th><?php esc_html_e( 'Table', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Engine', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Rows', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Data', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Indexes', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Overhead', 'velocity-optimizer' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $tables as $table ) : ?>
						<tr><td><code><?php echo esc_html( $table['name'] ); ?></code></td><td><?php echo esc_html( $table['engine'] ? $table['engine'] : '—' ); ?></td><td><?php echo esc_html( number_format_i18n( $table['rows'] ) ); ?></td><td><?php echo esc_html( \VelocityOptimizer\Helpers::format_bytes( $table['data_bytes'] ) ); ?></td><td><?php echo esc_html( \VelocityOptimizer\Helpers::format_bytes( $table['index_bytes'] ) ); ?></td><td><span class="<?php echo $table['overhead_bytes'] > 0 ? 'vo-text-warning' : ''; ?>"><?php echo esc_html( \VelocityOptimizer\Helpers::format_bytes( $table['overhead_bytes'] ) ); ?></span></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<div class="vo-toast-region" aria-live="polite" aria-atomic="true"></div>
</div>

