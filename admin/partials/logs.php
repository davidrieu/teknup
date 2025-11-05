<?php
/**
 * Admin Logs Page
 *
 * @package Teknup_Mastering
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap teknup-admin-logs">
	<h1><?php esc_html_e( 'Logs', 'teknup-mastering' ); ?></h1>

	<div class="teknup-filters">
		<form method="get" action="">
			<input type="hidden" name="page" value="teknup-mastering-logs">

			<select name="level">
				<option value=""><?php esc_html_e( 'All Levels', 'teknup-mastering' ); ?></option>
				<option value="info" <?php selected( $filter_level, 'info' ); ?>><?php esc_html_e( 'Info', 'teknup-mastering' ); ?></option>
				<option value="warning" <?php selected( $filter_level, 'warning' ); ?>><?php esc_html_e( 'Warning', 'teknup-mastering' ); ?></option>
				<option value="error" <?php selected( $filter_level, 'error' ); ?>><?php esc_html_e( 'Error', 'teknup-mastering' ); ?></option>
			</select>

			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'teknup-mastering' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=teknup-mastering-logs' ) ); ?>" class="button"><?php esc_html_e( 'Reset', 'teknup-mastering' ); ?></a>
		</form>

		<form method="post" action="" style="display: inline-block; margin-left: 10px;">
			<?php wp_nonce_field( 'teknup_mastering_clear_logs' ); ?>
			<button type="submit" name="teknup_clear_logs" class="button" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to clear all logs?', 'teknup-mastering' ); ?>')">
				<?php esc_html_e( 'Clear Logs', 'teknup-mastering' ); ?>
			</button>
		</form>
	</div>

	<?php if ( empty( $logs ) ) : ?>
		<p><?php esc_html_e( 'No logs found. Enable debug mode in settings to start logging.', 'teknup-mastering' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th style="width: 150px;"><?php esc_html_e( 'Timestamp', 'teknup-mastering' ); ?></th>
					<th style="width: 80px;"><?php esc_html_e( 'Level', 'teknup-mastering' ); ?></th>
					<th><?php esc_html_e( 'Message', 'teknup-mastering' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $logs as $log ) : ?>
					<tr>
						<td><?php echo esc_html( $log['timestamp'] ); ?></td>
						<td>
							<span class="teknup-log-level teknup-log-<?php echo esc_attr( $log['level'] ); ?>">
								<?php echo esc_html( ucfirst( $log['level'] ) ); ?>
							</span>
						</td>
						<td><?php echo esc_html( $log['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
