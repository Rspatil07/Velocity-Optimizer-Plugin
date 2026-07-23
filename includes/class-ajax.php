<?php
/**
 * Authenticated AJAX and download controllers.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles background dashboard actions and safe exports.
 */
final class Ajax {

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
	 * Scheduler service.
	 *
	 * @var Scheduler
	 */
	private $scheduler;

	/**
	 * Security service.
	 *
	 * @var Security
	 */
	private $security;

	/**
	 * Constructor.
	 *
	 * @param Database  $database  Database service.
	 * @param Cache     $cache     Cache service.
	 * @param Health    $health    Health service.
	 * @param Logger    $logger    Logger service.
	 * @param Settings  $settings  Settings service.
	 * @param Scheduler $scheduler Scheduler service.
	 * @param Security  $security  Security service.
	 */
	public function __construct( Database $database, Cache $cache, Health $health, Logger $logger, Settings $settings, Scheduler $scheduler, Security $security ) {
		$this->database  = $database;
		$this->cache     = $cache;
		$this->health    = $health;
		$this->logger    = $logger;
		$this->settings  = $settings;
		$this->scheduler = $scheduler;
		$this->security  = $security;
	}

	/**
	 * Register authenticated actions.
	 *
	 * @return void
	 */
	public function register() {
		$ajax_actions = array(
			'velocity_optimizer_snapshot'        => 'snapshot',
			'velocity_optimizer_clean_module'    => 'clean_module',
			'velocity_optimizer_purge_cache'     => 'purge_cache',
			'velocity_optimizer_save_settings'   => 'save_settings',
			'velocity_optimizer_reset_settings'  => 'reset_settings',
			'velocity_optimizer_import_settings' => 'import_settings',
			'velocity_optimizer_get_logs'        => 'get_logs',
			'velocity_optimizer_clear_logs'      => 'clear_logs',
		);

		foreach ( $ajax_actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( $this, $method ) );
		}

