<?php
/**
 * Small, dismiss-on-view admin notifications.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Displays lifecycle notices without persistent dashboard noise.
 */
final class Notifications {

	/**
	 * Security service.
	 *
	 * @var Security
	 */
	private $security;

	/**
	 * Constructor.
	 *
	 * @param Security $security Security service.
	 */
	public function __construct( Security $security ) {
		$this->security = $security;
	}

	/**
	 * Register notice hook.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'activation_notice' ) );
	}

	/**
	 * Show a one-time post-activation reminder.
	 *
	 * @return void
	 */
	public function activation_notice() {
		if ( ! $this->security->can_manage() || ! get_transient( 'velocity_optimizer_activated' ) ) {
			return;
		}

		delete_transient( 'velocity_optimizer_activated' );
		$url = admin_url( 'admin.php?page=velocity-optimizer' );
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: %s: dashboard URL. */
						__( 'Velocity Optimizer is ready. <a href="%s">Review the database analysis</a> and create a backup before your first cleanup.', 'velocity-optimizer' ),
						esc_url( $url )
					)
				);
				?>
			</p>
		</div>
		<?php
	}
}

