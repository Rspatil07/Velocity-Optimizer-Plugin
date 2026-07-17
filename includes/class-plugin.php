<?php
/**
 * Main plugin composition root.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates services and registers plugin hooks.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance;

	/**
	 * Plugin services, keyed by service name.
	 *
	 * @var array<string,object>
	 */
	private $services = array();

	/**
	 * Whether the plugin has already booted.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Return the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		self::$instance->boot();

		return self::$instance;
	}

	/**
	 * Prevent direct construction.
	 */
	private function __construct() {}

	/**
	 * Instantiate services and register their hooks.
	 *
	 * @return void
	 */
	private function boot() {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		load_plugin_textdomain(
			'velocity-optimizer',
			false,
			dirname( VELOCITY_OPTIMIZER_BASENAME ) . '/languages'
		);

		$security     = new Security();
		$settings     = new Settings();
		$logger       = new Logger();
		$database     = new Database();
		$cache        = new Cache();
		$health       = new Health( $database, $cache, $settings );
		$scheduler    = new Scheduler( $database, $cache, $logger, $settings );
		$assets       = new Assets( $settings, $security, $database );
		$admin        = new Admin( $database, $cache, $health, $logger, $settings, $security );
		$ajax         = new Ajax( $database, $cache, $health, $logger, $settings, $scheduler, $security );
		$toolbar      = new Toolbar( $settings, $security );
		$notices      = new Notifications( $security );
		$widget       = new Dashboard_Widget( $health, $settings, $security );
		$cli          = new CLI( $database, $cache, $health, $logger, $settings );

		$this->services = compact(
			'security',
			'settings',
			'logger',
			'database',
			'cache',
			'health',
			'scheduler',
			'assets',
			'admin',
			'ajax',
			'toolbar',
			'notices',
			'widget',
			'cli'
		);

		foreach ( $this->services as $service ) {
			if ( method_exists( $service, 'register' ) ) {
				$service->register();
			}
		}

		add_action( 'wp_initialize_site', array( '\VelocityOptimizer\Activator', 'initialize_site' ), 10, 2 );
		do_action( 'velocity_optimizer_loaded', $this );
	}

	/**
	 * Retrieve a registered service for integrations and tests.
	 *
	 * @param string $name Service name.
	 * @return object|null
	 */
	public function get( $name ) {
		return isset( $this->services[ $name ] ) ? $this->services[ $name ] : null;
	}
}

