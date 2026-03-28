<?php
/**
 * Plugin Name: SPW Converter
 * Plugin URI: https://example.com/spw-converter
 * Description: Converts legacy InmoTech shortcodes to modern HTML5 data-attribute format with configurable mappings and AI-assisted suggestions.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: spw-converter
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 *
 * @package SPW_Converter
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Plugin version.
 */
define( 'SPW_CONVERTER_VERSION', '1.2.4' );

/**
 * Plugin directory path.
 */
define( 'SPW_CONVERTER_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'SPW_CONVERTER_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'SPW_CONVERTER_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Database table prefix for plugin tables.
 */
define( 'SPW_CONVERTER_TABLE_PREFIX', 'spw_' );

/**
 * Autoloader for plugin classes.
 *
 * @param string $class_name The class name to load.
 */
spl_autoload_register( function ( $class_name ) {
    // Only handle our namespace.
    if ( strpos( $class_name, 'SPW_' ) !== 0 ) {
        return;
    }

    // Map class prefixes to directories.
    $class_map = array(
        'SPW_Admin_'     => 'includes/Admin/',
        'SPW_Database_'  => 'includes/Database/',
        'SPW_Parser_'    => 'includes/Parser/',
        'SPW_Converter_' => 'includes/Converter/',
        'SPW_Mapping_'   => 'includes/Mapping/',
        'SPW_AI_'        => 'includes/AI/',
        'SPW_Utils_'     => 'includes/Utils/',
    );

    $file_path = null;

    // Check mapped directories first.
    foreach ( $class_map as $prefix => $directory ) {
        if ( strpos( $class_name, $prefix ) === 0 ) {
            $file_name = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';
            $file_path = SPW_CONVERTER_PATH . $directory . $file_name;
            break;
        }
    }

    // Default to includes directory.
    if ( null === $file_path ) {
        $file_name = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';
        $file_path = SPW_CONVERTER_PATH . 'includes/' . $file_name;
    }

    if ( file_exists( $file_path ) ) {
        require_once $file_path;
    }
} );

/**
 * The code that runs during plugin activation.
 */
function spw_converter_activate() {
    require_once SPW_CONVERTER_PATH . 'includes/class-spw-activator.php';
    SPW_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function spw_converter_deactivate() {
    require_once SPW_CONVERTER_PATH . 'includes/class-spw-deactivator.php';
    SPW_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'spw_converter_activate' );
register_deactivation_hook( __FILE__, 'spw_converter_deactivate' );

/**
 * Begins execution of the plugin.
 *
 * @since 1.0.0
 */
function spw_converter_run() {
    $plugin = SPW_Converter::get_instance();
    $plugin->run();
}

// Initialize the plugin after WordPress has loaded.
add_action( 'plugins_loaded', 'spw_converter_run' );
