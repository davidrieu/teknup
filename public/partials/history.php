<?php
/**
 * History Page Template
 *
 * @package Teknup_Mastering
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id = get_current_user_id();
$job_manager = new \Teknup_Mastering\Job_Manager();
$file_manager = new \Teknup_Mastering\File_Manager();

$paged = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$per_page = 20;
$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';

$args = array(
	'status' => $status_filter,
	'limit'  => $per_page,
	'offset' => ( $paged - 1 ) * $per_page,
);

$jobs = $job_manager->get_user_jobs( $user_id, $args );
$total = $job_manager->get_user_jobs_count( $user_id, $status_filter );
$total_pages = ceil( $total / $per_page );
?>

<div class="teknup-container">
	<div class="teknup-glass-card">
		<h1 style="color: var(--teknup-red-dark); text-align: center; text-transform: uppercase; letter-spacing: 3px;">
			<?php esc_html_e( 'Mastering History', 'teknup-mastering' ); ?>
		</h1>

		<!-- Filters -->
		<div style="margin: 30px 0; text-align: center;">
			<form method="get" action="">
				<input type="hidden" name="page_id" value="<?php echo esc_attr( get_the_ID() ); ?>">
				<select name="status" onchange="this.form.submit()" style="padding: 10px; border-radius: 8px; border: 2px solid rgba(139, 0, 0, 0.2);">
					<option value=""><?php esc_html_e( 'All Statuses', 'teknup-mastering' ); ?></option>
					<option value="pending" <?php selected( $status_filter, 'pending' ); ?>><?php esc_html_e( 'Pending', 'teknup-mastering' ); ?></option>
					<option value="processing" <?php selected( $status_filter, 'processing' ); ?>><?php esc_html_e( 'Processing', 'teknup-mastering' ); ?></option>
					<option value="completed" <?php selected( $status_filter, 'completed' ); ?>><?php esc_html_e( 'Completed', 'teknup-mastering' ); ?></option>
					<option value="failed" <?php selected( $status_filter, 'failed' ); ?>><?php esc_html_e( 'Failed', 'teknup-mastering' ); ?></option>
				</select>
			</form>
		</div>

		<!-- Jobs List -->
		<?php if ( empty( $jobs ) ) : ?>
			<div class="teknup-alert info">
				<p><?php esc_html_e( 'No jobs found.', 'teknup-mastering' ); ?></p>
			</div>
		<?php else : ?>
			<div class="teknup-job-list">
				<?php foreach ( $jobs as $job ) : ?>
					<div class="teknup-job-item">
						<div class="teknup-job-icon">🎵</div>
						<div class="teknup-job-info">
							<h3><?php echo esc_html( $job->original_filename ); ?></h3>
							<div class="teknup-job-meta">
								<?php esc_html_e( 'Created:', 'teknup-mastering' ); ?>
								<?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $job->created_at ) ) ); ?>
								<?php if ( $job->completed_at ) : ?>
									<br>
									<?php esc_html_e( 'Completed:', 'teknup-mastering' ); ?>
									<?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $job->completed_at ) ) ); ?>
								<?php endif; ?>
								<?php if ( $job->file_size ) : ?>
									<br>
									<?php esc_html_e( 'Size:', 'teknup-mastering' ); ?>
									<?php echo esc_html( size_format( $job->file_size ) ); ?>
								<?php endif; ?>
							</div>
						</div>
						<div style="text-align: right;">
							<div style="margin-bottom: 10px;">
								<span class="teknup-status <?php echo esc_attr( $job->status ); ?>">
									<?php echo esc_html( ucfirst( $job->status ) ); ?>
								</span>
							</div>
							<?php if ( 'completed' === $job->status && $job->mastered_file_path ) : ?>
								<?php
								$download_url = $file_manager->generate_download_url(
									$job->mastered_file_path,
									$job->id,
									$user_id
								);
								?>
								<a href="<?php echo esc_url( $download_url ); ?>" class="teknup-button" style="padding: 10px 20px; font-size: 14px;">
									<?php esc_html_e( 'Download', 'teknup-mastering' ); ?>
								</a>
							<?php endif; ?>
							<?php if ( 'failed' === $job->status && $job->error_message ) : ?>
								<small style="color: var(--teknup-red-dark); display: block; margin-top: 10px;">
									<?php echo esc_html( $job->error_message ); ?>
								</small>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Pagination -->
			<?php if ( $total_pages > 1 ) : ?>
				<div style="text-align: center; margin: 30px 0;">
					<?php
					$pagination_links = array();
					for ( $i = 1; $i <= $total_pages; $i++ ) {
						$url = add_query_arg( array(
							'paged'  => $i,
							'status' => $status_filter,
						) );

						if ( $i === $paged ) {
							$pagination_links[] = '<strong style="color: var(--teknup-red-dark); padding: 10px;">' . $i . '</strong>';
						} else {
							$pagination_links[] = '<a href="' . esc_url( $url ) . '" style="padding: 10px; color: var(--teknup-red-dark); text-decoration: none;">' . $i . '</a>';
						}
					}
					echo implode( ' ', $pagination_links );
					?>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<div style="text-align: center; margin-top: 40px;">
			<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'teknup-upload' ) ); ?>" class="teknup-button">
				<?php esc_html_e( 'Upload New Track', 'teknup-mastering' ); ?>
			</a>
		</div>
	</div>
</div>
