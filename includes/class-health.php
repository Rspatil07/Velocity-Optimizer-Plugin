<?php
/**
 * Dashboard health scoring and recommendations.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds a low-cost, short-lived dashboard snapshot.
 */
final class Health {

	/**
	 * Snapshot transient key.
	 */
	const SNAPSHOT_TRANSIENT = 'velocity_optimizer_snapshot';

	/**
	 * Database service.
	 *
	 * @var Database
	 */
	private $database;

	/**
	 * Cache service.
	 *
	 * @var Cache
	 */
	private $cache;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Database $database Database service.
	 * @param Cache    $cache    Cache service.
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Database $database, Cache $cache, Settings $settings ) {
		$this->database = $database;
		$this->cache    = $cache;
		$this->settings = $settings;
	}

	/**
	 * Return the current health snapshot.
	 *
	 * @param bool $force Ignore a cached snapshot.
	 * @return array<string,mixed>
	 */
	public function snapshot( $force = false ) {
		if ( ! $force ) {
			$cached = get_transient( self::SNAPSHOT_TRANSIENT );

			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$settings      = $this->settings->get();
		$tables        = $this->database->get_table_analysis();
		$counts        = $this->database->get_counts( $tables );
		$database_size = $this->database->get_database_size( $tables );
		$overhead      = array_sum( wp_list_pluck( $tables, 'overhead_bytes' ) );
		$detected      = $this->cache->detected();
		$total_issues  = 0;

		foreach ( $counts as $module => $count ) {
			if ( 'all_transients' === $module || 'optimize_tables' === $module || empty( $settings['modules'][ $module ] ) ) {
				continue;
			}
			$total_issues += (int) $count;
		}

		$score = $this->calculate_score( $counts, $overhead );

		$snapshot = array(
			'counts'              => $counts,
			'total_issues'        => $total_issues,
			'database_size'       => $database_size,
			'database_size_label' => Helpers::format_bytes( $database_size ),
			'overhead_bytes'      => $overhead,
			'overhead_label'      => Helpers::format_bytes( $overhead ),
			'table_count'         => count( $tables ),
			'health_score'        => $score,
			'health_label'        => $this->score_label( $score ),
			'cache_detected'      => $detected,
			'cache_count'         => count( $detected ),
			'recommendations'     => $this->recommendations( $counts, $database_size, $overhead, $detected, $settings ),
			'generated_at'        => current_time( 'mysql' ),
		);

		set_transient( self::SNAPSHOT_TRANSIENT, $snapshot, MINUTE_IN_SECONDS * 2 );

		return $snapshot;
	}

	/**
	 * Calculate a bounded score from cleanup pressure.
	 *
	 * @param array<string,int> $counts   Module counts.
	 * @param int               $overhead Table overhead bytes.
	 * @return int
	 */
	private function calculate_score( $counts, $overhead ) {
		$deduction  = min( 18, (int) floor( $counts['post_revisions'] / 25 ) );
		$deduction += min( 10, (int) floor( ( $counts['auto_drafts'] + $counts['trashed_posts'] ) / 10 ) );
		$deduction += min( 12, (int) floor( $counts['orphaned_post_meta'] / 25 ) );
		$deduction += min( 12, (int) floor( ( $counts['spam_comments'] + $counts['trashed_comments'] ) / 20 ) );
		$deduction += min( 8, (int) floor( ( $counts['trackbacks'] + $counts['pingbacks'] ) / 25 ) );
		$deduction += min( 15, (int) floor( $counts['expired_transients'] / 25 ) );

		if ( $overhead > 20 * MB_IN_BYTES ) {
			$deduction += 15;
		} elseif ( $overhead > 5 * MB_IN_BYTES ) {
			$deduction += 8;
		} elseif ( $overhead > MB_IN_BYTES ) {
			$deduction += 3;
		}

		return max( 0, min( 100, 100 - $deduction ) );
	}

	/**
	 * Return a readable score band.
	 *
	 * @param int $score Health score.
	 * @return string
	 */
	private function score_label( $score ) {
		if ( $score >= 90 ) {
			return __( 'Excellent', 'velocity-optimizer' );
		}

		if ( $score >= 75 ) {
			return __( 'Good', 'velocity-optimizer' );
		}

		if ( $score >= 55 ) {
			return __( 'Needs attention', 'velocity-optimizer' );
		}

		return __( 'Maintenance recommended', 'velocity-optimizer' );
	}

	/**
	 * Build concise, actionable recommendations.
	 *
	 * @param array<string,int>   $counts        Module counts.
	 * @param int                 $database_size Database bytes.
	 * @param int                 $overhead      Overhead bytes.
	 * @param array<string,mixed> $detected      Detected cache adapters.
	 * @param array<string,mixed> $settings      Plugin settings.
	 * @return array<int,array<string,string>>
	 */
	private function recommendations( $counts, $database_size, $overhead, $detected, $settings ) {
		$items = array();

		if ( $counts['post_revisions'] > 100 ) {
			$items[] = array(
				'level'   => 'warning',
				'title'   => __( 'Revision growth is high', 'velocity-optimizer' ),
				'message' => sprintf(
					/* translators: %d: revision count. */
					__( '%d revisions can be removed. Consider also limiting future revisions in wp-config.php.', 'velocity-optimizer' ),
					$counts['post_revisions']
				),
				'module'  => 'post_revisions',
			);
		}

		if ( $counts['expired_transients'] > 0 ) {
			$items[] = array(
				'level'   => 'info',
				'title'   => __( 'Expired temporary data found', 'velocity-optimizer' ),
				'message' => sprintf(
					/* translators: %d: expired transient count. */
					__( '%d expired transients are safe candidates for cleanup.', 'velocity-optimizer' ),
					$counts['expired_transients']
				),
				'module'  => 'expired_transients',
			);
		}

		if ( $overhead > MB_IN_BYTES ) {
			$items[] = array(
				'level'   => 'info',
				'title'   => __( 'Table overhead is available to reclaim', 'velocity-optimizer' ),
				'message' => sprintf(
					/* translators: %s: formatted byte size. */
					__( 'Approximately %s of free table space is currently reported by the database.', 'velocity-optimizer' ),
					Helpers::format_bytes( $overhead )
				),
				'module'  => 'optimize_tables',
			);
		}

		if ( $database_size > 250 * MB_IN_BYTES && empty( $settings['schedule_enabled'] ) ) {
			$items[] = array(
				'level'   => 'info',
				'title'   => __( 'Consider scheduled maintenance', 'velocity-optimizer' ),
				'message' => __( 'This database is larger than 250 MB. A weekly safe cleanup can help control routine clutter.', 'velocity-optimizer' ),
				'module'  => '',
			);
		}

		if ( empty( $detected ) ) {
			$items[] = array(
				'level'   => 'neutral',
				'title'   => __( 'No supported cache layer detected', 'velocity-optimizer' ),
				'message' => __( 'Cache purge controls will become available automatically when a supported cache plugin or persistent object cache is active.', 'velocity-optimizer' ),
				'module'  => '',
			);
		}

		if ( empty( $items ) ) {
			$items[] = array(
				'level'   => 'success',
				'title'   => __( 'No urgent maintenance found', 'velocity-optimizer' ),
				'message' => __( 'Your database is in good shape. Continue monitoring it after content imports, migrations, and plugin changes.', 'velocity-optimizer' ),
				'module'  => '',
			);
		}

		return array_slice( $items, 0, 4 );
	}
}
