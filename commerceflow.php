<?php
/**
 * Plugin Name: CommerceFlow
 * Plugin URI: https://example.com
 * Description: A modular WooCommerce extension for dynamic pricing, B2B access, student pricing and advanced commerce features.
 * Version: 1.0.0
 * Author: Mohimen
 * License: GPL v2 or later
 * Text Domain: commerceflow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Constants
 */
define( 'CF_VERSION', '1.0.0' );
define( 'CF_PLUGIN_FILE', __FILE__ );
define( 'CF_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'CF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load Loader Class
 */
require_once CF_PLUGIN_PATH . 'inc/class-loader.php';

/**
 * Initialize Plugin
 */
function commerceflow_init() {
	return CF_Loader::instance();
}

commerceflow_init();