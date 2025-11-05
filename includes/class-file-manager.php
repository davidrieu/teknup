<?php
/**
 * File Manager - Handles all file operations
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * File_Manager class
 */
class File_Manager {

	/**
	 * Allowed file types
	 *
	 * @var array
	 */
	private $allowed_types = array(
		'audio/wav',
		'audio/x-wav',
		'audio/wave',
		'audio/mpeg',
		'audio/mp3',
		'audio/flac',
		'audio/x-flac',
		'audio/aiff',
		'audio/x-aiff',
	);

	/**
	 * Allowed file extensions
	 *
	 * @var array
	 */
	private $allowed_extensions = array( 'wav', 'mp3', 'flac', 'aiff', 'aif' );

	/**
	 * Validate uploaded file
	 *
	 * @param array $file File from $_FILES.
	 * @return array|WP_Error Validation result.
	 */
	public function validate_file( $file ) {
		if ( ! isset( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new \WP_Error( 'invalid_file', __( 'Invalid file upload.', 'teknup-mastering' ) );
		}

		// Check file size
		$max_size = get_option( 'teknup_mastering_max_file_size', 500 ) * 1024 * 1024; // Convert MB to bytes
		if ( $file['size'] > $max_size ) {
			return new \WP_Error(
				'file_too_large',
				sprintf(
					__( 'File size exceeds maximum allowed size of %d MB.', 'teknup-mastering' ),
					$max_size / 1024 / 1024
				)
			);
		}

		// Check mime type
		$finfo = finfo_open( FILEINFO_MIME_TYPE );
		$mime_type = finfo_file( $finfo, $file['tmp_name'] );
		finfo_close( $finfo );

		if ( ! in_array( $mime_type, $this->allowed_types, true ) ) {
			return new \WP_Error(
				'invalid_file_type',
				__( 'Invalid file type. Only WAV, MP3, FLAC, and AIFF files are allowed.', 'teknup-mastering' )
			);
		}

		// Check file extension
		$file_ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( ! in_array( $file_ext, $this->allowed_extensions, true ) ) {
			return new \WP_Error(
				'invalid_extension',
				__( 'Invalid file extension. Only .wav, .mp3, .flac, and .aiff files are allowed.', 'teknup-mastering' )
			);
		}

		return array(
			'valid'     => true,
			'mime_type' => $mime_type,
			'extension' => $file_ext,
		);
	}

	/**
	 * Save uploaded file
	 *
	 * @param array $file File from $_FILES.
	 * @param int   $user_id User ID.
	 * @return array|WP_Error File info or error.
	 */
	public function save_uploaded_file( $file, $user_id ) {
		$validation = $this->validate_file( $file );

		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		// Generate unique filename
		$original_filename = sanitize_file_name( $file['name'] );
		$file_ext = $validation['extension'];
		$unique_id = uniqid( 'teknup_', true );
		$new_filename = $unique_id . '.' . $file_ext;

		// Create user subdirectory
		$user_dir = TEKNUP_MASTERING_ORIGINAL_DIR . '/' . $user_id;
		if ( ! file_exists( $user_dir ) ) {
			wp_mkdir_p( $user_dir );
		}

		$destination = $user_dir . '/' . $new_filename;

		// Move uploaded file
		if ( ! move_uploaded_file( $file['tmp_name'], $destination ) ) {
			Teknup_Mastering::log( 'Failed to move uploaded file to: ' . $destination, 'error' );
			return new \WP_Error( 'upload_failed', __( 'Failed to save uploaded file.', 'teknup-mastering' ) );
		}

		chmod( $destination, 0644 );

		Teknup_Mastering::log( 'File uploaded successfully: ' . $destination );

		return array(
			'original_filename' => $original_filename,
			'file_path'         => $destination,
			'file_size'         => $file['size'],
			'mime_type'         => $validation['mime_type'],
			'extension'         => $file_ext,
		);
	}

	/**
	 * Generate temporary public URL for Dolby to access the file
	 *
	 * @param string $file_path File path.
	 * @param int    $job_id Job ID.
	 * @return string Temporary URL.
	 */
	public function generate_temporary_url( $file_path, $job_id ) {
		$token = wp_generate_password( 32, false );

		// Store token in transient (expires in 24 hours)
		set_transient( 'teknup_file_token_' . $token, array(
			'file_path' => $file_path,
			'job_id'    => $job_id,
		), 24 * HOUR_IN_SECONDS );

		$url = rest_url( 'teknup-mastering/v1/file/' . $token );

		Teknup_Mastering::log( 'Generated temporary URL for job ' . $job_id );

		return $url;
	}

	/**
	 * Generate secure download URL for user
	 *
	 * @param string $file_path File path.
	 * @param int    $job_id Job ID.
	 * @param int    $user_id User ID.
	 * @return string Download URL.
	 */
	public function generate_download_url( $file_path, $job_id, $user_id ) {
		$token = wp_generate_password( 32, false );

		// Store token in transient (expires in 7 days)
		set_transient( 'teknup_download_token_' . $token, array(
			'file_path' => $file_path,
			'job_id'    => $job_id,
			'user_id'   => $user_id,
		), 7 * DAY_IN_SECONDS );

		$url = rest_url( 'teknup-mastering/v1/download/' . $token );

		Teknup_Mastering::log( 'Generated download URL for job ' . $job_id );

		return $url;
	}

	/**
	 * Stream file to browser
	 *
	 * @param string $file_path File path.
	 * @param string $filename Original filename.
	 */
	public function stream_file( $file_path, $filename ) {
		if ( ! file_exists( $file_path ) ) {
			status_header( 404 );
			die( 'File not found.' );
		}

		$file_size = filesize( $file_path );
		$mime_type = mime_content_type( $file_path );

		// Set headers
		header( 'Content-Type: ' . $mime_type );
		header( 'Content-Length: ' . $file_size );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Cache-Control: private, max-age=0, must-revalidate' );
		header( 'Pragma: public' );

		// Clear output buffer
		if ( ob_get_level() ) {
			ob_end_clean();
		}

		// Stream file
		readfile( $file_path );
		exit;
	}

	/**
	 * Save mastered file from Dolby
	 *
	 * @param string $url Dolby output URL.
	 * @param int    $job_id Job ID.
	 * @param int    $user_id User ID.
	 * @param string $original_filename Original filename.
	 * @return string|WP_Error File path or error.
	 */
	public function save_mastered_file( $url, $job_id, $user_id, $original_filename ) {
		// Download file from Dolby
		$response = wp_remote_get( $url, array(
			'timeout' => 300, // 5 minutes timeout
		) );

		if ( is_wp_error( $response ) ) {
			Teknup_Mastering::log( 'Failed to download mastered file: ' . $response->get_error_message(), 'error' );
			return $response;
		}

		$file_content = wp_remote_retrieve_body( $response );

		if ( empty( $file_content ) ) {
			Teknup_Mastering::log( 'Empty file content from Dolby', 'error' );
			return new \WP_Error( 'empty_file', __( 'Downloaded file is empty.', 'teknup-mastering' ) );
		}

		// Generate filename
		$file_ext = pathinfo( $original_filename, PATHINFO_EXTENSION );
		$file_name_without_ext = pathinfo( $original_filename, PATHINFO_FILENAME );
		$new_filename = $file_name_without_ext . '_mastered_' . $job_id . '.' . $file_ext;
		$safe_filename = sanitize_file_name( $new_filename );

		// Create user subdirectory
		$user_dir = TEKNUP_MASTERING_MASTERED_DIR . '/' . $user_id;
		if ( ! file_exists( $user_dir ) ) {
			wp_mkdir_p( $user_dir );
		}

		$destination = $user_dir . '/' . $safe_filename;

		// Save file
		$result = file_put_contents( $destination, $file_content );

		if ( false === $result ) {
			Teknup_Mastering::log( 'Failed to save mastered file to: ' . $destination, 'error' );
			return new \WP_Error( 'save_failed', __( 'Failed to save mastered file.', 'teknup-mastering' ) );
		}

		chmod( $destination, 0644 );

		Teknup_Mastering::log( 'Mastered file saved successfully: ' . $destination );

		return $destination;
	}

	/**
	 * Delete file
	 *
	 * @param string $file_path File path.
	 * @return bool Success.
	 */
	public function delete_file( $file_path ) {
		if ( file_exists( $file_path ) ) {
			$result = unlink( $file_path );
			if ( $result ) {
				Teknup_Mastering::log( 'File deleted: ' . $file_path );
			}
			return $result;
		}
		return false;
	}

	/**
	 * Cleanup old files (cron job)
	 */
	public function cleanup_old_files() {
		$cleanup_days = get_option( 'teknup_mastering_cleanup_days', 30 );
		$cutoff_date = date( 'Y-m-d H:i:s', strtotime( "-{$cleanup_days} days" ) );

		global $wpdb;
		$table_name = TEKNUP_MASTERING_TABLE;

		// Get old jobs
		$old_jobs = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, original_file_path, mastered_file_path FROM $table_name WHERE created_at < %s",
			$cutoff_date
		) );

		$deleted_count = 0;

		foreach ( $old_jobs as $job ) {
			// Delete original file
			if ( ! empty( $job->original_file_path ) && file_exists( $job->original_file_path ) ) {
				$this->delete_file( $job->original_file_path );
				$deleted_count++;
			}

			// Delete mastered file
			if ( ! empty( $job->mastered_file_path ) && file_exists( $job->mastered_file_path ) ) {
				$this->delete_file( $job->mastered_file_path );
				$deleted_count++;
			}
		}

		Teknup_Mastering::log( "Cleanup completed: {$deleted_count} files deleted older than {$cleanup_days} days" );
	}

	/**
	 * Get file info
	 *
	 * @param string $file_path File path.
	 * @return array|false File info or false.
	 */
	public function get_file_info( $file_path ) {
		if ( ! file_exists( $file_path ) ) {
			return false;
		}

		return array(
			'size'      => filesize( $file_path ),
			'mime_type' => mime_content_type( $file_path ),
			'modified'  => filemtime( $file_path ),
		);
	}
}
