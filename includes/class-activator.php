<?php
/**
 * Activation, multisite provisioning, and deactivation.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages install-time data and scheduled-event cleanup.
 */
final class Activator {

	/**
	 * Activate the plugin.
	 *
	 * @param bool $network_wide Whether activation is network-wide.
	 * @return void
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			self::for_each_site( array( __CLASS__, 'activate_site' ) );
			return;
		}

		self::activate_site();
	}

	/**
	 * Install one site's data.
	 *
	 * @return void
	 */
	public static function activate_site() {
		Logger::install();
		add_option( Settings::OPTION_NAME, Settings::defaults(), '', false );
		update_option( 'velocity_optimizer_db_version', VELOCITY_OPTIMIZER_VERSION, false );
		delete_option( Database::LOCK_OPTION );
		set_transient( 'velocity_optimizer_activated', 1, MINUTE_IN_SECONDS * 5 );
	}

	/**
	 * Provision a site created after network activation.
	 *
	 * @param \WP_Site $new_site New site object.
	 * @param array    $args     Site initialisation arguments.
	 * @return void
	 */
	public static function initialize_site( $new_site, $args ) {
		unset( $args );

		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_multisite() || ! is_plugin_active_for_network( VELOCITY_OPTIMIZER_BASENAME ) ) {
			return;
		}

		switch_to_blog( (int) $new_site->blog_id );
		self::activate_site();
		restore_current_blog();
	}

	/**
	 * Remove scheduled events and stale locks on deactivation.
	 *
	 * @param bool $network_wide Whether deactivation is network-wide.
	 * @return void
	 */
	public static function deactivate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			self::for_each_site( array( __CLASS__, 'deactivate_site' ) );
			return;
		}

		self::deactivate_site();
	}

	/**
	 * Deactivate one site.
	 *
	 * @return void
	 */
	public static function deactivate_site() {
		wp_clear_scheduled_hook( Scheduler::CRON_HOOK );
		delete_option( Database::LOCK_OPTION );
	}

	/**
	 * Run a callback for every site without loading all site objects at once.
	 *
	 * @param callable $callback Callback to invoke in each site context.
	 * @return void
	 */
	private static function for_each_site( $callback ) {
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
				call_user_func( $callback );
				restore_current_blog();
			}

			$offset    += $limit;
			$site_count = count( $site_ids );
		} while ( $site_count === $limit );
	}
}
