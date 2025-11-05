<?php
/**
 * Plugin deactivation handler
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deactivator class
 */
class Deactivator {

	/**
	 * Deactivate the plugin
	 */
	public static function deactivate() {
		self::unschedule_cron_jobs();
		flush_rewrite_rules();
	}

	/**
	 * Unschedule all cron jobs
	 */
	private static function unschedule_cron_jobs() {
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
}