		add_action( 'admin_post_velocity_optimizer_export_settings', array( $this, 'export_settings' ) );
		add_action( 'admin_post_velocity_optimizer_export_logs', array( $this, 'export_logs' ) );
	}

	/**
	 * Return a fresh dashboard snapshot.
	 *
	 * @return void
	 */
	public function snapshot() {
		$this->security->authorize_ajax();
		wp_send_json_success( $this->health->snapshot( true ) );
	}

	/**
	 * Clean one module and write a history row.
	 *
	 * @return void
	 */
	public function clean_module() {
		$this->security->authorize_ajax();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified above via Security::authorize_ajax().
		$module = isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified above via Security::authorize_ajax().
		$context = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'single';
		$context = in_array( $context, array( 'single', 'batch' ), true ) ? $context : 'single';
		$started = microtime( true );

		if ( ! $this->settings->module_enabled( $module ) ) {
			wp_send_json_error( array( 'message' => __( 'This optimisation module is disabled in Settings.', 'velocity-optimizer' ) ), 400 );
		}

		try {
			$result = $this->database->clean( $module, 'manual' );

			if ( 'single' === $context && $this->settings->get_value( 'auto_cache_purge', false ) ) {
				$result['cache'] = $this->cache->purge_all();
			}

			$this->logger->add(
				$module,
				$result['cleaned'],
				$result['duration_ms'],
				'success',
				array(
					'remaining' => $result['remaining'],
					'context'   => $context,
				),
				'manual',
				null,
				$result['estimated_bytes']
			);

			wp_send_json_success( $result );
		} catch ( Throwable $error ) {
			$duration = round( ( microtime( true ) - $started ) * 1000, 2 );
			$message  = sanitize_text_field( $error->getMessage() );
			$this->logger->add( $module, 0, $duration, 'error', array( 'message' => $message ), 'manual' );
			wp_send_json_error( array( 'message' => $message ), 500 );
		}
	}

	/**
	 * Purge all detected cache layers.
	 *
	 * @return void
	 */
	public function purge_cache() {
		$this->security->authorize_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified above via Security::authorize_ajax().
		$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'manual';
		$source = in_array( $source, array( 'manual', 'toolbar', 'cleanup' ), true ) ? $source : 'manual';
		$result = $this->cache->purge_all();
		$status = in_array( $result['status'], array( 'success', 'no_cache' ), true ) ? 'success' : $result['status'];

		$this->logger->add(
			'purge_cache',
			0,
			$result['duration_ms'],
			$status,
			$result,
			$source
		);

		if ( 'error' === $result['status'] ) {
			wp_send_json_error( $result, 500 );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Validate and store settings.
	 *
	 * @return void
	 */
	public function save_settings() {
		$this->security->authorize_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; raw values are validated and cast field-by-field in Settings::sanitize().
		$input    = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		$settings = $this->settings->update( $input );

		wp_send_json_success(
			array(
				'message'  => __( 'Settings saved.', 'velocity-optimizer' ),
				'settings' => $settings,
				'next_run' => $this->scheduler->next_run(),
			)
		);
	}

	/**
	 * Reset settings to defaults.
	 *
	 * @return void
	 */
	public function reset_settings() {
		$this->security->authorize_ajax();
		$this->settings->reset();
		wp_send_json_success( array( 'message' => __( 'Settings reset to defaults. Reloading…', 'velocity-optimizer' ) ) );
	}

	/**
	 * Import a portable JSON settings payload.
	 *
	 * @return void
	 */
	public function import_settings() {
		$this->security->authorize_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; the decoded payload is structurally validated below and re-sanitized field-by-field in Settings::sanitize().
		$json = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		$data = json_decode( $json, true );

		if ( ! is_array( $data ) || 'velocity-optimizer' !== ( isset( $data['plugin'] ) ? $data['plugin'] : '' ) || ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			wp_send_json_error( array( 'message' => __( 'The selected JSON is not a valid Velocity Optimizer settings export.', 'velocity-optimizer' ) ), 400 );
		}

		$this->settings->update( $data['settings'] );
		wp_send_json_success( array( 'message' => __( 'Settings imported. Reloading…', 'velocity-optimizer' ) ) );
	}

	/**
	 * Return paginated history.
	 *
	 * @return void
	 */
	public function get_logs() {
		$this->security->authorize_ajax();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified above via Security::authorize_ajax().
		$page   = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
		$limit  = 50;
		$offset = ( $page - 1 ) * $limit;
		wp_send_json_success(
			array(
				'rows'  => $this->logger->get_logs( $limit, $offset ),
				'total' => $this->logger->count(),
				'page'  => $page,
			)
		);
	}

	/**
	 * Delete all history.
	 *
	 * @return void
	 */
	public function clear_logs() {
		$this->security->authorize_ajax();
		$result = $this->logger->clear();

		if ( false === $result ) {
			wp_send_json_error( array( 'message' => __( 'Cleanup history could not be cleared.', 'velocity-optimizer' ) ), 500 );
		}

		wp_send_json_success( array( 'message' => __( 'Cleanup history cleared.', 'velocity-optimizer' ) ) );
	}

	/**
	 * Download settings as JSON.
	 *
	 * @return void
	 */
	public function export_settings() {
		$this->security->authorize_admin( 'velocity_optimizer_export_settings' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="velocity-optimizer-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $this->settings->export(), JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Stream cleanup history as CSV in bounded chunks.
	 *
	 * @return void
	 */
	public function export_logs() {
		$this->security->authorize_admin( 'velocity_optimizer_export_logs' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="velocity-optimizer-history-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );

		if ( false === $output ) {
			wp_die( esc_html__( 'The CSV output stream could not be opened.', 'velocity-optimizer' ) );
		}

		fputcsv(
			$output,
			array(
				__( 'Date', 'velocity-optimizer' ),
				__( 'User', 'velocity-optimizer' ),
				__( 'Source', 'velocity-optimizer' ),
				__( 'Action', 'velocity-optimizer' ),
				__( 'Records removed', 'velocity-optimizer' ),
				__( 'Duration (ms)', 'velocity-optimizer' ),
				__( 'Estimated bytes', 'velocity-optimizer' ),
				__( 'Status', 'velocity-optimizer' ),
			)
		);
		$offset = 0;
		$limit  = 200;

		do {
			$rows = $this->logger->get_logs( $limit, $offset );

			foreach ( $rows as $row ) {
				fputcsv(
					$output,
					array(
						Helpers::csv_safe( get_date_from_gmt( $row['created_at'], 'Y-m-d H:i:s' ) ),
						Helpers::csv_safe( $row['display_name'] ? $row['display_name'] : 'System' ),
						Helpers::csv_safe( $row['source'] ),
						Helpers::csv_safe( $row['action_name'] ),
						(int) $row['records_removed'],
						(float) $row['duration_ms'],
						(int) $row['estimated_bytes'],
						Helpers::csv_safe( $row['status'] ),
					)
				);
			}

			$offset   += $limit;
			$row_count = count( $rows );
		} while ( $row_count === $limit );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming a generated CSV export to php://output; WP_Filesystem does not support output streams.
		fclose( $output );
		exit;
	}
}
