<?php
/**
 * Job Manager - Handles all job operations
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Job_Manager class
 */
class Job_Manager {

	/**
	 * Create a new job
	 *
	 * @param array $args Job arguments.
	 * @return int|WP_Error Job ID or error.
	 */
	public function create_job( $args ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$defaults = array(
			'user_id'            => get_current_user_id(),
			'dolby_job_id'       => null,
			'original_filename'  => '',
			'original_file_path' => '',
			'status'             => 'pending',
			'intensity'          => get_option( 'teknup_mastering_default_intensity', 'medium' ),
			'genre'              => null,
			'target_lufs'        => get_option( 'teknup_mastering_default_lufs', -14.0 ),
			'file_size'          => null,
			'metadata'           => null,
			'created_at'         => current_time( 'mysql' ),
		);

		$data = wp_parse_args( $args, $defaults );

		// Serialize metadata if it's an array
		if ( is_array( $data['metadata'] ) ) {
			$data['metadata'] = maybe_serialize( $data['metadata'] );
		}

		$result = $wpdb->insert( $table_name, $data );

		if ( false === $result ) {
			Teknup_Mastering::log( 'Failed to create job: ' . $wpdb->last_error, 'error' );
			return new \WP_Error( 'db_error', __( 'Failed to create job.', 'teknup-mastering' ) );
		}

		$job_id = $wpdb->insert_id;

		Teknup_Mastering::log( 'Job created with ID: ' . $job_id );

		return $job_id;
	}

	/**
	 * Update job
	 *
	 * @param int   $job_id Job ID.
	 * @param array $data Data to update.
	 * @return bool Success.
	 */
	public function update_job( $job_id, $data ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		// Serialize metadata if it's an array
		if ( isset( $data['metadata'] ) && is_array( $data['metadata'] ) ) {
			$data['metadata'] = maybe_serialize( $data['metadata'] );
		}

		$result = $wpdb->update(
			$table_name,
			$data,
			array( 'id' => $job_id ),
			null,
			array( '%d' )
		);

		if ( false === $result ) {
			Teknup_Mastering::log( 'Failed to update job ' . $job_id . ': ' . $wpdb->last_error, 'error' );
			return false;
		}

		Teknup_Mastering::log( 'Job ' . $job_id . ' updated' );

		return true;
	}

