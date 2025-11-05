<?php
/**
 * Uninstall script
 * Fired when the plugin is uninstalled
 *
 * @package Teknup_Mastering
 */

// If uninstall not called from WordPress, exit
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Define constants if not already defined
if ( ! defined( 'TEKNUP_MASTERING_TABLE' ) ) {
	define( 'TEKNUP_MASTERING_TABLE', $wpdb->prefix . 'teknup_mastering_jobs' );
}

if ( ! defined( 'TEKNUP_MASTERING_UPLOAD_DIR' ) ) {
	define( 'TEKNUP_MASTERING_UPLOAD_DIR', WP_CONTENT_DIR . '/uploads/teknup-mastering' );
}

/**
 * Delete all plugin options
 */
function teknup_mastering_delete_options() {
	$options = array(
		'teknup_mastering_dolby_api_key',
		'teknup_mastering_max_file_size',
		'teknup_mastering_default_intensity',
		'teknup_mastering_default_lufs',
		'teknup_mastering_cleanup_days',
		'teknup_mastering_debug_mode',
		'teknup_mastering_version',
		'teknup_mastering_logs',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}
}

/**
 * Delete database table
 */
function teknup_mastering_delete_table() {
	global $wpdb;
	$table_name = TEKNUP_MASTERING_TABLE;

	$wpdb->query( "DROP TABLE IF EXISTS $table_name" );
}

/**
 * Delete all user meta
 */
function teknup_mastering_delete_user_meta() {
	global $wpdb;

	$wpdb->delete(
		$wpdb->usermeta,
		array( 'meta_key' => 'teknup_free_trial_used' ),
		array( '%s' )
	);
}

/**
 * Delete all transients
 */
function teknup_mastering_delete_transients() {
	global $wpdb;

	$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_teknup_%' OR option_name LIKE '_transient_timeout_teknup_%'" );
}

/**
 * Delete upload directory and all files
 */
function teknup_mastering_delete_files() {
	$upload_dir = TEKNUP_MASTERING_UPLOAD_DIR;

	if ( ! file_exists( $upload_dir ) ) {
		return;
	}

	// Recursively delete directory
	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $upload_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);

	foreach ( $files as $fileinfo ) {
		$todo = ( $fileinfo->isDir() ? 'rmdir' : 'unlink' );
		$todo( $fileinfo->getRealPath() );
	}

	rmdir( $upload_dir );
}

/**
 * Unschedule cron jobs
 */
function teknup_mastering_unschedule_crons() {
	$cron_hooks = array(
		'teknup_mastering_check_pending_jobs',
		'teknup_mastering_cleanup_old_files',
		'teknup_mastering_cleanup_old_jobs',
	);

	foreach ( $cron_hooks as $hook ) {
		$timestamp = wp_next_scheduled( $hook );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, $hook );
		}
	}
}

// Execute uninstall
teknup_mastering_delete_options();
teknup_mastering_delete_table();
teknup_mastering_delete_user_meta();
teknup_mastering_delete_transients();
teknup_mastering_delete_files();
teknup_mastering_unschedule_crons();

// Clear any cached data
wp_cache_flush();
