<?php
/**
 * Plugin settings storage and validation.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns plugin settings and their schema.
 */
final class Settings {

	/**
	 * Option name.
	 */
	const OPTION_NAME = 'velocity_optimizer_settings';

	/**
	 * Return default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		$modules = array();

		foreach ( Database::module_keys() as $module ) {
			$modules[ $module ] = true;
		}

		return array(
			'modules'                      => $modules,
			'toolbar_enabled'              => true,
			'dashboard_widget'             => true,
			'backup_reminder'              => true,
			'schedule_enabled'             => false,
			'schedule_frequency'           => 'weekly',
			'aggressive_scheduled_cleanup' => false,
			'auto_cache_purge'             => false,
			'email_report'                 => false,
			'email_recipient'              => (string) get_option( 'admin_email', '' ),
			'log_retention_days'           => 90,
			'delete_data_on_uninstall'     => false,
		);
	}

	/**
	 * Get validated settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public function get() {
		$saved = get_option( self::OPTION_NAME, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings            = wp_parse_args( $saved, self::defaults() );
		$settings['modules'] = wp_parse_args(
			isset( $saved['modules'] ) && is_array( $saved['modules'] ) ? $saved['modules'] : array(),
			self::defaults()['modules']
		);

		return $settings;
	}

	/**
	 * Return one setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Fallback value.
	 * @return mixed
	 */
	public function get_value( $key, $fallback = null ) {
		$settings = $this->get();
		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $fallback;
	}

	/**
	 * Validate and normalise a complete settings payload.
	 *
	 * @param array<string,mixed> $input Raw settings.
	 * @return array<string,mixed>
	 */
	public function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$output   = $defaults;

		$input_modules = isset( $input['modules'] ) && is_array( $input['modules'] ) ? $input['modules'] : array();

		foreach ( Database::module_keys() as $module ) {
			$output['modules'][ $module ] = ! empty( $input_modules[ $module ] );
		}

		$boolean_keys = array(
			'toolbar_enabled',
			'dashboard_widget',
			'backup_reminder',
			'schedule_enabled',
			'aggressive_scheduled_cleanup',
			'auto_cache_purge',
			'email_report',
			'delete_data_on_uninstall',
		);

		foreach ( $boolean_keys as $key ) {
			$output[ $key ] = ! empty( $input[ $key ] );
		}

		$frequencies                  = array( 'daily', 'weekly', 'velocity_optimizer_monthly' );
		$frequency                    = isset( $input['schedule_frequency'] ) ? sanitize_key( $input['schedule_frequency'] ) : $defaults['schedule_frequency'];
		$output['schedule_frequency'] = in_array( $frequency, $frequencies, true ) ? $frequency : $defaults['schedule_frequency'];

		$email                     = isset( $input['email_recipient'] ) ? sanitize_email( wp_unslash( $input['email_recipient'] ) ) : '';
		$output['email_recipient'] = is_email( $email ) ? $email : $defaults['email_recipient'];

		$retention                    = isset( $input['log_retention_days'] ) ? absint( $input['log_retention_days'] ) : $defaults['log_retention_days'];
		$output['log_retention_days'] = min( 3650, max( 7, $retention ) );

		return apply_filters( 'velocity_optimizer_sanitized_settings', $output, $input );
	}

	/**
	 * Store a complete settings payload.
	 *
	 * @param array<string,mixed> $input Raw settings.
	 * @return array<string,mixed>
	 */
	public function update( $input ) {
		$settings = $this->sanitize( $input );
		update_option( self::OPTION_NAME, $settings, false );
		delete_transient( Health::SNAPSHOT_TRANSIENT );
		do_action( 'velocity_optimizer_settings_updated', $settings );

		return $settings;
	}

	/**
	 * Reset settings to defaults.
	 *
	 * @return array<string,mixed>
	 */
	public function reset() {
		$defaults = self::defaults();
		update_option( self::OPTION_NAME, $defaults, false );
		delete_transient( Health::SNAPSHOT_TRANSIENT );
		do_action( 'velocity_optimizer_settings_updated', $defaults );

		return $defaults;
	}

	/**
	 * Check whether a cleanup module is enabled.
	 *
	 * @param string $module Module key.
	 * @return bool
	 */
	public function module_enabled( $module ) {
		$settings = $this->get();
		return ! empty( $settings['modules'][ $module ] );
	}

	/**
	 * Create a portable export payload.
	 *
	 * @return array<string,mixed>
	 */
	public function export() {
		return array(
			'plugin'      => 'velocity-optimizer',
			'version'     => VELOCITY_OPTIMIZER_VERSION,
			'exported_at' => gmdate( 'c' ),
			'settings'    => $this->get(),
		);
	}
}