	/**
	 * Get job by ID
	 *
	 * @param int $job_id Job ID.
	 * @return object|null Job object or null.
	 */
	public function get_job( $job_id ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$job = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM $table_name WHERE id = %d",
			$job_id
		) );

		if ( $job && ! empty( $job->metadata ) ) {
			$job->metadata = maybe_unserialize( $job->metadata );
		}

		return $job;
	}

	/**
	 * Get job by Dolby job ID
	 *
	 * @param string $dolby_job_id Dolby job ID.
	 * @return object|null Job object or null.
	 */
	public function get_job_by_dolby_id( $dolby_job_id ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$job = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM $table_name WHERE dolby_job_id = %s",
			$dolby_job_id
		) );

		if ( $job && ! empty( $job->metadata ) ) {
			$job->metadata = maybe_unserialize( $job->metadata );
		}

		return $job;
	}

	/**
	 * Get user jobs
	 *
	 * @param int   $user_id User ID.
	 * @param array $args Query arguments.
	 * @return array Jobs.
	 */
	public function get_user_jobs( $user_id, $args = array() ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$defaults = array(
			'status'   => '',
			'limit'    => 20,
			'offset'   => 0,
			'order_by' => 'created_at',
			'order'    => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );

		$where = $wpdb->prepare( 'user_id = %d', $user_id );

		if ( ! empty( $args['status'] ) ) {
			$where .= $wpdb->prepare( ' AND status = %s', $args['status'] );
		}

		$query = "SELECT * FROM $table_name WHERE $where ORDER BY {$args['order_by']} {$args['order']} LIMIT %d OFFSET %d";

		$jobs = $wpdb->get_results( $wpdb->prepare(
			$query,
			$args['limit'],
			$args['offset']
		) );

		// Unserialize metadata
		foreach ( $jobs as $job ) {
			if ( ! empty( $job->metadata ) ) {
				$job->metadata = maybe_unserialize( $job->metadata );
			}
		}

		return $jobs;
	}

	/**
	 * Get user jobs count
	 *
	 * @param int    $user_id User ID.
	 * @param string $status Status filter.
	 * @return int Count.
	 */
	public function get_user_jobs_count( $user_id, $status = '' ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$where = $wpdb->prepare( 'user_id = %d', $user_id );

		if ( ! empty( $status ) ) {
			$where .= $wpdb->prepare( ' AND status = %s', $status );
		}

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE $where" );
	}

	/**
	 * Get monthly usage for user
	 *
	 * @param int $user_id User ID.
	 * @return int Number of completed jobs this month.
	 */
	public function get_monthly_usage( $user_id ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$start_of_month = date( 'Y-m-01 00:00:00' );

		$count = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND status = 'completed' AND created_at >= %s",
			$user_id,
			$start_of_month
		) );

		return (int) $count;
	}

	/**
	 * Update job status
	 *
	 * @param int    $job_id Job ID.
	 * @param string $status New status.
	 * @param array  $extra_data Extra data to update.
	 * @return bool Success.
	 */
	public function update_status( $job_id, $status, $extra_data = array() ) {
		$data = array( 'status' => $status );

		// Add timestamp based on status
		switch ( $status ) {
			case 'uploading':
				$data['uploaded_at'] = current_time( 'mysql' );
				break;
			case 'processing':
				$data['processing_started_at'] = current_time( 'mysql' );
				break;
			case 'completed':
				$data['completed_at'] = current_time( 'mysql' );
				break;
		}

		// Merge extra data
		$data = array_merge( $data, $extra_data );

		return $this->update_job( $job_id, $data );
	}

	/**
	 * Delete job
	 *
	 * @param int $job_id Job ID.
	 * @return bool Success.
	 */
	public function delete_job( $job_id ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		// Get job to delete files
		$job = $this->get_job( $job_id );

		if ( $job ) {
			$file_manager = new File_Manager();

			// Delete original file
			if ( ! empty( $job->original_file_path ) ) {
				$file_manager->delete_file( $job->original_file_path );
			}

			// Delete mastered file
			if ( ! empty( $job->mastered_file_path ) ) {
				$file_manager->delete_file( $job->mastered_file_path );
			}
		}

		$result = $wpdb->delete(
			$table_name,
			array( 'id' => $job_id ),
			array( '%d' )
		);

		if ( false !== $result ) {
			Teknup_Mastering::log( 'Job ' . $job_id . ' deleted' );
		}

		return false !== $result;
	}

	/**
	 * Get pending jobs (for cron check)
	 *
	 * @return array Jobs.
	 */
	public function get_pending_jobs() {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		// Get jobs that have been processing for more than 30 minutes
		$cutoff_time = date( 'Y-m-d H:i:s', strtotime( '-30 minutes' ) );

		$jobs = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM $table_name WHERE status = 'processing' AND processing_started_at < %s AND dolby_job_id IS NOT NULL",
			$cutoff_time
		) );

		return $jobs;
	}

	/**
	 * Check pending jobs (cron job)
	 */
	public function check_pending_jobs() {
		$jobs = $this->get_pending_jobs();

		if ( empty( $jobs ) ) {
			return;
		}

		$dolby_api = new Dolby_Api();

		foreach ( $jobs as $job ) {
			Teknup_Mastering::log( 'Checking status for job ' . $job->id . ' (Dolby: ' . $job->dolby_job_id . ')' );

			$status = $dolby_api->get_job_status( $job->dolby_job_id );

			if ( is_wp_error( $status ) ) {
				Teknup_Mastering::log( 'Failed to get status for job ' . $job->id . ': ' . $status->get_error_message(), 'error' );
				continue;
			}

			// Update based on status
			if ( 'Success' === $status['status'] ) {
				// Job completed, download result
				$this->handle_job_completion( $job, $status );
			} elseif ( 'Failed' === $status['status'] ) {
				// Job failed
				$this->update_status( $job->id, 'failed', array(
					'error_message' => isset( $status['error'] ) ? $status['error'] : 'Job failed',
				) );

				// Send failure email
				$email_manager = new Email_Manager();
				$email_manager->send_job_failed_email( $job->id );
			}
		}
	}

	/**
	 * Handle job completion
	 *
	 * @param object $job Job object.
	 * @param array  $dolby_status Dolby status.
	 */
	private function handle_job_completion( $job, $dolby_status ) {
		if ( empty( $dolby_status['output_url'] ) ) {
			Teknup_Mastering::log( 'No output URL in Dolby response for job ' . $job->id, 'error' );
			return;
		}

		$file_manager = new File_Manager();
		$result = $file_manager->save_mastered_file(
			$dolby_status['output_url'],
			$job->id,
			$job->user_id,
			$job->original_filename
		);

		if ( is_wp_error( $result ) ) {
			$this->update_status( $job->id, 'failed', array(
				'error_message' => $result->get_error_message(),
			) );
			return;
		}

		// Update job as completed
		$this->update_status( $job->id, 'completed', array(
			'mastered_file_path' => $result,
		) );

		// Send completion email
		$email_manager = new Email_Manager();
		$email_manager->send_job_completed_email( $job->id );

		Teknup_Mastering::log( 'Job ' . $job->id . ' completed successfully' );
	}

	/**
	 * Cleanup old jobs (cron job)
	 */
	public function cleanup_old_jobs() {
		$cleanup_days = get_option( 'teknup_mastering_cleanup_days', 30 );
		$cutoff_date = date( 'Y-m-d H:i:s', strtotime( "-{$cleanup_days} days" ) );

		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$result = $wpdb->delete(
			$table_name,
			array( 'created_at' => array( '<', $cutoff_date ) ),
			array( '%s' )
		);

		if ( false !== $result ) {
			Teknup_Mastering::log( "Cleanup completed: {$result} jobs deleted older than {$cleanup_days} days" );
		}
	}

	/**
	 * Get all jobs (admin)
	 *
	 * @param array $args Query arguments.
	 * @return array Jobs.
	 */
	public function get_all_jobs( $args = array() ) {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$defaults = array(
			'status'   => '',
			'user_id'  => '',
			'limit'    => 50,
			'offset'   => 0,
			'order_by' => 'created_at',
			'order'    => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );

		$where = '1=1';

		if ( ! empty( $args['status'] ) ) {
			$where .= $wpdb->prepare( ' AND status = %s', $args['status'] );
		}

		if ( ! empty( $args['user_id'] ) ) {
			$where .= $wpdb->prepare( ' AND user_id = %d', $args['user_id'] );
		}

		$query = "SELECT * FROM $table_name WHERE $where ORDER BY {$args['order_by']} {$args['order']} LIMIT %d OFFSET %d";

		$jobs = $wpdb->get_results( $wpdb->prepare(
			$query,
			$args['limit'],
			$args['offset']
		) );

		// Unserialize metadata
		foreach ( $jobs as $job ) {
			if ( ! empty( $job->metadata ) ) {
				$job->metadata = maybe_unserialize( $job->metadata );
			}
		}

		return $jobs;
	}

	/**
	 * Get statistics
	 *
	 * @return array Statistics.
	 */
	public function get_statistics() {
		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		$stats = array();

		// Total jobs
		$stats['total_jobs'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );

		// Jobs this month
		$start_of_month = date( 'Y-m-01 00:00:00' );
		$stats['jobs_this_month'] = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM $table_name WHERE created_at >= %s",
			$start_of_month
		) );

		// Jobs by status
		$stats['pending'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE status = 'pending'" );
		$stats['processing'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE status = 'processing'" );
		$stats['completed'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE status = 'completed'" );
		$stats['failed'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE status = 'failed'" );

		// Average processing time
		$avg_time = $wpdb->get_var(
			"SELECT AVG(TIMESTAMPDIFF(SECOND, processing_started_at, completed_at))
			FROM $table_name
			WHERE status = 'completed'
			AND processing_started_at IS NOT NULL
			AND completed_at IS NOT NULL"
		);
		$stats['avg_processing_time'] = $avg_time ? round( $avg_time ) : 0;

		// Success rate
		$total_finished = $stats['completed'] + $stats['failed'];
		$stats['success_rate'] = $total_finished > 0 ? round( ( $stats['completed'] / $total_finished ) * 100, 2 ) : 0;

		return $stats;
	}
}
