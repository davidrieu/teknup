<?php
/**
 * Plugin activation handler
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activator class
 */
class Activator {

	/**
	 * Activate the plugin
	 */
	public static function activate() {
		self::create_database_table();
		self::create_upload_directories();
		self::create_htaccess_protection();
		self::set_default_options();
		self::schedule_cron_jobs();
		self::flush_rewrite_rules();
	}

	/**
	 * Create database table
	 */
	private static function create_database_table() {
		global $wpdb;

		$table_name = TEKNUP_MASTERING_TABLE;
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS $table_name (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			dolby_job_id varchar(255) DEFAULT NULL,
			original_filename varchar(255) NOT NULL,
			original_file_path varchar(500) NOT NULL,
			mastered_file_path varchar(500) DEFAULT NULL,
			status varchar(50) NOT NULL DEFAULT 'pending',
			intensity varchar(50) DEFAULT 'medium',
			genre varchar(100) DEFAULT NULL,
			target_lufs decimal(5,2) DEFAULT NULL,
			file_size bigint(20) DEFAULT NULL,
			duration decimal(10,2) DEFAULT NULL,
			error_message text DEFAULT NULL,
			metadata longtext DEFAULT NULL,
			created_at datetime NOT NULL,
			uploaded_at datetime DEFAULT NULL,
			processing_started_at datetime DEFAULT NULL,
			completed_at datetime DEFAULT NULL,
			downloaded_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY status (status),
			KEY dolby_job_id (dolby_job_id),
			KEY created_at (created_at)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $sql );
	}

	/**
	 * Create upload directories
	 */
	private static function create_upload_directories() {
		$directories = array(
			TEKNUP_MASTERING_UPLOAD_DIR,
			TEKNUP_MASTERING_ORIGINAL_DIR,
			TEKNUP_MASTERING_MASTERED_DIR,
		);

		foreach ( $directories as $dir ) {
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
				chmod( $dir, 0755 );
			}
		}
	}

	/**
	 * Create .htaccess file to protect direct access
	 */
	private static function create_htaccess_protection() {
		$htaccess_file = TEKNUP_MASTERING_UPLOAD_DIR . '/.htaccess';

		if ( ! file_exists( $htaccess_file ) ) {
			$htaccess_content = "# Teknup Mastering - Protect files from direct access\n";
			$htaccess_content .= "Order Deny,Allow\n";
			$htaccess_content .= "Deny from all\n";
			$htaccess_content .= "<FilesMatch '\.(php)$'>\n";
			$htaccess_content .= "Allow from all\n";
			$htaccess_content .= "</FilesMatch>\n";

			file_put_contents( $htaccess_file, $htaccess_content );
		}

		// Create index.php files
		$index_files = array(
			TEKNUP_MASTERING_UPLOAD_DIR . '/index.php',
			TEKNUP_MASTERING_ORIGINAL_DIR . '/index.php',
			TEKNUP_MASTERING_MASTERED_DIR . '/index.php',
		);

		foreach ( $index_files as $index_file ) {
			if ( ! file_exists( $index_file ) ) {
				file_put_contents( $index_file, "<?php\n// Silence is golden.\n" );
			}
		}
	}

	/**
	 * Set default plugin options
	 */
	private static function set_default_options() {
		$defaults = array(
			'teknup_mastering_dolby_api_key' => '',
			'teknup_mastering_max_file_size' => 500, // MB
			'teknup_mastering_default_intensity' => 'medium',
			'teknup_mastering_default_lufs' => -14.0,
			'teknup_mastering_cleanup_days' => 30,
			'teknup_mastering_debug_mode' => false,
			'teknup_mastering_version' => TEKNUP_MASTERING_VERSION,
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key ) ) {
				add_option( $key, $value );
			}
		}
	}

	/**
	 * Schedule cron jobs
	 */
	private static function schedule_cron_jobs() {
		// Add custom 5-minute schedule if not exists
		add_filter( 'cron_schedules', function( $schedules ) {
			if ( ! isset( $schedules['five_minutes'] ) ) {
				$schedules['five_minutes'] = array(
					'interval' => 300,
					'display'  => __( 'Every 5 Minutes', 'teknup-mastering' ),
				);
			}
			return $schedules;
		} );

		// Schedule check pending jobs every 5 minutes
		if ( ! wp_next_scheduled( 'teknup_mastering_check_pending_jobs' ) ) {
			wp_schedule_event( time(), 'five_minutes', 'teknup_mastering_check_pending_jobs' );
		}

		// Schedule cleanup old files daily
		if ( ! wp_next_scheduled( 'teknup_mastering_cleanup_old_files' ) ) {
			wp_schedule_event( time(), 'daily', 'teknup_mastering_cleanup_old_files' );
		}

		// Schedule cleanup old jobs daily
		if ( ! wp_next_scheduled( 'teknup_mastering_cleanup_old_jobs' ) ) {
			wp_schedule_event( time(), 'daily', 'teknup_mastering_cleanup_old_jobs' );
		}
	}

	/**
	 * Flush rewrite rules for custom endpoints
	 */
	private static function flush_rewrite_rules() {
		// Add endpoints
		add_rewrite_endpoint( 'teknup-upload', EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( 'teknup-dashboard', EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( 'teknup-history', EP_ROOT | EP_PAGES );

		flush_rewrite_rules();
	}
}
