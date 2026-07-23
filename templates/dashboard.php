<?php
/**
 * Main optimiser dashboard.
 *
 * @package VelocityOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title       = __( 'Optimisation Dashboard', 'velocity-optimizer' );
$page_description = __( 'A clear view of database clutter, cache status, and safe maintenance actions.', 'velocity-optimizer' );
$active_page      = 'dashboard';
$enabled_count    = count( array_filter( $settings['modules'] ) );
?>
<div class="wrap vo-wrap vo-app" data-vo-theme="light">
	<?php require VELOCITY_OPTIMIZER_PATH . 'templates/app-header.php'; ?>

	<section class="vo-summary-grid" aria-label="<?php esc_attr_e( 'Site optimisation summary', 'velocity-optimizer' ); ?>">
		<article class="vo-summary-card vo-health-card">
			<div class="vo-summary-icon vo-indigo"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'shield' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			<div>
				<span><?php esc_html_e( 'Health score', 'velocity-optimizer' ); ?></span>
				<strong><b data-vo-summary="health_score"><?php echo esc_html( $snapshot['health_score'] ); ?></b><small>/100</small></strong>
				<em data-vo-summary="health_label"><?php echo esc_html( $snapshot['health_label'] ); ?></em>
			</div>
		</article>
		<article class="vo-summary-card">
			<div class="vo-summary-icon vo-amber"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'chart' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			<div>
				<span><?php esc_html_e( 'Cleanup candidates', 'velocity-optimizer' ); ?></span>
				<strong data-vo-summary="total_issues"><?php echo esc_html( number_format_i18n( $snapshot['total_issues'] ) ); ?></strong>
				<em><?php esc_html_e( 'Across safe modules', 'velocity-optimizer' ); ?></em>
			</div>
		</article>
		<article class="vo-summary-card">
			<div class="vo-summary-icon vo-cyan"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'database' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			<div>
				<span><?php esc_html_e( 'Database size', 'velocity-optimizer' ); ?></span>
				<strong data-vo-summary="database_size_label"><?php echo esc_html( $snapshot['database_size_label'] ); ?></strong>
				<em><span data-vo-summary="table_count"><?php echo esc_html( number_format_i18n( $snapshot['table_count'] ) ); ?></span> <?php esc_html_e( 'tables analysed', 'velocity-optimizer' ); ?></em>
			</div>
		</article>
		<article class="vo-summary-card">
			<div class="vo-summary-icon vo-green"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'cache' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			<div>
				<span><?php esc_html_e( 'Cache status', 'velocity-optimizer' ); ?></span>
				<strong data-vo-summary="cache_count"><?php echo esc_html( number_format_i18n( $snapshot['cache_count'] ) ); ?></strong>
				<em><?php echo esc_html( $snapshot['cache_count'] ? __( 'Supported layers detected', 'velocity-optimizer' ) : __( 'No supported layer detected', 'velocity-optimizer' ) ); ?></em>
			</div>
		</article>
	</section>

	<section class="vo-hero-action">
		<div>
			<span class="vo-eyebrow"><?php esc_html_e( 'One-click maintenance', 'velocity-optimizer' ); ?></span>
			<h2><?php esc_html_e( 'Clean enabled database modules', 'velocity-optimizer' ); ?></h2>
			<p><?php esc_html_e( 'Tasks run sequentially so you can see real progress and receive an individual result for every module.', 'velocity-optimizer' ); ?></p>
		</div>
		<button class="vo-button vo-button-primary vo-button-large" id="vo-clean-all" type="button" <?php disabled( 0, $enabled_count ); ?>>
			<?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'check' ), \VelocityOptimizer\Helpers::svg_kses() ); ?>
			<span><?php esc_html_e( 'Clean Everything', 'velocity-optimizer' ); ?></span>
		</button>
	</section>

	<?php if ( ! empty( $settings['backup_reminder'] ) ) : ?>
		<div class="vo-notice vo-notice-warning">
			<?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'warning' ), \VelocityOptimizer\Helpers::svg_kses() ); ?>
			<div><strong><?php esc_html_e( 'Backup reminder', 'velocity-optimizer' ); ?></strong><span><?php esc_html_e( 'Database cleanup is permanent. Confirm that you have a current backup before running it on a production site.', 'velocity-optimizer' ); ?></span></div>
		</div>
	<?php endif; ?>

	<section class="vo-progress-panel" id="vo-progress-panel" hidden>
		<div class="vo-progress-copy">
			<strong id="vo-progress-label"><?php esc_html_e( 'Preparing optimisation…', 'velocity-optimizer' ); ?></strong>
			<span id="vo-progress-percent">0%</span>
		</div>
		<div class="vo-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
			<span id="vo-progress-bar"></span>
		</div>
	</section>

	<section class="vo-result-panel" id="vo-result-panel" hidden>
		<div class="vo-result-icon"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'check' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
		<div>
			<h3><?php esc_html_e( 'Cleanup completed', 'velocity-optimizer' ); ?></h3>
			<p id="vo-result-message"></p>
			<div class="vo-result-stats">
				<span><b id="vo-result-cleaned">0</b> <?php esc_html_e( 'cleaned', 'velocity-optimizer' ); ?></span>
				<span><b id="vo-result-remaining">0</b> <?php esc_html_e( 'remaining', 'velocity-optimizer' ); ?></span>
				<span><b id="vo-result-duration">0 ms</b> <?php esc_html_e( 'execution time', 'velocity-optimizer' ); ?></span>
				<span><b id="vo-result-bytes">0 B</b> <?php esc_html_e( 'estimated data cleared', 'velocity-optimizer' ); ?></span>
			</div>
		</div>
	</section>

	<div class="vo-section-heading">
		<div>
			<span class="vo-eyebrow"><?php esc_html_e( 'Database optimiser', 'velocity-optimizer' ); ?></span>
			<h2><?php esc_html_e( 'Choose an optimisation', 'velocity-optimizer' ); ?></h2>
		</div>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=velocity-optimizer-settings' ) ); ?>"><?php esc_html_e( 'Manage modules', 'velocity-optimizer' ); ?> →</a>
	</div>

	<section class="vo-card-grid" id="vo-optimizer-grid">
		<?php
		foreach ( $modules as $module_key => $module ) {
			$count   = isset( $snapshot['counts'][ $module_key ] ) ? (int) $snapshot['counts'][ $module_key ] : 0;
			$enabled = ! empty( $settings['modules'][ $module_key ] );
			include VELOCITY_OPTIMIZER_PATH . 'templates/optimizer-card.php';
		}
		?>
	</section>

	<section class="vo-two-column">
		<article class="vo-panel vo-cache-panel">
			<div class="vo-panel-header">
				<div>
					<span class="vo-eyebrow"><?php esc_html_e( 'Cache purge', 'velocity-optimizer' ); ?></span>
					<h2><?php esc_html_e( 'Purge Entire Cache', 'velocity-optimizer' ); ?></h2>
				</div>
				<div class="vo-summary-icon vo-green"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'cache' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			</div>
			<p><?php esc_html_e( 'Velocity Optimizer calls the public purge API for every supported cache layer it detects.', 'velocity-optimizer' ); ?></p>
			<div class="vo-chip-row" id="vo-cache-layers">
				<?php if ( ! empty( $snapshot['cache_detected'] ) ) : ?>
					<?php foreach ( $snapshot['cache_detected'] as $layer ) : ?>
						<span class="vo-chip vo-chip-success"><?php echo esc_html( $layer['label'] ); ?></span>
					<?php endforeach; ?>
				<?php else : ?>
					<span class="vo-chip"><?php esc_html_e( 'No supported cache detected', 'velocity-optimizer' ); ?></span>
				<?php endif; ?>
			</div>
			<button class="vo-button vo-button-secondary vo-purge-cache" type="button">
				<?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'cache' ), \VelocityOptimizer\Helpers::svg_kses() ); ?>
				<span><?php esc_html_e( 'Purge Entire Cache', 'velocity-optimizer' ); ?></span>
			</button>
		</article>

		<article class="vo-panel">
			<div class="vo-panel-header">
				<div>
					<span class="vo-eyebrow"><?php esc_html_e( 'Smart recommendations', 'velocity-optimizer' ); ?></span>
					<h2><?php esc_html_e( 'What to review next', 'velocity-optimizer' ); ?></h2>
				</div>
				<div class="vo-summary-icon vo-indigo"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'chart' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			</div>
			<div class="vo-recommendations" id="vo-recommendations">
				<?php foreach ( $snapshot['recommendations'] as $recommendation ) : ?>
					<div class="vo-recommendation vo-level-<?php echo esc_attr( $recommendation['level'] ); ?>">
						<span></span>
						<div><strong><?php echo esc_html( $recommendation['title'] ); ?></strong><p><?php echo esc_html( $recommendation['message'] ); ?></p></div>
					</div>
				<?php endforeach; ?>
			</div>
		</article>
	</section>

	<div class="vo-modal" id="vo-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="vo-modal-title" hidden>
		<div class="vo-modal-backdrop" data-vo-modal-close></div>
		<div class="vo-modal-card">
			<div class="vo-modal-icon"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'warning' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
			<h2 id="vo-modal-title"><?php esc_html_e( 'Confirm database cleanup', 'velocity-optimizer' ); ?></h2>
			<p id="vo-modal-message"><?php esc_html_e( 'Database cleanup is permanent. Create a current database backup before continuing.', 'velocity-optimizer' ); ?></p>
			<label class="vo-confirm-check"><input type="checkbox" id="vo-confirm-backup"> <span><?php esc_html_e( 'I understand this action cannot be undone and I have reviewed my backup.', 'velocity-optimizer' ); ?></span></label>
			<div class="vo-modal-actions">
				<button class="vo-button vo-button-ghost" type="button" data-vo-modal-close><?php esc_html_e( 'Cancel', 'velocity-optimizer' ); ?></button>
				<button class="vo-button vo-button-danger" id="vo-confirm-action" type="button" disabled><?php esc_html_e( 'Continue cleanup', 'velocity-optimizer' ); ?></button>
			</div>
		</div>
	</div>

	<div class="vo-toast-region" aria-live="polite" aria-atomic="true"></div>
</div>

