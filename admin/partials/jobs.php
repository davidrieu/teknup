<?php
/**
 * Admin Jobs Page
 *
 * @package Teknup_Mastering
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap teknup-admin-jobs">
	<h1><?php esc_html_e( 'Jobs', 'teknup-mastering' ); ?></h1>

	<div class="teknup-filters">
		<form method="get" action="">
			<input type="hidden" name="page" value="teknup-mastering-jobs">

			<select name="status">
				<option value=""><?php esc_html_e( 'All Statuses', 'teknup-mastering' ); ?></option>
				<option value="pending" <?php selected( $status, 'pending' ); ?>><?php esc_html_e( 'Pending', 'teknup-mastering' ); ?></option>
				<option value="processing" <?php selected( $status, 'processing' ); ?>><?php esc_html_e( 'Processing', 'teknup-mastering' ); ?></option>
				<option value="completed" <?php selected( $status, 'completed' ); ?>><?php esc_html_e( 'Completed', 'teknup-mastering' ); ?></option>
				<option value="failed" <?php selected( $status, 'failed' ); ?>><?php esc_html_e( 'Failed', 'teknup-mastering' ); ?></option>
			</select>

			<input type="number" name="user_id" value="<?php echo esc_attr( $user_id ); ?>" placeholder="<?php esc_attr_e( 'User ID', 'teknup-mastering' ); ?>">

			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'teknup-mastering' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=teknup-mastering-jobs' ) ); ?>" class="button"><?php esc_html_e( 'Reset', 'teknup-mastering' ); ?></a>
		</form>
	</div>

	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'ID', 'teknup-mastering' ); ?></th>
				<th><?php esc_html_e( 'User', 'teknup-mastering' ); ?></th>
				<th><?php esc_html_e( 'File', 'teknup-mastering' ); ?></th>
				<th><?php esc_html_e( 'Status', 'teknup-mastering' ); ?></th>
				<th><?php esc_html_e( 'Created', 'teknup-mastering' ); ?></th>
				<th><?php esc_html_e( 'Completed', 'teknup-mastering' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'teknup-mastering' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $jobs ) ) : ?>
				<tr>
					<td colspan="7"><?php esc_html_e( 'No jobs found.', 'teknup-mastering' ); ?></td>
				</tr>
			<?php else : ?>
				<?php foreach ( $jobs as $job ) : ?>
					<?php
					$user = get_userdata( $job->user_id );
					$user_name = $user ? $user->display_name : __( 'Unknown', 'teknup-mastering' );
					?>
					<tr>
						<td><?php echo esc_html( $job->id ); ?></td>
						<td>
							<?php echo esc_html( $user_name ); ?>
							<br>
							<small>(ID: <?php echo esc_html( $job->user_id ); ?>)</small>
						</td>
						<td>
							<strong><?php echo esc_html( $job->original_filename ); ?></strong>
							<br>
							<small>
								<?php
								if ( $job->file_size ) {
									echo esc_html( size_format( $job->file_size ) );
								}
								?>
							</small>
						</td>
						<td>
							<span class="teknup-status-badge <?php echo esc_attr( $job->status ); ?>">
								<?php echo esc_html( ucfirst( $job->status ) ); ?>
							</span>
							<?php if ( 'failed' === $job->status && $job->error_message ) : ?>
								<br>
								<small class="teknup-error"><?php echo esc_html( $job->error_message ); ?></small>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $job->created_at ) ) ); ?></td>
						<td>
							<?php
							if ( $job->completed_at ) {
								echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $job->completed_at ) ) );
							} else {
								echo '—';
							}
							?>
						</td>
						<td>
							<?php if ( 'completed' === $job->status && $job->mastered_file_path ) : ?>
								<?php
								$file_manager = new \Teknup_Mastering\File_Manager();
								$download_url = $file_manager->generate_download_url( $job->mastered_file_path, $job->id, $job->user_id );
								?>
								<a href="<?php echo esc_url( $download_url ); ?>" class="button button-small" target="_blank">
									<?php esc_html_e( 'Download', 'teknup-mastering' ); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<?php if ( ! empty( $jobs ) ) : ?>
		<div class="tablenav bottom">
			<div class="tablenav-pages">
				<?php
				$total_pages = ceil( count( $jobs ) / $per_page );
				if ( $total_pages > 1 ) {
					echo paginate_links( array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $total_pages,
					) );
				}
				?>
			</div>
		</div>
	<?php endif; ?>
</div>
