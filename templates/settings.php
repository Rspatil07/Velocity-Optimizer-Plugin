<?php
/**
 * Settings and history screen.
 *
 * @package VelocityOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title       = __( 'Settings & Cleanup History', 'velocity-optimizer' );
$page_description = __( 'Control modules, automation, reports, interface options, and retained maintenance history.', 'velocity-optimizer' );
$active_page      = 'settings';
$export_settings  = wp_nonce_url( admin_url( 'admin-post.php?action=velocity_optimizer_export_settings' ), 'velocity_optimizer_export_settings' );
$export_logs      = wp_nonce_url( admin_url( 'admin-post.php?action=velocity_optimizer_export_logs' ), 'velocity_optimizer_export_logs' );

$next_run_label = $next_run ? sprintf(
	/* translators: %s: formatted date and time of the next scheduled run. */
	__( 'Next scheduled run: %s', 'velocity-optimizer' ),
	wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next_run )
) : '';

$log_count_label = sprintf(
	/* translators: %s: number of retained cleanup history entries. */
	_n( '%s retained entry', '%s retained entries', $log_count, 'velocity-optimizer' ),
	number_format_i18n( $log_count )
);
?>
<div class="wrap vo-wrap vo-app" data-vo-theme="light">
	<?php require VELOCITY_OPTIMIZER_PATH . 'templates/app-header.php'; ?>

	<form id="vo-settings-form" class="vo-settings-layout">
		<div class="vo-settings-main">
			<section class="vo-panel">
				<div class="vo-panel-header">
					<div><span class="vo-eyebrow"><?php esc_html_e( 'Optimisation modules', 'velocity-optimizer' ); ?></span><h2><?php esc_html_e( 'Choose what can be cleaned', 'velocity-optimizer' ); ?></h2></div>
					<div class="vo-summary-icon vo-indigo"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'settings' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
				</div>
				<p class="vo-section-copy"><?php esc_html_e( 'Disabled modules are hidden from one-click cleanup and scheduled runs.', 'velocity-optimizer' ); ?></p>
				<div class="vo-toggle-list">
					<?php foreach ( $modules as $key => $module ) : ?>
						<label class="vo-toggle-row">
							<span class="vo-toggle-icon"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( $module['icon'] ), \VelocityOptimizer\Helpers::svg_kses() ); ?></span>
							<span class="vo-toggle-copy"><strong><?php echo esc_html( $module['label'] ); ?></strong><small><?php echo esc_html( $module['description'] ); ?></small></span>
							<span class="vo-switch"><input type="checkbox" name="settings[modules][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $settings['modules'][ $key ] ) ); ?>><i></i></span>
						</label>
					<?php endforeach; ?>
				</div>
			</section>

			<section class="vo-panel">
				<div class="vo-panel-header">
					<div><span class="vo-eyebrow"><?php esc_html_e( 'Automation', 'velocity-optimizer' ); ?></span><h2><?php esc_html_e( 'Scheduled maintenance', 'velocity-optimizer' ); ?></h2></div>
					<div class="vo-summary-icon vo-cyan"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'clock' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
				</div>
				<label class="vo-setting-row">
					<span><strong><?php esc_html_e( 'Enable automatic cleanup', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Runs enabled safe modules through WP-Cron.', 'velocity-optimizer' ); ?></small></span>
					<span class="vo-switch"><input type="checkbox" name="settings[schedule_enabled]" value="1" <?php checked( ! empty( $settings['schedule_enabled'] ) ); ?>><i></i></span>
				</label>
				<label class="vo-field-row">
					<span><strong><?php esc_html_e( 'Frequency', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'WP-Cron runs when the site receives traffic.', 'velocity-optimizer' ); ?></small></span>
					<select name="settings[schedule_frequency]">
						<option value="daily" <?php selected( $settings['schedule_frequency'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'velocity-optimizer' ); ?></option>
						<option value="weekly" <?php selected( $settings['schedule_frequency'], 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'velocity-optimizer' ); ?></option>
						<option value="velocity_optimizer_monthly" <?php selected( $settings['schedule_frequency'], 'velocity_optimizer_monthly' ); ?>><?php esc_html_e( 'Monthly (30 days)', 'velocity-optimizer' ); ?></option>
					</select>
				</label>
				<label class="vo-setting-row vo-setting-warning">
					<span><strong><?php esc_html_e( 'Include aggressive modules', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Also deletes active transients and optimises tables. Run during low traffic.', 'velocity-optimizer' ); ?></small></span>
					<span class="vo-switch"><input type="checkbox" name="settings[aggressive_scheduled_cleanup]" value="1" <?php checked( ! empty( $settings['aggressive_scheduled_cleanup'] ) ); ?>><i></i></span>
				</label>
				<label class="vo-setting-row">
					<span><strong><?php esc_html_e( 'Automatic cache purge', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Purge detected caches once after a manual or scheduled cleanup.', 'velocity-optimizer' ); ?></small></span>
					<span class="vo-switch"><input type="checkbox" name="settings[auto_cache_purge]" value="1" <?php checked( ! empty( $settings['auto_cache_purge'] ) ); ?>><i></i></span>
				</label>
				<label class="vo-setting-row">
					<span><strong><?php esc_html_e( 'Email scheduled report', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Sends a short result summary after scheduled maintenance.', 'velocity-optimizer' ); ?></small></span>
					<span class="vo-switch"><input type="checkbox" name="settings[email_report]" value="1" <?php checked( ! empty( $settings['email_report'] ) ); ?>><i></i></span>
				</label>
				<label class="vo-field-row">
					<span><strong><?php esc_html_e( 'Report recipient', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'A valid site administrator email address.', 'velocity-optimizer' ); ?></small></span>
					<input type="email" name="settings[email_recipient]" value="<?php echo esc_attr( $settings['email_recipient'] ); ?>">
				</label>
				<?php if ( $next_run ) : ?>
					<p class="vo-next-run"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'clock' ), \VelocityOptimizer\Helpers::svg_kses() ); ?> <?php echo esc_html( $next_run_label ); ?></p>
				<?php endif; ?>
			</section>

			<section class="vo-panel">
				<div class="vo-panel-header">
					<div><span class="vo-eyebrow"><?php esc_html_e( 'Interface & data', 'velocity-optimizer' ); ?></span><h2><?php esc_html_e( 'Experience and retention', 'velocity-optimizer' ); ?></h2></div>
					<div class="vo-summary-icon vo-amber"><?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'settings' ), \VelocityOptimizer\Helpers::svg_kses() ); ?></div>
				</div>
				<label class="vo-setting-row"><span><strong><?php esc_html_e( 'Admin toolbar button', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Show the instant Purge Entire Cache action in the top bar.', 'velocity-optimizer' ); ?></small></span><span class="vo-switch"><input type="checkbox" name="settings[toolbar_enabled]" value="1" <?php checked( ! empty( $settings['toolbar_enabled'] ) ); ?>><i></i></span></label>
				<label class="vo-setting-row"><span><strong><?php esc_html_e( 'WordPress dashboard widget', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Show the health score on the main Dashboard screen.', 'velocity-optimizer' ); ?></small></span><span class="vo-switch"><input type="checkbox" name="settings[dashboard_widget]" value="1" <?php checked( ! empty( $settings['dashboard_widget'] ) ); ?>><i></i></span></label>
				<label class="vo-setting-row"><span><strong><?php esc_html_e( 'Backup confirmation', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Require an acknowledgement before manual database cleanup.', 'velocity-optimizer' ); ?></small></span><span class="vo-switch"><input type="checkbox" name="settings[backup_reminder]" value="1" <?php checked( ! empty( $settings['backup_reminder'] ) ); ?>><i></i></span></label>
				<label class="vo-field-row"><span><strong><?php esc_html_e( 'History retention', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Keep logs from 7 to 3650 days.', 'velocity-optimizer' ); ?></small></span><input type="number" min="7" max="3650" name="settings[log_retention_days]" value="<?php echo esc_attr( $settings['log_retention_days'] ); ?>"></label>
				<label class="vo-setting-row vo-setting-warning"><span><strong><?php esc_html_e( 'Delete plugin data on uninstall', 'velocity-optimizer' ); ?></strong><small><?php esc_html_e( 'Permanently drops history and settings when the plugin is deleted.', 'velocity-optimizer' ); ?></small></span><span class="vo-switch"><input type="checkbox" name="settings[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_data_on_uninstall'] ) ); ?>><i></i></span></label>
			</section>
		</div>

		<aside class="vo-settings-sidebar">
			<section class="vo-panel vo-sticky-panel">
				<h2><?php esc_html_e( 'Save changes', 'velocity-optimizer' ); ?></h2>
				<p><?php esc_html_e( 'Settings are validated on the server before they are stored.', 'velocity-optimizer' ); ?></p>
				<button class="vo-button vo-button-primary vo-button-full" type="submit"><?php esc_html_e( 'Save Settings', 'velocity-optimizer' ); ?></button>
				<button class="vo-button vo-button-ghost vo-button-full" id="vo-reset-settings" type="button"><?php esc_html_e( 'Reset Defaults', 'velocity-optimizer' ); ?></button>
			</section>

			<section class="vo-panel">
				<h2><?php esc_html_e( 'Import / Export', 'velocity-optimizer' ); ?></h2>
				<p><?php esc_html_e( 'Move validated settings between Velocity Optimizer installations.', 'velocity-optimizer' ); ?></p>
				<a class="vo-button vo-button-secondary vo-button-full" href="<?php echo esc_url( $export_settings ); ?>"><?php esc_html_e( 'Export Settings JSON', 'velocity-optimizer' ); ?></a>
				<label class="vo-import-label" for="vo-import-payload"><?php esc_html_e( 'Paste exported JSON', 'velocity-optimizer' ); ?></label>
				<textarea id="vo-import-payload" rows="6" spellcheck="false"></textarea>
				<button class="vo-button vo-button-ghost vo-button-full" id="vo-import-settings" type="button"><?php esc_html_e( 'Import Settings', 'velocity-optimizer' ); ?></button>
			</section>
		</aside>
	</form>

	<section class="vo-panel vo-history-panel">
		<div class="vo-panel-header vo-history-header">
			<div><span class="vo-eyebrow"><?php esc_html_e( 'Audit trail', 'velocity-optimizer' ); ?></span><h2><?php esc_html_e( 'Cleanup history', 'velocity-optimizer' ); ?></h2><p><?php echo esc_html( $log_count_label ); ?></p></div>
			<div class="vo-header-actions">
				<a class="vo-button vo-button-secondary" href="<?php echo esc_url( $export_logs ); ?>"><?php esc_html_e( 'Export CSV', 'velocity-optimizer' ); ?></a>
				<button class="vo-button vo-button-ghost" id="vo-clear-logs" type="button" <?php disabled( 0, $log_count ); ?>><?php esc_html_e( 'Clear History', 'velocity-optimizer' ); ?></button>
			</div>
		</div>
		<div class="vo-table-wrap">
			<table class="vo-table">
				<thead><tr><th><?php esc_html_e( 'Date & time', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'User', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Action', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Removed', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Estimated data', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Duration', 'velocity-optimizer' ); ?></th><th><?php esc_html_e( 'Status', 'velocity-optimizer' ); ?></th></tr></thead>
				<tbody id="vo-history-body">
					<?php if ( empty( $logs ) ) : ?>
						<tr class="vo-empty-row"><td colspan="7"><?php esc_html_e( 'No cleanup history yet.', 'velocity-optimizer' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $logs as $log ) : ?>
							<tr>
								<td><?php echo esc_html( get_date_from_gmt( $log['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td>
								<td><?php echo esc_html( $log['display_name'] ? $log['display_name'] : __( 'System', 'velocity-optimizer' ) ); ?><small><?php echo esc_html( ucfirst( $log['source'] ) ); ?></small></td>
								<td><code><?php echo esc_html( $log['action_name'] ); ?></code></td>
								<td><?php echo esc_html( number_format_i18n( $log['records_removed'] ) ); ?></td>
								<td><?php echo esc_html( \VelocityOptimizer\Helpers::format_bytes( $log['estimated_bytes'] ) ); ?></td>
								<td><?php echo esc_html( \VelocityOptimizer\Helpers::format_duration( $log['duration_ms'] ) ); ?></td>
								<td><span class="vo-status is-<?php echo esc_attr( $log['status'] ); ?>"><?php echo esc_html( ucfirst( $log['status'] ) ); ?></span></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>

	<div class="vo-toast-region" aria-live="polite" aria-atomic="true"></div>
</div>

