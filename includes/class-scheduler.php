<?php
/**
 * Scheduled optimisation service.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates WP-Cron cleanup, cache purge, pruning, and email reports.
 */
final class Scheduler {

	/**
	 * Cron hook name.
	 */
	const CRON_HOOK = 'velocity_optimizer_scheduled_cleanup';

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
	 * @param Logger   $logger   Logger service.
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Database $database, Cache $cache, Logger $logger, Settings $settings ) {
		$this->database = $database;
		$this->cache    = $cache;
		$this->logger   = $logger;
		$this->settings = $settings;
	}

	/**
	 * Register cron hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'cron_schedules', array( $this, 'add_schedules' ) );
		add_action( self::CRON_HOOK, array( $this, 'run' ) );
		add_action( 'velocity_optimizer_settings_updated', array( $this, 'sync' ) );
		add_action( 'init', array( $this, 'maybe_sync' ), 20 );
	}

	/**
	 * Add a predictable monthly interval.
	 *
	 * @param array<string,array<string,mixed>> $schedules Existing schedules.
	 * @return array<string,array<string,mixed>>
	 */
	public function add_schedules( $schedules ) {
		$schedules['velocity_optimizer_monthly'] = array(
			'interval' => DAY_IN_SECONDS * 30,
			'display'  => __( 'Every 30 days', 'velocity-optimizer' ),
		);

		return $schedules;
	}

	/**
	 * Repair a missing or mismatched schedule without unnecessary writes.
	 *
	 * @return void
	 */
	public function maybe_sync() {
		$settings = $this->settings->get();

		if ( empty( $settings['schedule_enabled'] ) ) {
			return;
		}

		$current = wp_get_schedule( self::CRON_HOOK );

		if ( $current !== $settings['schedule_frequency'] ) {
			$this->sync( $settings );
		}
	}

	/**
	 * Synchronise WP-Cron with current settings.
	 *
	 * @param array<string,mixed>|null $settings Optional settings passed by an update hook.
	 * @return void
	 */
	public function sync( $settings = null ) {
		$settings = is_array( $settings ) ? $settings : $this->settings->get();
		$current  = wp_get_schedule( self::CRON_HOOK );

		if ( empty( $settings['schedule_enabled'] ) ) {
			if ( $current ) {
				wp_clear_scheduled_hook( self::CRON_HOOK );
			}
			return;
		}

		$frequency = $settings['schedule_frequency'];

		if ( $current === $frequency ) {
			return;
		}

		wp_clear_scheduled_hook( self::CRON_HOOK );
		wp_schedule_event( time() + HOUR_IN_SECONDS, $frequency, self::CRON_HOOK );
	}

	/**
	 * Run scheduled maintenance.
	 *
	 * @return void
	 */
	public function run() {
		$settings       = $this->settings->get();
		$modules        = $this->database->get_modules();
		$results        = array();
		$errors         = array();
		$total_removed  = 0;
		$total_bytes    = 0;
		$total_duration = 0.0;

		if ( empty( $settings['schedule_enabled'] ) ) {
			return;
		}

		foreach ( $modules as $key => $module ) {
			if ( empty( $settings['modules'][ $key ] ) ) {
				continue;
			}

			if ( empty( $module['scheduled'] ) && empty( $settings['aggressive_scheduled_cleanup'] ) ) {
				continue;
			}

			try {
				$result          = $this->database->clean( $key, 'scheduled' );
				$results[ $key ] = $result;
				$total_removed  += (int) $result['cleaned'];
				$total_bytes    += (int) $result['estimated_bytes'];
				$total_duration += (float) $result['duration_ms'];
			} catch ( Throwable $error ) {
				$errors[ $key ] = sanitize_text_field( $error->getMessage() );
			}
		}

		$cache_result = null;

		if ( ! empty( $settings['auto_cache_purge'] ) ) {
			$cache_result    = $this->cache->purge_all();
			$total_duration += (float) $cache_result['duration_ms'];
		}

		$status = empty( $errors ) ? 'success' : ( empty( $results ) ? 'error' : 'partial' );

		$this->logger->add(
			'scheduled_cleanup',
			$total_removed,
			$total_duration,
			$status,
			array(
				'results' => $results,
				'errors'  => $errors,
				'cache'   => $cache_result,
			),
			'scheduled',
			0,
			$total_bytes
		);

		$this->logger->prune( $settings['log_retention_days'] );

		if ( ! empty( $settings['email_report'] ) && is_email( $settings['email_recipient'] ) ) {
			$this->send_report( $settings['email_recipient'], $total_removed, $total_bytes, $total_duration, $status, $errors );
		}
	}

	/**
	 * Get the next scheduled timestamp.
	 *
	 * @return int|false
	 */
	public function next_run() {
		return wp_next_scheduled( self::CRON_HOOK );
	}

	/**
	 * Send a plain-text scheduled maintenance report.
	 *
	 * @param string               $recipient      Report recipient.
	 * @param int                  $removed        Records removed.
	 * @param int                  $bytes          Estimated bytes.
	 * @param float                $duration       Milliseconds.
	 * @param string               $status         Overall status.
	 * @param array<string,string> $errors         Module errors.
	 * @return void
	 */
	private function send_report( $recipient, $removed, $bytes, $duration, $status, $errors ) {
		$subject = sprintf(
			/* translators: %s: website name. */
			__( '[%s] Scheduled optimisation report', 'velocity-optimizer' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);

		$lines = array(
			__( 'Velocity Optimizer completed scheduled maintenance.', 'velocity-optimizer' ),
			'',
			sprintf(
				/* translators: %s: overall run status, e.g. Success, Partial, or Error. */
				__( 'Status: %s', 'velocity-optimizer' ),
				ucfirst( $status )
			),
			sprintf(
				/* translators: %s: number of records removed. */
				__( 'Records removed: %s', 'velocity-optimizer' ),
				number_format_i18n( $removed )
			),
			sprintf(
				/* translators: %s: formatted byte size. */
				__( 'Estimated data cleared: %s', 'velocity-optimizer' ),
				Helpers::format_bytes( $bytes )
			),
			sprintf(
				/* translators: %s: formatted execution duration. */
				__( 'Execution time: %s', 'velocity-optimizer' ),
				Helpers::format_duration( $duration )
			),
		);

		if ( ! empty( $errors ) ) {
			$lines[] = '';
			$lines[] = __( 'Errors:', 'velocity-optimizer' );

			foreach ( $errors as $module => $message ) {
				$lines[] = '- ' . $module . ': ' . $message;
			}
		}

		wp_mail( $recipient, $subject, implode( "\n", $lines ) );
	}
}
