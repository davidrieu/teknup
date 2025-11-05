<?php
/**
 * REST API - WordPress REST API endpoints
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rest_Api class
 */
class Rest_Api {

	/**
	 * API namespace
	 *
	 * @var string
	 */
	private $namespace = 'teknup-mastering/v1';

	/**
	 * Register REST API routes
	 */
	public function register_routes() {
		// Get user usage and limits
		register_rest_route( $this->namespace, '/usage', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_usage' ),
			'permission_callback' => array( $this, 'user_is_logged_in' ),
		) );

		// Upload file
		register_rest_route( $this->namespace, '/upload', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'upload_file' ),
			'permission_callback' => array( $this, 'user_is_logged_in' ),
		) );

		// Create job
		register_rest_route( $this->namespace, '/job', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'create_job' ),
			'permission_callback' => array( $this, 'user_is_logged_in' ),
		) );

		// Get job status
		register_rest_route( $this->namespace, '/job/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_job' ),
			'permission_callback' => array( $this, 'user_is_logged_in' ),
		) );

		// Get user jobs
		register_rest_route( $this->namespace, '/jobs', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_jobs' ),
			'permission_callback' => array( $this, 'user_is_logged_in' ),
		) );

		// Delete job
		register_rest_route( $this->namespace, '/job/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( $this, 'delete_job' ),
			'permission_callback' => array( $this, 'user_is_logged_in' ),
		) );

		// Download file (secure with token)
		register_rest_route( $this->namespace, '/download/(?P<token>[a-zA-Z0-9]+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'download_file' ),
			'permission_callback' => '__return_true',
		) );

		// Serve file for Dolby (temporary URL with token)
		register_rest_route( $this->namespace, '/file/(?P<token>[a-zA-Z0-9]+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'serve_file' ),
			'permission_callback' => '__return_true',
		) );

		// Webhook endpoint for Dolby callbacks
		register_rest_route( $this->namespace, '/webhook', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle_webhook' ),
			'permission_callback' => '__return_true',
		) );
	}

	/**
	 * Check if user is logged in
	 *
	 * @return bool
	 */
	public function user_is_logged_in() {
		return is_user_logged_in();
	}

	/**
	 * Get user usage
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function get_usage( $request ) {
		$user_id = get_current_user_id();
		$subscription_manager = new Subscription_Manager();

		$usage = $subscription_manager->get_user_usage( $user_id );

		return rest_ensure_response( $usage );
	}

	/**
	 * Upload file
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function upload_file( $request ) {
		$user_id = get_current_user_id();

		// Check if user can upload
		$subscription_manager = new Subscription_Manager();
		$can_upload = $subscription_manager->can_user_upload( $user_id );

		if ( is_wp_error( $can_upload ) ) {
			return $can_upload;
		}

		// Get uploaded file
		$files = $request->get_file_params();

		if ( empty( $files['file'] ) ) {
			return new \WP_Error( 'no_file', __( 'No file provided.', 'teknup-mastering' ), array( 'status' => 400 ) );
		}

		$file = $files['file'];

		// Save file
		$file_manager = new File_Manager();
		$result = $file_manager->save_uploaded_file( $file, $user_id );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( array(
			'success'  => true,
			'file'     => $result,
		) );
	}

	/**
	 * Create job
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function create_job( $request ) {
		$user_id = get_current_user_id();

		// Check if user can upload
		$subscription_manager = new Subscription_Manager();
		$can_upload = $subscription_manager->can_user_upload( $user_id );

		if ( is_wp_error( $can_upload ) ) {
			return $can_upload;
		}

		$params = $request->get_json_params();

		// Validate required parameters
		if ( empty( $params['file_path'] ) || empty( $params['original_filename'] ) ) {
			return new \WP_Error( 'missing_params', __( 'Missing required parameters.', 'teknup-mastering' ), array( 'status' => 400 ) );
		}

		// Create job
		$job_manager = new Job_Manager();
		$job_id = $job_manager->create_job( array(
			'user_id'            => $user_id,
			'original_filename'  => sanitize_text_field( $params['original_filename'] ),
			'original_file_path' => sanitize_text_field( $params['file_path'] ),
			'file_size'          => isset( $params['file_size'] ) ? intval( $params['file_size'] ) : null,
			'intensity'          => isset( $params['intensity'] ) ? sanitize_text_field( $params['intensity'] ) : 'medium',
			'genre'              => isset( $params['genre'] ) ? sanitize_text_field( $params['genre'] ) : null,
			'target_lufs'        => isset( $params['target_lufs'] ) ? floatval( $params['target_lufs'] ) : -14.0,
			'status'             => 'pending',
		) );

		if ( is_wp_error( $job_id ) ) {
			return $job_id;
		}

		// Generate temporary URL for Dolby to access the file
		$file_manager = new File_Manager();
		$temp_url = $file_manager->generate_temporary_url( $params['file_path'], $job_id );

		// Update job status to uploading
		$job_manager->update_status( $job_id, 'uploading' );

		// Start Dolby mastering job
		$dolby_api = new Dolby_Api();
		$dolby_result = $dolby_api->start_mastering_job( $temp_url, array(
			'intensity'   => isset( $params['intensity'] ) ? $params['intensity'] : 'medium',
			'target_lufs' => isset( $params['target_lufs'] ) ? $params['target_lufs'] : -14.0,
			'genre'       => isset( $params['genre'] ) ? $params['genre'] : 'electronic',
		) );

		if ( is_wp_error( $dolby_result ) ) {
			$job_manager->update_status( $job_id, 'failed', array(
				'error_message' => $dolby_result->get_error_message(),
			) );
			return $dolby_result;
		}

		// Update job with Dolby job ID
		$dolby_job_id = isset( $dolby_result['job_id'] ) ? $dolby_result['job_id'] : null;

		$job_manager->update_status( $job_id, 'processing', array(
			'dolby_job_id' => $dolby_job_id,
		) );

		// Mark free trial as used if applicable
		$subscription_manager->mark_free_trial_used( $user_id );

		return rest_ensure_response( array(
			'success'      => true,
			'job_id'       => $job_id,
			'dolby_job_id' => $dolby_job_id,
		) );
	}

	/**
	 * Get job
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function get_job( $request ) {
		$job_id = intval( $request['id'] );
		$user_id = get_current_user_id();

		$job_manager = new Job_Manager();
		$job = $job_manager->get_job( $job_id );

		if ( ! $job ) {
			return new \WP_Error( 'job_not_found', __( 'Job not found.', 'teknup-mastering' ), array( 'status' => 404 ) );
		}

		// Check if user owns this job
		if ( $job->user_id !== $user_id && ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error( 'unauthorized', __( 'You do not have permission to access this job.', 'teknup-mastering' ), array( 'status' => 403 ) );
		}

		// Generate download URL if completed
		if ( 'completed' === $job->status && ! empty( $job->mastered_file_path ) ) {
			$file_manager = new File_Manager();
			$job->download_url = $file_manager->generate_download_url(
				$job->mastered_file_path,
				$job->id,
				$job->user_id
			);
		}

		return rest_ensure_response( $job );
	}

	/**
	 * Get user jobs
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function get_jobs( $request ) {
		$user_id = get_current_user_id();

		$args = array(
			'status' => $request->get_param( 'status' ) ? sanitize_text_field( $request->get_param( 'status' ) ) : '',
			'limit'  => $request->get_param( 'limit' ) ? intval( $request->get_param( 'limit' ) ) : 20,
			'offset' => $request->get_param( 'offset' ) ? intval( $request->get_param( 'offset' ) ) : 0,
		);

		$job_manager = new Job_Manager();
		$jobs = $job_manager->get_user_jobs( $user_id, $args );
		$total = $job_manager->get_user_jobs_count( $user_id, $args['status'] );

		return rest_ensure_response( array(
			'jobs'  => $jobs,
			'total' => $total,
		) );
	}

	/**
	 * Delete job
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function delete_job( $request ) {
		$job_id = intval( $request['id'] );
		$user_id = get_current_user_id();

		$job_manager = new Job_Manager();
		$job = $job_manager->get_job( $job_id );

		if ( ! $job ) {
			return new \WP_Error( 'job_not_found', __( 'Job not found.', 'teknup-mastering' ), array( 'status' => 404 ) );
		}

		// Check if user owns this job
		if ( $job->user_id !== $user_id && ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error( 'unauthorized', __( 'You do not have permission to delete this job.', 'teknup-mastering' ), array( 'status' => 403 ) );
		}

		$result = $job_manager->delete_job( $job_id );

		if ( ! $result ) {
			return new \WP_Error( 'delete_failed', __( 'Failed to delete job.', 'teknup-mastering' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * Download file
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public function download_file( $request ) {
		$token = sanitize_text_field( $request['token'] );

		$data = get_transient( 'teknup_download_token_' . $token );

		if ( false === $data ) {
			return new \WP_Error( 'invalid_token', __( 'Invalid or expired download token.', 'teknup-mastering' ), array( 'status' => 403 ) );
		}

		// Verify user if logged in
		if ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
			if ( $user_id !== $data['user_id'] && ! current_user_can( 'manage_options' ) ) {
				return new \WP_Error( 'unauthorized', __( 'You do not have permission to download this file.', 'teknup-mastering' ), array( 'status' => 403 ) );
			}
		}

		// Stream file
		$file_manager = new File_Manager();
		$job_manager = new Job_Manager();
		$job = $job_manager->get_job( $data['job_id'] );

		if ( $job ) {
			$filename = $job->original_filename;
		} else {
			$filename = basename( $data['file_path'] );
		}

		$file_manager->stream_file( $data['file_path'], $filename );
	}

	/**
	 * Serve file for Dolby
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public function serve_file( $request ) {
		$token = sanitize_text_field( $request['token'] );

		$data = get_transient( 'teknup_file_token_' . $token );

		if ( false === $data ) {
			return new \WP_Error( 'invalid_token', __( 'Invalid or expired file token.', 'teknup-mastering' ), array( 'status' => 403 ) );
		}

		// Stream file
		$file_manager = new File_Manager();
		$filename = basename( $data['file_path'] );

		$file_manager->stream_file( $data['file_path'], $filename );
	}

	/**
	 * Handle webhook from Dolby
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function handle_webhook( $request ) {
		$payload = $request->get_body();

		Teknup_Mastering::log( 'Webhook received: ' . $payload );

		$dolby_api = new Dolby_Api();
		$data = $dolby_api->parse_webhook( $payload );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( empty( $data['job_id'] ) ) {
			return new \WP_Error( 'missing_job_id', __( 'Missing job ID in webhook.', 'teknup-mastering' ), array( 'status' => 400 ) );
		}

		// Find job by Dolby job ID
		$job_manager = new Job_Manager();
		$job = $job_manager->get_job_by_dolby_id( $data['job_id'] );

		if ( ! $job ) {
			Teknup_Mastering::log( 'Job not found for Dolby job ID: ' . $data['job_id'], 'error' );
			return new \WP_Error( 'job_not_found', __( 'Job not found.', 'teknup-mastering' ), array( 'status' => 404 ) );
		}

		// Process based on status
		if ( 'Success' === $data['status'] || 'completed' === strtolower( $data['status'] ) ) {
			// Download mastered file
			if ( ! empty( $data['output_url'] ) ) {
				$file_manager = new File_Manager();
				$result = $file_manager->save_mastered_file(
					$data['output_url'],
					$job->id,
					$job->user_id,
					$job->original_filename
				);

				if ( is_wp_error( $result ) ) {
					$job_manager->update_status( $job->id, 'failed', array(
						'error_message' => $result->get_error_message(),
					) );
				} else {
					$job_manager->update_status( $job->id, 'completed', array(
						'mastered_file_path' => $result,
					) );

					// Send completion email
					$email_manager = new Email_Manager();
					$email_manager->send_job_completed_email( $job->id );
				}
			}
		} elseif ( 'Failed' === $data['status'] || 'failed' === strtolower( $data['status'] ) ) {
			// Job failed
			$job_manager->update_status( $job->id, 'failed', array(
				'error_message' => isset( $data['error'] ) ? $data['error'] : 'Job failed',
			) );

			// Send failure email
			$email_manager = new Email_Manager();
			$email_manager->send_job_failed_email( $job->id );
		}

		return rest_ensure_response( array( 'success' => true ) );
	}
}
