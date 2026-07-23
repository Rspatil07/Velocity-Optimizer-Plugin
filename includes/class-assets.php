<?php
/**
 * Admin and toolbar asset loading.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads assets only where needed.
 */
final class Assets {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Security service.
	 *
	 * @var Security
	 */
	private $security;

	/**
	 * Database service.
	 *
	 * @var Database
	 */
	private $database;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 * @param Security $security Security service.
	 * @param Database $database Database service.
	 */
	public function __construct( Settings $settings, Security $security, Database $database ) {
		$this->settings = $settings;
		$this->security = $security;
		$this->database = $database;
	}

	/**
	 * Register enqueue hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_toolbar' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_toolbar' ) );
	}

	/**
	 * Load the dashboard application assets on plugin screens only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin( $hook_suffix ) {
		if ( false === strpos( (string) $hook_suffix, 'velocity-optimizer' ) ) {
			return;
		}

		wp_enqueue_style(
			'velocity-optimizer-admin',
			VELOCITY_OPTIMIZER_URL . 'assets/css/admin.min.css',
			array(),
			VELOCITY_OPTIMIZER_VERSION
		);

		wp_enqueue_script(
			'velocity-optimizer-admin',
			VELOCITY_OPTIMIZER_URL . 'assets/js/admin.min.js',
			array(),
			VELOCITY_OPTIMIZER_VERSION,
			true
		);

		$settings = $this->settings->get();
		$modules  = $this->database->get_modules();
		$enabled  = array();

		foreach ( $modules as $key => $module ) {
			if ( ! empty( $settings['modules'][ $key ] ) ) {
				$enabled[] = $key;
			}
		}

		wp_localize_script(
			'velocity-optimizer-admin',
			'VelocityOptimizerAdmin',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => $this->security->create_nonce(),
				'enabledModules' => $enabled,
				'autoCachePurge' => ! empty( $settings['auto_cache_purge'] ),
				'backupReminder' => ! empty( $settings['backup_reminder'] ),
				'strings'        => array(
					'working'          => __( 'Working…', 'velocity-optimizer' ),
					'clean'            => __( 'Clean', 'velocity-optimizer' ),
					'purging'          => __( 'Purging…', 'velocity-optimizer' ),
					'confirmTitle'     => __( 'Confirm database cleanup', 'velocity-optimizer' ),
					'confirmMessage'   => __( 'Database cleanup is permanent. Create a current database backup before continuing.', 'velocity-optimizer' ),
					'dangerMessage'    => __( 'This operation may remove active temporary data or lock database tables briefly. Run it during a low-traffic period.', 'velocity-optimizer' ),
					'genericError'     => __( 'The request could not be completed. Please try again.', 'velocity-optimizer' ),
					'complete'         => __( 'Optimisation complete.', 'velocity-optimizer' ),
					'noModules'        => __( 'Enable at least one optimisation module in Settings.', 'velocity-optimizer' ),
					'resetConfirm'     => __( 'Reset all plugin settings to their defaults?', 'velocity-optimizer' ),
					'clearLogsConfirm' => __( 'Permanently delete all cleanup history?', 'velocity-optimizer' ),
					'copied'           => __( 'System information copied.', 'velocity-optimizer' ),
					'copyFailed'       => __( 'System information could not be copied.', 'velocity-optimizer' ),
					'noCacheDetected'  => __( 'No supported cache detected', 'velocity-optimizer' ),
					'allClean'         => __( 'All enabled modules are already clean.', 'velocity-optimizer' ),
					'pastePayload'     => __( 'Paste a settings export first.', 'velocity-optimizer' ),
				),
			)
		);
	}

	/**
	 * Load the tiny toolbar script for authorised users on admin and frontend.
	 *
	 * @return void
	 */
	public function enqueue_toolbar() {
		if ( ! is_admin_bar_showing() || ! $this->security->can_manage() || ! $this->settings->get_value( 'toolbar_enabled', true ) ) {
			return;
		}

		wp_enqueue_style(
			'velocity-optimizer-toolbar',
			VELOCITY_OPTIMIZER_URL . 'assets/css/toolbar.min.css',
			array(),
			VELOCITY_OPTIMIZER_VERSION
		);

		wp_enqueue_script(
			'velocity-optimizer-toolbar',
			VELOCITY_OPTIMIZER_URL . 'assets/js/toolbar.min.js',
			array(),
			VELOCITY_OPTIMIZER_VERSION,
			true
		);

		wp_localize_script(
			'velocity-optimizer-toolbar',
			'VelocityOptimizerToolbar',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => $this->security->create_nonce(),
				'strings' => array(
					'working' => __( 'Purging cache…', 'velocity-optimizer' ),
					'error'   => __( 'Cache purge failed. Open Velocity Optimizer for details.', 'velocity-optimizer' ),
				),
			)
		);
	}
}
