<?php
/**
 * WordPress dashboard health widget.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a compact site-health summary to the WordPress dashboard.
 */
final class Dashboard_Widget {

	/**
	 * Health service.
	 *
	 * @var Health
	 */
	private $health;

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
	 * @param Health   $health   Health service.
	 * @param Settings $settings Settings service.
	 * @param Security $security Security service.
	 */
	public function __construct( Health $health, Settings $settings, Security $security ) {
		$this->health   = $health;
		$this->settings = $settings;
		$this->security = $security;
	}

	/**
	 * Register widget hook.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_dashboard_setup', array( $this, 'add_widget' ) );
	}

	/**
	 * Register the widget when enabled and authorised.
	 *
	 * @return void
	 */
	public function add_widget() {
		if ( ! $this->security->can_manage() || ! $this->settings->get_value( 'dashboard_widget', true ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'velocity_optimizer_health_widget',
			__( 'Velocity Optimizer Health', 'velocity-optimizer' ),
			array( $this, 'render' )
		);
	}

	/**
	 * Render the widget body.
	 *
	 * @return void
	 */
	public function render() {
		$snapshot = $this->health->snapshot();
		?>
		<div style="display:flex;align-items:center;gap:16px;margin:8px 0 14px;">
			<div style="width:58px;height:58px;border-radius:50%;display:grid;place-items:center;background:#eef2ff;color:#4f46e5;font-size:20px;font-weight:700;">
				<?php echo esc_html( $snapshot['health_score'] ); ?>
			</div>
			<div>
				<strong style="font-size:15px;"><?php echo esc_html( $snapshot['health_label'] ); ?></strong>
				<p style="margin:4px 0 0;color:#646970;">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: issue count, 2: database size. */
							__( '%1$s cleanup candidates · %2$s database', 'velocity-optimizer' ),
							number_format_i18n( $snapshot['total_issues'] ),
							$snapshot['database_size_label']
						)
					);
					?>
				</p>
			</div>
		</div>
		<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=velocity-optimizer' ) ); ?>"><?php esc_html_e( 'Open Optimizer', 'velocity-optimizer' ); ?></a>
		<?php
	}
}

