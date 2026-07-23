<?php
/**
 * WP-CLI commands.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes status, cleanup, cache, and history commands.
 */
final class CLI {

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
	 * Health service.
	 *
	 * @var Health
	 */
	private $health;

	/**
	 * Logger service.
	 *
	 * @var Logger
	 */
	private $logger;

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
	 * @param Health   $health   Health service.
	 * @param Logger   $logger   Logger service.
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Database $database, Cache $cache, Health $health, Logger $logger, Settings $settings ) {
		$this->database = $database;
		$this->cache    = $cache;
		$this->health   = $health;
		$this->logger   = $logger;
		$this->settings = $settings;
	}

	/**
	 * Register the command when WP-CLI is active.
	 *
	 * @return void
	 */
	public function register() {
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\\WP_CLI' ) ) {
			\WP_CLI::add_command( 'velocity-optimizer status', array( $this, 'status' ) );
			\WP_CLI::add_command( 'velocity-optimizer clean', array( $this, 'clean' ) );
			\WP_CLI::add_command( 'velocity-optimizer purge-cache', array( $this, 'purge_cache' ) );
			\WP_CLI::add_command( 'velocity-optimizer logs', array( $this, 'logs' ) );
		}
	}

	/**
	 * Display database health and cleanup counts.
	 *
	 * ## EXAMPLES
	 *
	 *     wp velocity-optimizer status
	 *
	 * @return void
	 */
	public function status() {
		$snapshot = $this->health->snapshot( true );
		\WP_CLI::log(
			sprintf(
				/* translators: 1: health score out of 100, 2: health label. */
				__( 'Health score: %1$s/100 (%2$s)', 'velocity-optimizer' ),
				$snapshot['health_score'],
				$snapshot['health_label']
			)
		);
		\WP_CLI::log(
			sprintf(
				/* translators: %s: formatted database size. */
				__( 'Database size: %s', 'velocity-optimizer' ),
				$snapshot['database_size_label']
			)
		);
		\WP_CLI::log(
			sprintf(
				/* translators: %s: number of cleanup candidates found. */
				__( 'Cleanup candidates: %s', 'velocity-optimizer' ),
				number_format_i18n( $snapshot['total_issues'] )
			)
		);

		$items   = array();
		$modules = $this->database->get_modules();

		foreach ( $snapshot['counts'] as $key => $count ) {
			$items[] = array(
				'module' => $key,
				'label'  => $modules[ $key ]['label'],
				'count'  => $count,
			);
		}

		\WP_CLI\Utils\format_items( 'table', $items, array( 'module', 'label', 'count' ) );
	}

	/**
	 * Clean one module or every enabled module.
	 *
	 * ## OPTIONS
	 *
	 * <module>
	 * : Module key or "all".
	 *
	 * [--yes]
	 * : Skip the irreversible-action confirmation.
	 *
	 * ## EXAMPLES
	 *
	 *     wp velocity-optimizer clean expired_transients --yes
	 *     wp velocity-optimizer clean all --yes
	 *
	 * @param array<int,string>   $args       Positional arguments.
	 * @param array<string,mixed> $assoc_args Named arguments.
	 * @return void
	 */
	public function clean( $args, $assoc_args ) {
		$target   = isset( $args[0] ) ? sanitize_key( $args[0] ) : '';
		$modules  = $this->database->get_modules();
		$settings = $this->settings->get();

		if ( 'all' !== $target && ! isset( $modules[ $target ] ) ) {
			\WP_CLI::error( __( 'Use a valid module key or "all".', 'velocity-optimizer' ) );
		}

		\WP_CLI::confirm( __( 'Database cleanup is permanent. Continue?', 'velocity-optimizer' ), $assoc_args );
		$targets = 'all' === $target ? array_keys( $modules ) : array( $target );
		$total   = 0;

		foreach ( $targets as $module ) {
			if ( empty( $settings['modules'][ $module ] ) ) {
				\WP_CLI::warning(
					sprintf(
						/* translators: %s: module key. */
						__( '%s is disabled; skipped.', 'velocity-optimizer' ),
						$module
					)
				);
				continue;
			}

			try {
				$result = $this->database->clean( $module, 'cli' );
				$total += (int) $result['cleaned'];
				$this->logger->add( $module, $result['cleaned'], $result['duration_ms'], 'success', $result, 'cli', 0, $result['estimated_bytes'] );
				\WP_CLI::success(
					sprintf(
						/* translators: 1: module label, 2: cleaned count, 3: remaining count. */
						__( '%1$s: %2$s cleaned, %3$s remaining.', 'velocity-optimizer' ),
						$result['label'],
						$result['cleaned'],
						$result['remaining']
					)
				);
			} catch ( Throwable $error ) {
				$this->logger->add( $module, 0, 0, 'error', array( 'message' => $error->getMessage() ), 'cli', 0 );
				\WP_CLI::warning(
					sprintf(
						/* translators: 1: module key, 2: error message. */
						__( '%1$s: %2$s', 'velocity-optimizer' ),
						$module,
						$error->getMessage()
					)
				);
			}
		}

		\WP_CLI::log(
			sprintf(
				/* translators: %s: total records cleaned. */
				__( 'Total cleaned: %s', 'velocity-optimizer' ),
				number_format_i18n( $total )
			)
		);
	}

	/**
	 * Purge every detected supported cache layer.
	 *
	 * ## EXAMPLES
	 *
	 *     wp velocity-optimizer purge-cache
	 *
	 * @return void
	 */
	public function purge_cache() {
		$result = $this->cache->purge_all();
		$status = in_array( $result['status'], array( 'success', 'no_cache' ), true ) ? 'success' : $result['status'];
		$this->logger->add( 'purge_cache', 0, $result['duration_ms'], $status, $result, 'cli', 0 );

		if ( 'error' === $result['status'] ) {
			\WP_CLI::error( $result['message'] );
		}

		\WP_CLI::success( $result['message'] );
	}

	/**
	 * Display recent cleanup history.
	 *
	 * ## OPTIONS
	 *
	 * [--limit=<number>]
	 * : Number of rows to display. Default: 20.
	 *
	 * ## EXAMPLES
	 *
	 *     wp velocity-optimizer logs --limit=10
	 *
	 * @param array<int,string>   $args       Positional arguments.
	 * @param array<string,mixed> $assoc_args Named arguments.
	 * @return void
	 */
	public function logs( $args, $assoc_args ) {
		unset( $args );
		$limit = isset( $assoc_args['limit'] ) ? absint( $assoc_args['limit'] ) : 20;
		$rows  = $this->logger->get_logs( $limit );
		$items = array();

		foreach ( $rows as $row ) {
			$items[] = array(
				'date'    => get_date_from_gmt( $row['created_at'], 'Y-m-d H:i:s' ),
				'source'  => $row['source'],
				'action'  => $row['action_name'],
				'removed' => $row['records_removed'],
				'ms'      => $row['duration_ms'],
				'status'  => $row['status'],
			);
		}

		\WP_CLI\Utils\format_items( 'table', $items, array( 'date', 'source', 'action', 'removed', 'ms', 'status' ) );
	}
}
