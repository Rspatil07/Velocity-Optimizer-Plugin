<?php
/**
 * WordPress admin toolbar integration.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a one-click cache purge menu to the admin bar.
 */
final class Toolbar {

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
	 * @param Settings $settings Settings service.
	 * @param Security $security Security service.
	 */
	public function __construct( Settings $settings, Security $security ) {
		$this->settings = $settings;
		$this->security = $security;
	}

	/**
	 * Register toolbar hook.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_bar_menu', array( $this, 'add_nodes' ), 90 );
	}

	/**
	 * Add parent and purge nodes.
	 *
	 * @param \WP_Admin_Bar $admin_bar Admin bar instance.
	 * @return void
	 */
	public function add_nodes( $admin_bar ) {
		if ( ! is_admin_bar_showing() || ! $this->security->can_manage() || ! $this->settings->get_value( 'toolbar_enabled', true ) ) {
			return;
		}

		$admin_bar->add_node(
			array(
				'id'    => 'velocity-optimizer',
				'title' => '<span class="vo-toolbar-mark" aria-hidden="true"></span><span class="vo-toolbar-label">' . esc_html__( 'Velocity Optimizer', 'velocity-optimizer' ) . '</span>',
				'href'  => admin_url( 'admin.php?page=velocity-optimizer' ),
				'meta'  => array( 'title' => __( 'Open Velocity Optimizer', 'velocity-optimizer' ) ),
			)
		);

		$admin_bar->add_node(
			array(
				'id'     => 'velocity-optimizer-purge',
				'parent' => 'velocity-optimizer',
				'title'  => esc_html__( 'Purge Entire Cache', 'velocity-optimizer' ),
				'href'   => '#',
				'meta'   => array(
					'class' => 'velocity-optimizer-toolbar-purge',
					'title' => __( 'Purge every detected cache layer', 'velocity-optimizer' ),
				),
			)
		);
	}
}
