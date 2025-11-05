<?php
/**
 * Admin - Admin interface
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin class
 */
class Admin {

	/**
	 * Add menu pages
	 */
	public function add_menu_pages() {
		// Main menu
		add_menu_page(
			__( 'Teknup Mastering', 'teknup-mastering' ),
			__( 'Teknup Mastering', 'teknup-mastering' ),
			'manage_options',
			'teknup-mastering',
			array( $this, 'dashboard_page' ),
			'dashicons-format-audio',
			30
		);

		// Dashboard
		add_submenu_page(
			'teknup-mastering',
			__( 'Dashboard', 'teknup-mastering' ),
			__( 'Dashboard', 'teknup-mastering' ),
			'manage_options',
			'teknup-mastering',
			array( $this, 'dashboard_page' )
		);

		// Jobs
		add_submenu_page(
			'teknup-mastering',
			__( 'Jobs', 'teknup-mastering' ),
			__( 'Jobs', 'teknup-mastering' ),
			'manage_options',
			'teknup-mastering-jobs',
			array( $this, 'jobs_page' )
		);

		// Settings
		add_submenu_page(
			'teknup-mastering',
			__( 'Settings', 'teknup-mastering' ),
			__( 'Settings', 'teknup-mastering' ),
			'manage_options',
			'teknup-mastering-settings',
			array( $this, 'settings_page' )
		);

		// Logs
		add_submenu_page(
			'teknup-mastering',
			__( 'Logs', 'teknup-mastering' ),
			__( 'Logs', 'teknup-mastering' ),
			'manage_options',
			'teknup-mastering-logs',
			array( $this, 'logs_page' )
		);
	}

	/**
	 * Enqueue admin styles
	 */
	public function enqueue_styles() {
		$screen = get_current_screen();

		if ( strpos( $screen->id, 'teknup-mastering' ) !== false ) {
			wp_enqueue_style(
				'teknup-mastering-admin',
				TEKNUP_MASTERING_PLUGIN_URL . 'admin/css/admin.css',
				array(),
				TEKNUP_MASTERING_VERSION
			);
		}
	}

	/**
	 * Enqueue admin scripts
	 */
	public function enqueue_scripts() {
		$screen = get_current_screen();

		if ( strpos( $screen->id, 'teknup-mastering' ) !== false ) {
			wp_enqueue_script(
				'teknup-mastering-admin',
				TEKNUP_MASTERING_PLUGIN_URL . 'admin/js/admin.js',
				array( 'jquery' ),
				TEKNUP_MASTERING_VERSION,
				true
			);

			wp_localize_script( 'teknup-mastering-admin', 'teknupMastering', array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'teknup_mastering_admin' ),
			) );
		}
	}

	/**
	 * Dashboard page
	 */
	public function dashboard_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle settings save
		if ( isset( $_POST['teknup_save_settings'] ) && check_admin_referer( 'teknup_mastering_settings' ) ) {
			$this->save_settings();
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved successfully.', 'teknup-mastering' ) . '</p></div>';
		}

		// Get statistics
		$job_manager = new Job_Manager();
		$stats = $job_manager->get_statistics();

		// Get WooCommerce stats
		$total_users = count_users();
		$active_subscriptions = $this->get_active_subscriptions_count();

		include TEKNUP_MASTERING_PLUGIN_DIR . 'admin/partials/dashboard.php';
	}

	/**
	 * Jobs page
	 */
	public function jobs_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$job_manager = new Job_Manager();

		// Get filter parameters
		$status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
		$user_id = isset( $_GET['user_id'] ) ? intval( $_GET['user_id'] ) : '';
		$paged = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
		$per_page = 50;

		$args = array(
			'status'  => $status,
			'user_id' => $user_id,
			'limit'   => $per_page,
			'offset'  => ( $paged - 1 ) * $per_page,
		);

		$jobs = $job_manager->get_all_jobs( $args );

		include TEKNUP_MASTERING_PLUGIN_DIR . 'admin/partials/jobs.php';
	}

	/**
	 * Settings page
	 */
	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle settings save
		if ( isset( $_POST['teknup_save_settings'] ) && check_admin_referer( 'teknup_mastering_settings' ) ) {
			$this->save_settings();
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved successfully.', 'teknup-mastering' ) . '</p></div>';
		}

		// Handle API test
		if ( isset( $_POST['teknup_test_api'] ) && check_admin_referer( 'teknup_mastering_test_api' ) ) {
			$this->test_api_connection();
		}

		$dolby_api_key = get_option( 'teknup_mastering_dolby_api_key', '' );
		$max_file_size = get_option( 'teknup_mastering_max_file_size', 500 );
		$default_intensity = get_option( 'teknup_mastering_default_intensity', 'medium' );
		$default_lufs = get_option( 'teknup_mastering_default_lufs', -14.0 );
		$cleanup_days = get_option( 'teknup_mastering_cleanup_days', 30 );
		$debug_mode = get_option( 'teknup_mastering_debug_mode', false );

		include TEKNUP_MASTERING_PLUGIN_DIR . 'admin/partials/settings.php';
	}

	/**
	 * Logs page
	 */
	public function logs_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle clear logs
		if ( isset( $_POST['teknup_clear_logs'] ) && check_admin_referer( 'teknup_mastering_clear_logs' ) ) {
			update_option( 'teknup_mastering_logs', array() );
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Logs cleared successfully.', 'teknup-mastering' ) . '</p></div>';
		}

		$logs = get_option( 'teknup_mastering_logs', array() );
		$filter_level = isset( $_GET['level'] ) ? sanitize_text_field( $_GET['level'] ) : '';

		if ( $filter_level ) {
			$logs = array_filter( $logs, function( $log ) use ( $filter_level ) {
				return $log['level'] === $filter_level;
			} );
		}

		include TEKNUP_MASTERING_PLUGIN_DIR . 'admin/partials/logs.php';
	}

	/**
	 * Save settings
	 */
	private function save_settings() {
		update_option( 'teknup_mastering_dolby_api_key', sanitize_text_field( $_POST['dolby_api_key'] ) );
		update_option( 'teknup_mastering_max_file_size', intval( $_POST['max_file_size'] ) );
		update_option( 'teknup_mastering_default_intensity', sanitize_text_field( $_POST['default_intensity'] ) );
		update_option( 'teknup_mastering_default_lufs', floatval( $_POST['default_lufs'] ) );
		update_option( 'teknup_mastering_cleanup_days', intval( $_POST['cleanup_days'] ) );
		update_option( 'teknup_mastering_debug_mode', isset( $_POST['debug_mode'] ) ? true : false );
	}

	/**
	 * Test API connection
	 */
	private function test_api_connection() {
		$dolby_api = new Dolby_Api();
		$result = $dolby_api->test_connection();

		if ( is_wp_error( $result ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
		} else {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'API connection successful!', 'teknup-mastering' ) . '</p></div>';
		}
	}

	/**
	 * Get active subscriptions count
	 *
	 * @return int Count.
	 */
	private function get_active_subscriptions_count() {
		if ( ! function_exists( 'wcs_get_subscriptions' ) ) {
			return 0;
		}

		$subscriptions = wcs_get_subscriptions( array(
			'subscriptions_per_page' => -1,
			'subscription_status'    => 'active',
		) );

		return count( $subscriptions );
	}
}
