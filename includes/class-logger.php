<?php
/**
 * Cleanup history persistence.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
/**
 * Stores and retrieves maintenance history.
 *
 * This class intentionally issues direct, uncached SQL against its own
 * dedicated log table: history rows are write-once/read-paginated audit
 * data, which does not belong in the object cache. The table name is always
 * built from $wpdb->prefix (never user input), and every value is passed
 * through $wpdb->prepare() placeholders.
 */
final class Logger {

	/**
	 * Create or update the current site's log table.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = $wpdb->prefix . 'velocity_optimizer_logs';
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			source varchar(20) NOT NULL DEFAULT 'manual',
			action_name varchar(100) NOT NULL,
			records_removed bigint(20) unsigned NOT NULL DEFAULT 0,
			duration_ms decimal(12,2) unsigned NOT NULL DEFAULT 0,
			estimated_bytes bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'success',
			details longtext NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * Return the current site's log table name.
	 *
	 * @return string
	 */
	public function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'velocity_optimizer_logs';
	}

	/**
	 * Write a history row.
	 *
	 * @param string              $action_name    Action key or label.
	 * @param int                 $records_removed Logical records removed.
	 * @param float               $duration_ms    Duration in milliseconds.
	 * @param string              $status         success, partial, or error.
	 * @param array<string,mixed> $details        Structured details.
	 * @param string              $source         manual, scheduled, toolbar, or cli.
	 * @param int|null            $user_id        Optional user ID.
	 * @param int                 $estimated_bytes Estimated bytes represented.
	 * @return int|false Insert ID or false.
	 */
	public function add( $action_name, $records_removed, $duration_ms, $status = 'success', $details = array(), $source = 'manual', $user_id = null, $estimated_bytes = 0 ) {
		global $wpdb;

		$allowed_statuses = array( 'success', 'partial', 'error' );
		$status           = in_array( $status, $allowed_statuses, true ) ? $status : 'error';
		$source           = sanitize_key( $source );
		$source           = $source ? substr( $source, 0, 20 ) : 'manual';
		$user_id          = null === $user_id ? get_current_user_id() : absint( $user_id );

		$result = $wpdb->insert(
			$this->table_name(),
			array(
				'created_at'      => current_time( 'mysql', true ),
				'user_id'         => $user_id,
				'source'          => $source,
				'action_name'     => substr( sanitize_text_field( $action_name ), 0, 100 ),
				'records_removed' => max( 0, (int) $records_removed ),
				'duration_ms'     => max( 0, (float) $duration_ms ),
				'estimated_bytes' => max( 0, (int) $estimated_bytes ),
				'status'          => $status,
				'details'         => wp_json_encode( $details ),
			),
			array( '%s', '%d', '%s', '%s', '%d', '%f', '%d', '%s', '%s' )
		);

		return false === $result ? false : (int) $wpdb->insert_id;
	}

	/**
	 * Retrieve paginated history with display names in one query.
	 *
	 * @param int $limit  Maximum rows.
	 * @param int $offset Row offset.
	 * @return array<int,array<string,mixed>>
	 */
	public function get_logs( $limit = 50, $offset = 0 ) {
		global $wpdb;

		$limit  = min( 200, max( 1, absint( $limit ) ) );
		$offset = max( 0, absint( $offset ) );
		$table  = $this->table_name();
		$query  = $wpdb->prepare(
			"SELECT l.*, COALESCE(u.display_name, '') AS display_name
			FROM {$table} l
			LEFT JOIN {$wpdb->users} u ON u.ID = l.user_id
			ORDER BY l.id DESC
			LIMIT %d OFFSET %d",
			$limit,
			$offset
		);

		$rows = $wpdb->get_results( $query, ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count all history rows.
	 *
	 * @return int
	 */
	public function count() {
		global $wpdb;
		$table = $this->table_name();
		return absint( $wpdb->get_var( "SELECT COUNT(id) FROM {$table}" ) );
	}

	/**
	 * Delete every history row.
	 *
	 * @return int|false
	 */
	public function clear() {
		global $wpdb;
		$table = $this->table_name();
		return $wpdb->query( "TRUNCATE TABLE {$table}" );
	}

	/**
	 * Prune history older than the configured retention period.
	 *
	 * @param int $days Retention days.
	 * @return int|false
	 */
	public function prune( $days ) {
		global $wpdb;
		$days      = min( 3650, max( 7, absint( $days ) ) );
		$threshold = gmdate( 'Y-m-d H:i:s', time() - ( DAY_IN_SECONDS * $days ) );
		$table     = $this->table_name();

		return $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $threshold ) );
	}
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
