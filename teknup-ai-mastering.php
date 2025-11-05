<?php
/**
 * Plugin Name: Teknup AI Mastering
 * Plugin URI: https://teknup.com
 * Description: Plugin WordPress complet pour un service SaaS de mastering audio professionnel avec intégration Dolby.io
 * Version: 1.0.0
 * Author: Teknup
 * Author URI: https://teknup.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: teknup-mastering
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 8.0
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Plugin version
 */
define( 'TEKNUP_MASTERING_VERSION', '1.0.0' );

/**
 * Plugin paths
 */
define( 'TEKNUP_MASTERING_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TEKNUP_MASTERING_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TEKNUP_MASTERING_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Upload directory constants
 */
define( 'TEKNUP_MASTERING_UPLOAD_DIR', WP_CONTENT_DIR . '/uploads/teknup-mastering' );
define( 'TEKNUP_MASTERING_ORIGINAL_DIR', TEKNUP_MASTERING_UPLOAD_DIR . '/original' );
define( 'TEKNUP_MASTERING_MASTERED_DIR', TEKNUP_MASTERING_UPLOAD_DIR . '/mastered' );

/**
 * Database table name
 */
global $wpdb;
define( 'TEKNUP_MASTERING_TABLE', $wpdb->prefix . 'teknup_mastering_jobs' );

/**
 * Autoloader
 */
spl_autoload_register( function ( $class ) {
	$prefix = 'Teknup_Mastering\\';
	$base_dir = TEKNUP_MASTERING_PLUGIN_DIR . 'includes/';

	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative_class = substr( $class, $len );
	$file = $base_dir . 'class-' . strtolower( str_replace( '_', '-', $relative_class ) ) . '.php';

	if ( file_exists( $file ) ) {
		require $file;
	}
} );

/**
 * Activation hook
 */
function teknup_mastering_activate() {
	require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-activator.php';
	Teknup_Mastering\Activator::activate();
}
register_activation_hook( __FILE__, 'teknup_mastering_activate' );

/**
 * Deactivation hook
 */
function teknup_mastering_deactivate() {
	require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-deactivator.php';
	Teknup_Mastering\Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'teknup_mastering_deactivate' );

/**
 * Check WooCommerce and WooCommerce Subscriptions dependencies
 */
function teknup_mastering_check_dependencies() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function() {
			echo '<div class="error"><p>' . esc_html__( 'Teknup AI Mastering requires WooCommerce to be installed and active.', 'teknup-mastering' ) . '</p></div>';
		} );
		return false;
	}

	if ( ! class_exists( 'WC_Subscriptions' ) ) {
		add_action( 'admin_notices', function() {
			echo '<div class="error"><p>' . esc_html__( 'Teknup AI Mastering requires WooCommerce Subscriptions to be installed and active.', 'teknup-mastering' ) . '</p></div>';
		} );
		return false;
	}

	return true;
}

/**
 * Initialize the plugin
 */
function teknup_mastering_init() {
	if ( ! teknup_mastering_check_dependencies() ) {
		return;
	}

	require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-teknup-mastering.php';
	$plugin = Teknup_Mastering\Teknup_Mastering::get_instance();
	$plugin->run();
}
add_action( 'plugins_loaded', 'teknup_mastering_init' );
