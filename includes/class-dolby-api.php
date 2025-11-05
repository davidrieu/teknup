<?php
/**
 * Dolby API - Integration with Dolby.io Media Enhancement API
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dolby_Api class
 */
class Dolby_Api {

	/**
	 * API base URL
	 *
	 * @var string
	 */
	private $api_base_url = 'https://api.dolby.com/media/enhance';

	/**
	 * API key
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->api_key = get_option( 'teknup_mastering_dolby_api_key', '' );
	}

	/**
	 * Test API connection
	 *
	 * @return bool|WP_Error True if successful, WP_Error otherwise.
	 */
	public function test_connection() {
		if ( empty( $this->api_key ) ) {
			return new \WP_Error( 'missing_api_key', __( 'API key is required.', 'teknup-mastering' ) );
		}

		// Try to get account info or make a simple request
		$response = wp_remote_get( 'https://api.dolby.com/media/analyze', array(
			'headers' => array(
				'x-api-key'    => $this->api_key,
				'Content-Type' => 'application/json',
			),
			'timeout' => 15,
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code( $response );

		if ( 401 === $response_code || 403 === $response_code ) {
			return new \WP_Error( 'invalid_api_key', __( 'Invalid API key.', 'teknup-mastering' ) );
		}

		return true;
	}

	/**
	 * Start mastering job
	 *
	 * @param string $input_url Input file URL.
	 * @param array  $params Mastering parameters.
	 * @return array|WP_Error Job info or error.
	 */
	public function start_mastering_job( $input_url, $params = array() ) {
		if ( empty( $this->api_key ) ) {
			return new \WP_Error( 'missing_api_key', __( 'API key is not configured.', 'teknup-mastering' ) );
		}

		$defaults = array(
			'intensity'   => 'medium',
			'target_lufs' => -14.0,
			'genre'       => 'electronic',
		);

		$params = wp_parse_args( $params, $defaults );

		// Map intensity to Dolby parameters
		$intensity_map = array(
			'light'  => array(
				'amount' => 'low',
			),
			'medium' => array(
				'amount' => 'medium',
			),
			'heavy'  => array(
				'amount' => 'high',
			),
		);

		$mastering_config = $intensity_map[ $params['intensity'] ] ?? $intensity_map['medium'];

		// Build request body
		$body = array(
			'input'  => $input_url,
			'output' => array(
				'destination' => null, // Dolby will return URL
			),
			'content' => array(
				'type' => 'music',
			),
			'audio' => array(
				'loudness' => array(
					'enable' => true,
					'dialog_intelligence' => false,
					'target_level' => $params['target_lufs'],
				),
				'dynamic_eq' => array(
					'enable' => true,
				),
				'noise' => array(
					'enable' => true,
					'reduction' => array(
						'enable' => true,
					),
				),
				'master' => array(
					'enable' => true,
					'amount' => $mastering_config['amount'],
				),
			),
		);

		Teknup_Mastering::log( 'Starting Dolby mastering job with input: ' . $input_url );
		Teknup_Mastering::log( 'Mastering parameters: ' . wp_json_encode( $params ) );

		$response = $this->make_request( 'POST', $this->api_base_url, $body );

		if ( is_wp_error( $response ) ) {
			Teknup_Mastering::log( 'Failed to start mastering job: ' . $response->get_error_message(), 'error' );
			return $response;
		}

		Teknup_Mastering::log( 'Dolby job started successfully: ' . wp_json_encode( $response ) );

		return $response;
	}

	/**
	 * Get job status
	 *
	 * @param string $job_id Dolby job ID.
	 * @return array|WP_Error Status info or error.
	 */
	public function get_job_status( $job_id ) {
		if ( empty( $this->api_key ) ) {
			return new \WP_Error( 'missing_api_key', __( 'API key is not configured.', 'teknup-mastering' ) );
		}

		$url = $this->api_base_url . '/' . $job_id;

		Teknup_Mastering::log( 'Checking Dolby job status: ' . $job_id );

		$response = $this->make_request( 'GET', $url );

		if ( is_wp_error( $response ) ) {
			Teknup_Mastering::log( 'Failed to get job status: ' . $response->get_error_message(), 'error' );
			return $response;
		}

		Teknup_Mastering::log( 'Dolby job status: ' . wp_json_encode( $response ) );

		return $response;
	}

	/**
	 * Cancel job
	 *
	 * @param string $job_id Dolby job ID.
	 * @return bool|WP_Error True if successful, WP_Error otherwise.
	 */
	public function cancel_job( $job_id ) {
		if ( empty( $this->api_key ) ) {
			return new \WP_Error( 'missing_api_key', __( 'API key is not configured.', 'teknup-mastering' ) );
		}

		$url = $this->api_base_url . '/' . $job_id;

		Teknup_Mastering::log( 'Cancelling Dolby job: ' . $job_id );

		$response = $this->make_request( 'DELETE', $url );

		if ( is_wp_error( $response ) ) {
			Teknup_Mastering::log( 'Failed to cancel job: ' . $response->get_error_message(), 'error' );
			return $response;
		}

		Teknup_Mastering::log( 'Dolby job cancelled successfully: ' . $job_id );

		return true;
	}

	/**
	 * Make API request with retry logic
	 *
	 * @param string $method HTTP method.
	 * @param string $url URL.
	 * @param array  $body Request body.
	 * @param int    $retry_count Current retry count.
	 * @return array|WP_Error Response or error.
	 */
	private function make_request( $method, $url, $body = null, $retry_count = 0 ) {
		$max_retries = 3;

		$args = array(
			'method'  => $method,
			'headers' => array(
				'x-api-key'    => $this->api_key,
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
			'timeout' => 30,
		);

		if ( ! empty( $body ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			// Retry on network errors
			if ( $retry_count < $max_retries ) {
				Teknup_Mastering::log( 'Request failed, retrying... (attempt ' . ( $retry_count + 1 ) . '/' . $max_retries . ')' );
				sleep( pow( 2, $retry_count ) ); // Exponential backoff
				return $this->make_request( $method, $url, $body, $retry_count + 1 );
			}
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		// Log response
		Teknup_Mastering::log( 'Dolby API response code: ' . $response_code );
		Teknup_Mastering::log( 'Dolby API response body: ' . $response_body );

		if ( $response_code >= 400 ) {
			$error_message = 'API request failed with code ' . $response_code;

			$decoded = json_decode( $response_body, true );
			if ( isset( $decoded['error'] ) ) {
				$error_message .= ': ' . $decoded['error'];
			} elseif ( isset( $decoded['message'] ) ) {
				$error_message .= ': ' . $decoded['message'];
			}

			// Retry on 5xx errors
			if ( $response_code >= 500 && $retry_count < $max_retries ) {
				Teknup_Mastering::log( 'Server error, retrying... (attempt ' . ( $retry_count + 1 ) . '/' . $max_retries . ')' );
				sleep( pow( 2, $retry_count ) );
				return $this->make_request( $method, $url, $body, $retry_count + 1 );
			}

			return new \WP_Error( 'api_error', $error_message );
		}

		$decoded = json_decode( $response_body, true );

		if ( null === $decoded && json_last_error() !== JSON_ERROR_NONE ) {
			return new \WP_Error( 'invalid_response', __( 'Invalid JSON response from API.', 'teknup-mastering' ) );
		}

		return $decoded;
	}

	/**
	 * Parse webhook payload
	 *
	 * @param string $payload JSON payload.
	 * @return array|WP_Error Parsed data or error.
	 */
	public function parse_webhook( $payload ) {
		$data = json_decode( $payload, true );

		if ( null === $data || json_last_error() !== JSON_ERROR_NONE ) {
			return new \WP_Error( 'invalid_payload', __( 'Invalid webhook payload.', 'teknup-mastering' ) );
		}

		Teknup_Mastering::log( 'Webhook received: ' . $payload );

		// Extract relevant information
		$parsed = array(
			'job_id'     => isset( $data['job_id'] ) ? $data['job_id'] : null,
			'status'     => isset( $data['status'] ) ? $data['status'] : null,
			'output_url' => isset( $data['output'] ) ? $data['output'] : null,
			'error'      => isset( $data['error'] ) ? $data['error'] : null,
		);

		return $parsed;
	}
}
