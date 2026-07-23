<?php
/**
 * Velocity Optimizer uninstall routine.
 *
 * Data is removed only when the user enabled "Delete plugin data on uninstall".
 * Operational locks, transients, and scheduled events are always removed.
 *
 * @package VelocityOptimizer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean one site's scheduled and stored plugin data.
 *
 * @return void
 */
function velocity_optimizer_uninstall_site() {
	global $wpdb;

	wp_clear_scheduled_hook( 'velocity_optimizer_scheduled_cleanup' );
	delete_option( 'velocity_optimizer_cleanup_lock' );
	delete_transient( 'velocity_optimizer_snapshot' );
	delete_transient( 'velocity_optimizer_activated' );

	$settings = get_option( 'velocity_optimizer_settings', array() );

	if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	$table = $wpdb->prefix . 'velocity_optimizer_logs';

	if ( preg_match( '/^[A-Za-z0-9_]+$/', $table ) ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- Table identifiers cannot be placeholders; $table is validated against a strict allow-list pattern above. This runs once on uninstall, so there is nothing to cache.
		$wpdb->query( 'DROP TABLE IF EXISTS `' . $table . '`' );
	}

	delete_option( 'velocity_optimizer_settings' );
	delete_option( 'velocity_optimizer_db_version' );
}

if ( is_multisite() ) {
	$offset = 0;
	$limit  = 100;

	do {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => $limit,
				'offset' => $offset,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			velocity_optimizer_uninstall_site();
			restore_current_blog();
		}

		$offset    += $limit;
		$site_count = count( $site_ids );
	} while ( $site_count === $limit );
} else {
	velocity_optimizer_uninstall_site();
}
