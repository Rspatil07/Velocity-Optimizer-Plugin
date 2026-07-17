<?php
/**
 * Shared application header.
 *
 * Expected variables: $page_title, $page_description, $active_page.
 *
 * @package VelocityOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<header class="vo-app-header">
	<div class="vo-brand-row">
		<div class="vo-brand">
			<span class="vo-logo" aria-hidden="true">
				<?php echo wp_kses( \VelocityOptimizer\Helpers::icon( 'database' ), \VelocityOptimizer\Helpers::svg_kses() ); ?>
			</span>
			<div>
				<span class="vo-eyebrow"><?php esc_html_e( 'Velocity Optimizer', 'velocity-optimizer' ); ?></span>
				<h1><?php echo esc_html( $page_title ); ?></h1>
				<p><?php echo esc_html( $page_description ); ?></p>
			</div>
		</div>
		<button class="vo-icon-button vo-theme-toggle" type="button" aria-label="<?php esc_attr_e( 'Toggle colour mode', 'velocity-optimizer' ); ?>" title="<?php esc_attr_e( 'Toggle colour mode', 'velocity-optimizer' ); ?>">
			<span class="vo-theme-icon" aria-hidden="true">◐</span>
		</button>
	</div>
	<nav class="vo-nav" aria-label="<?php esc_attr_e( 'Velocity Optimizer navigation', 'velocity-optimizer' ); ?>">
		<a class="<?php echo 'dashboard' === $active_page ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=velocity-optimizer' ) ); ?>"><?php esc_html_e( 'Dashboard', 'velocity-optimizer' ); ?></a>
		<a class="<?php echo 'settings' === $active_page ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=velocity-optimizer-settings' ) ); ?>"><?php esc_html_e( 'Settings & History', 'velocity-optimizer' ); ?></a>
		<a class="<?php echo 'system' === $active_page ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=velocity-optimizer-system' ) ); ?>"><?php esc_html_e( 'System Information', 'velocity-optimizer' ); ?></a>
	</nav>
</header>

