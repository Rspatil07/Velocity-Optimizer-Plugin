<?php
/**
 * Centralised request authorisation.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Security and permission helpers.
 */
final class Security {

	/**
	 * Nonce action shared by authenticated plugin requests.
	 */
	const NONCE_ACTION = 'velocity_optimizer_admin';

	/**
	 * Capability required to manage the plugin.
	 *
	 * @return string
	 */
	public function capability() {
		return (string) apply_filters( 'velocity_optimizer_capability', 'manage_options' );
	}

	/**
	 * Determine whether the current user may manage the plugin.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( $this->capability() );
	}

	/**
	 * Create the admin request nonce.
	 *
	 * @return string
	 */
	public function create_nonce() {
		return wp_create_nonce( self::NONCE_ACTION );
	}

	/**
	 * Authorise an AJAX request or return a JSON error.
	 *
	 * @return void
	 */
	public function authorize_ajax() {
		$nonce_valid = check_ajax_referer( self::NONCE_ACTION, 'nonce', false );

		if ( ! $nonce_valid ) {
			wp_send_json_error(
				array( 'message' => __( 'Your security token expired. Refresh the page and try again.', 'velocity-optimizer' ) ),
				403
			);
		}

		if ( ! $this->can_manage() ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to perform this action.', 'velocity-optimizer' ) ),
				403
			);
		}
	}

	/**
	 * Authorise a regular admin request.
	 *
	 * @param string $nonce_action Nonce action.
	 * @param string $nonce_name   Request field name.
	 * @return void
	 */
	public function authorize_admin( $nonce_action, $nonce_name = '_wpnonce' ) {
		if ( ! $this->can_manage() ) {
			wp_die(
				esc_html__( 'You do not have permission to perform this action.', 'velocity-optimizer' ),
				esc_html__( 'Access denied', 'velocity-optimizer' ),
				array( 'response' => 403 )
			);
		}

		check_admin_referer( $nonce_action, $nonce_name );
	}
}
