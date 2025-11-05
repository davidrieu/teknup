<?php
/**
 * Main plugin class
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Teknup_Mastering Class
 */
class Teknup_Mastering {

	/**
	 * Plugin instance
	 *
	 * @var Teknup_Mastering
	 */
	private static $instance = null;

	/**
	 * File Manager instance
	 *
	 * @var File_Manager
	 */
	public $file_manager;

	/**
	 * Job Manager instance
	 *
	 * @var Job_Manager
	 */
	public $job_manager;

	/**
	 * Dolby API instance
	 *
	 * @var Dolby_Api
	 */
	public $dolby_api;

	/**
	 * Subscription Manager instance
	 *
	 * @var Subscription_Manager
	 */
	public $subscription_manager;

	/**
	 * Email Manager instance
	 *
	 * @var Email_Manager
	 */
	public $email_manager;

	/**
	 * REST API instance
	 *
	 * @var Rest_Api
	 */
	public $rest_api;

	/**
	 * Admin instance
	 *
	 * @var Admin
	 */
	public $admin;

	/**
	 * Public instance
	 *
	 * @var Frontend
	 */
	public $frontend;

	/**
	 * Get instance
	 *
	 * @return Teknup_Mastering
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_components();
	}

	/**
	 * Load dependencies
	 */
	private function load_dependencies() {
		require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-file-manager.php';
		require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-job-manager.php';
		require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-dolby-api.php';
		require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-subscription-manager.php';
		require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-email-manager.php';
		require_once TEKNUP_MASTERING_PLUGIN_DIR . 'includes/class-rest-api.php';
		require_once TEKNUP_MASTERING_PLUGIN_DIR . 'admin/class-admin.php';
		require_once TEKNUP_MASTERING_PLUGIN_DIR . 'public/class-frontend.php';
	}

	/**
	 * Initialize components
	 */
	private function init_components() {
		$this->file_manager = new File_Manager();
		$this->job_manager = new Job_Manager();
		$this->dolby_api = new Dolby_Api();
		$this->subscription_manager = new Subscription_Manager();
		$this->email_manager = new Email_Manager();
		$this->rest_api = new Rest_Api();
		$this->admin = new Admin();
		$this->frontend = new Frontend();
	}

	/**
	 * Run the plugin
	 */
	public function run() {
		// Register REST API
		add_action( 'rest_api_init', array( $this->rest_api, 'register_routes' ) );

		// Register admin hooks
		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this->admin, 'add_menu_pages' ) );
			add_action( 'admin_enqueue_scripts', array( $this->admin, 'enqueue_styles' ) );
			add_action( 'admin_enqueue_scripts', array( $this->admin, 'enqueue_scripts' ) );
		}

		// Register public hooks
		add_action( 'wp_enqueue_scripts', array( $this->frontend, 'enqueue_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this->frontend, 'enqueue_scripts' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this->frontend, 'add_my_account_menu_items' ) );
		add_action( 'init', array( $this->frontend, 'add_my_account_endpoints' ) );
		add_action( 'woocommerce_account_teknup-upload_endpoint', array( $this->frontend, 'upload_endpoint_content' ) );
		add_action( 'woocommerce_account_teknup-dashboard_endpoint', array( $this->frontend, 'dashboard_endpoint_content' ) );
		add_action( 'woocommerce_account_teknup-history_endpoint', array( $this->frontend, 'history_endpoint_content' ) );

		// Register cron hooks
		add_action( 'teknup_mastering_check_pending_jobs', array( $this->job_manager, 'check_pending_jobs' ) );
		add_action( 'teknup_mastering_cleanup_old_files', array( $this->file_manager, 'cleanup_old_files' ) );
		add_action( 'teknup_mastering_cleanup_old_jobs', array( $this->job_manager, 'cleanup_old_jobs' ) );

		// Register subscription hooks
		add_action( 'woocommerce_subscription_renewal_payment_complete', array( $this->subscription_manager, 'reset_monthly_counter' ) );
		add_action( 'woocommerce_subscription_status_cancelled', array( $this->subscription_manager, 'handle_cancellation' ) );
		add_action( 'woocommerce_subscription_status_expired', array( $this->subscription_manager, 'handle_expiration' ) );
	}

	/**
	 * Log message
	 *
	 * @param string $message Message to log.
	 * @param string $level Log level (info, warning, error).
	 */
	public static function log( $message, $level = 'info' ) {
		$debug_mode = get_option( 'teknup_mastering_debug_mode', false );

		if ( ! $debug_mode ) {
			return;
		}

		$log_entry = array(
			'timestamp' => current_time( 'mysql' ),
			'level'     => $level,
			'message'   => $message,
		);

		$logs = get_option( 'teknup_mastering_logs', array() );
		array_unshift( $logs, $log_entry );

		// Keep only last 1000 entries
		$logs = array_slice( $logs, 0, 1000 );

		update_option( 'teknup_mastering_logs', $logs );

		// Also log to error_log if error level
		if ( 'error' === $level ) {
			error_log( 'Teknup Mastering: ' . $message );
		}
	}
}
