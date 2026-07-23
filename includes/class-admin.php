<?php
/**
 * Admin menus and page rendering.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns WordPress admin navigation and templates.
 */
final class Admin {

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
	 * Security service.
	 *
	 * @var Security
	 */
	private $security;

	/**
	 * Constructor.
	 *
	 * @param Database $database Database service.
	 * @param Cache    $cache    Cache service.
	 * @param Health   $health   Health service.
	 * @param Logger   $logger   Logger service.
	 * @param Settings $settings Settings service.
	 * @param Security $security Security service.
	 */
	public function __construct( Database $database, Cache $cache, Health $health, Logger $logger, Settings $settings, Security $security ) {
		$this->database = $database;
		$this->cache    = $cache;
		$this->health   = $health;
		$this->logger   = $logger;
		$this->settings = $settings;
		$this->security = $security;
	}

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_filter( 'plugin_action_links_' . VELOCITY_OPTIMIZER_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Add top-level and child admin screens.
	 *
	 * @return void
	 */
	public function menu() {
		$capability = $this->security->capability();

		add_menu_page(
			__( 'Velocity Optimizer', 'velocity-optimizer' ),
			__( 'Velocity Optimizer', 'velocity-optimizer' ),
			$capability,
			'velocity-optimizer',
			array( $this, 'render_dashboard' ),
			'dashicons-performance',
			58
		);

		add_submenu_page(
			'velocity-optimizer',
			__( 'Dashboard', 'velocity-optimizer' ),
			__( 'Dashboard', 'velocity-optimizer' ),
			$capability,
			'velocity-optimizer',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'velocity-optimizer',
			__( 'Settings & History', 'velocity-optimizer' ),
			__( 'Settings & History', 'velocity-optimizer' ),
			$capability,
			'velocity-optimizer-settings',
			array( $this, 'render_settings' )
		);

		add_submenu_page(
			'velocity-optimizer',
			__( 'System Information', 'velocity-optimizer' ),
			__( 'System Information', 'velocity-optimizer' ),
			$capability,
			'velocity-optimizer-system',
			array( $this, 'render_system' )
		);
	}

	/**
	 * Add a direct settings link on the Plugins screen.
	 *
	 * @param array<int,string> $links Existing links.
	 * @return array<int,string>
	 */
	public function action_links( $links ) {
		$link = '<a href="' . esc_url( admin_url( 'admin.php?page=velocity-optimizer-settings' ) ) . '">' . esc_html__( 'Settings', 'velocity-optimizer' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Render the optimisation dashboard.
	 *
	 * @return void
	 */
	public function render_dashboard() {
		$this->guard();
		$modules  = $this->database->get_modules();
		$settings = $this->settings->get();
		$snapshot = $this->health->snapshot();
		include VELOCITY_OPTIMIZER_PATH . 'templates/dashboard.php';
	}

	/**
	 * Render settings and recent history.
	 *
	 * @return void
	 */
	public function render_settings() {
		$this->guard();
		$modules   = $this->database->get_modules();
		$settings  = $this->settings->get();
		$logs      = $this->logger->get_logs( 50 );
		$log_count = $this->logger->count();
		$next_run  = wp_next_scheduled( Scheduler::CRON_HOOK );
		include VELOCITY_OPTIMIZER_PATH . 'templates/settings.php';
	}

	/**
	 * Render database and environment information.
	 *
	 * @return void
	 */
	public function render_system() {
		global $wpdb;

		$this->guard();
		$tables       = $this->database->get_table_analysis();
		$cache_layers = $this->cache->detected();
		$system_info  = array(
			__( 'Plugin version', 'velocity-optimizer' )   => VELOCITY_OPTIMIZER_VERSION,
			__( 'WordPress version', 'velocity-optimizer' ) => get_bloginfo( 'version' ),
			__( 'PHP version', 'velocity-optimizer' )      => PHP_VERSION,
			__( 'Database version', 'velocity-optimizer' ) => $wpdb->db_version(),
			__( 'Multisite', 'velocity-optimizer' )        => is_multisite() ? __( 'Yes', 'velocity-optimizer' ) : __( 'No', 'velocity-optimizer' ),
			__( 'Memory limit', 'velocity-optimizer' )     => WP_MEMORY_LIMIT,
			__( 'WP-Cron disabled', 'velocity-optimizer' ) => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? __( 'Yes', 'velocity-optimizer' ) : __( 'No', 'velocity-optimizer' ),
			__( 'Debug mode', 'velocity-optimizer' )       => defined( 'WP_DEBUG' ) && WP_DEBUG ? __( 'Enabled', 'velocity-optimizer' ) : __( 'Disabled', 'velocity-optimizer' ),
			__( 'Site timezone', 'velocity-optimizer' )    => wp_timezone_string(),
		);
		include VELOCITY_OPTIMIZER_PATH . 'templates/system-info.php';
	}

	/**
	 * Enforce the page capability even when a callback is invoked directly.
	 *
	 * @return void
	 */
	private function guard() {
		if ( ! $this->security->can_manage() ) {
			wp_die(
				esc_html__( 'You do not have permission to access this page.', 'velocity-optimizer' ),
				esc_html__( 'Access denied', 'velocity-optimizer' ),
				array( 'response' => 403 )
			);
		}
	}
}
