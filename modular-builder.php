<?php
/**
 * Plugin Name:       Modular Builder
 * Plugin URI:        https://modularbuilder.io
 * Description:       Professional visual page builder for WordPress.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      8.0
 * Author:            Modular Builder
 * Author URI:        https://modularbuilder.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       modular-builder
 * Domain Path:       /languages
 *
 * @package ModularBuilder
 */

declare( strict_types=1 );

namespace ModularBuilder;

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'MODULAR_BUILDER_VERSION', '0.1.0' );
define( 'MODULAR_BUILDER_PLUGIN_FILE', __FILE__ );
define( 'MODULAR_BUILDER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MODULAR_BUILDER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MODULAR_BUILDER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Autoloader (dev: Composer; production: own PSR-4 loader).
if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
} else {
	require_once __DIR__ . '/src/autoload.php';
}

// Activation / deactivation hooks.
register_activation_hook( __FILE__, array( 'ModularBuilder\\Core\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ModularBuilder\\Core\\Deactivator', 'deactivate' ) );

// Bootstrap.
Core\Plugin::instance()->boot();
