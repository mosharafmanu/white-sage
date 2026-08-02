<?php
/**
 * Plugin Name:       White Sage Elementor Widgets
 * Description:       Custom Elementor widgets for the White Sage project — multi-source video and breadcrumbs. Ported from the mosharaf-core ACF theme's component library.
 * Plugin URI:        https://mosharafmanu.com/
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Mosharaf Hossain
 * Author URI:        https://mosharafmanu.com/
 * Text Domain:       white-sage-elementor-widgets
 *
 * @package WhiteSageElementorWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WSEW_VERSION', '1.1.0' );
define( 'WSEW_FILE', __FILE__ );
define( 'WSEW_PATH', plugin_dir_path( __FILE__ ) );
define( 'WSEW_URL', plugin_dir_url( __FILE__ ) );
define( 'WSEW_MIN_ELEMENTOR_VERSION', '3.5.0' );
define( 'WSEW_MIN_PHP_VERSION', '7.4' );

require_once WSEW_PATH . 'includes/class-plugin.php';

/**
 * Boot the plugin once every other plugin has loaded, so the Elementor
 * class exists (or doesn't) by the time we check for it.
 */
function white_sage_elementor_widgets() {
	return \WhiteSageElementorWidgets\Plugin::instance();
}
add_action( 'plugins_loaded', 'white_sage_elementor_widgets' );
