<?php
/**
 * Plugin Name:       Velocity Optimizer
 * Description:       Clean WordPress database clutter, analyse database health, schedule maintenance, and purge supported caches from one lightweight dashboard.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Tested up to:      7.0
 * Author:            Rohit Patil
 * Author URI:        https://rohitpatil.rf.gd
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       velocity-optimizer
 * Domain Path:       /languages
 * Network:           true
 *
 * @package VelocityOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VELOCITY_OPTIMIZER_VERSION', '1.0.0' );
define( 'VELOCITY_OPTIMIZER_FILE', __FILE__ );
define( 'VELOCITY_OPTIMIZER_PATH', plugin_dir_path( __FILE__ ) );
define( 'VELOCITY_OPTIMIZER_URL', plugin_dir_url( __FILE__ ) );
define( 'VELOCITY_OPTIMIZER_BASENAME', plugin_basename( __FILE__ ) );

require_once VELOCITY_OPTIMIZER_PATH . 'includes/class-loader.php';

\VelocityOptimizer\Loader::register();

register_activation_hook( __FILE__, array( '\VelocityOptimizer\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\VelocityOptimizer\Activator', 'deactivate' ) );

/**
 * Return the main plugin instance.
 *
 * @return \VelocityOptimizer\Plugin
 */
function velocity_optimizer() {
	return \VelocityOptimizer\Plugin::instance();
}

add_action( 'plugins_loaded', 'velocity_optimizer', 5 );
