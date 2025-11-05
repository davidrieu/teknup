<?php
/**
 * Admin Dashboard Page
 *
 * @package Teknup_Mastering
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap teknup-admin-dashboard">
	<h1><?php esc_html_e( 'Teknup AI Mastering - Dashboard', 'teknup-mastering' ); ?></h1>

	<div class="teknup-stats-grid">
		<div class="teknup-stat-card">
			<h3><?php esc_html_e( 'Total Users', 'teknup-mastering' ); ?></h3>
			<p class="teknup-stat-number"><?php echo esc_html( number_format_i18n( $total_users['total_users'] ) ); ?></p>
		</div>

		<div class="teknup-stat-card">
			<h3><?php esc_html_e( 'Active Subscriptions', 'teknup-mastering' ); ?></h3>
			<p class="teknup-stat-number"><?php echo esc_html( number_format_i18n( $active_subscriptions ) ); ?></p>
		</div>

		<div class="teknup-stat-card">
			<h3><?php esc_html_e( 'Jobs This Month', 'teknup-mastering' ); ?></h3>
			<p class="teknup-stat-number"><?php echo esc_html( number_format_i18n( $stats['jobs_this_month'] ) ); ?></p>
		</div>

		<div class="teknup-stat-card">
			<h3><?php esc_html_e( 'Total Jobs', 'teknup-mastering' ); ?></h3>
			<p class="teknup-stat-number"><?php echo esc_html( number_format_i18n( $stats['total_jobs'] ) ); ?></p>
		</div>
	</div>

	<div class="teknup-dashboard-row">
		<div class="teknup-dashboard-col-8">
			<div class="teknup-card">
				<h2><?php esc_html_e( 'Jobs Status Overview', 'teknup-mastering' ); ?></h2>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Status', 'teknup-mastering' ); ?></th>
							<th><?php esc_html_e( 'Count', 'teknup-mastering' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><span class="teknup-status-badge pending"><?php esc_html_e( 'Pending', 'teknup-mastering' ); ?></span></td>
							<td><?php echo esc_html( number_format_i18n( $stats['pending'] ) ); ?></td>
						</tr>
						<tr>
							<td><span class="teknup-status-badge processing"><?php esc_html_e( 'Processing', 'teknup-mastering' ); ?></span></td>
							<td><?php echo esc_html( number_format_i18n( $stats['processing'] ) ); ?></td>
						</tr>
						<tr>
							<td><span class="teknup-status-badge completed"><?php esc_html_e( 'Completed', 'teknup-mastering' ); ?></span></td>
							<td><?php echo esc_html( number_format_i18n( $stats['completed'] ) ); ?></td>
						</tr>
						<tr>
							<td><span class="teknup-status-badge failed"><?php esc_html_e( 'Failed', 'teknup-mastering' ); ?></span></td>
							<td><?php echo esc_html( number_format_i18n( $stats['failed'] ) ); ?></td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<div class="teknup-dashboard-col-4">
			<div class="teknup-card">
				<h2><?php esc_html_e( 'Performance Metrics', 'teknup-mastering' ); ?></h2>
				<div class="teknup-metric">
					<h3><?php esc_html_e( 'Average Processing Time', 'teknup-mastering' ); ?></h3>
					<p class="teknup-metric-value">
						<?php
						if ( $stats['avg_processing_time'] > 0 ) {
							$minutes = floor( $stats['avg_processing_time'] / 60 );
							$seconds = $stats['avg_processing_time'] % 60;
							echo esc_html( sprintf( '%dm %ds', $minutes, $seconds ) );
						} else {
							echo esc_html__( 'N/A', 'teknup-mastering' );
						}
						?>
					</p>
				</div>
				<div class="teknup-metric">
					<h3><?php esc_html_e( 'Success Rate', 'teknup-mastering' ); ?></h3>
					<p class="teknup-metric-value"><?php echo esc_html( number_format( $stats['success_rate'], 2 ) ); ?>%</p>
				</div>
			</div>
		</div>
	</div>

	<div class="teknup-card">
		<h2><?php esc_html_e( 'Quick Actions', 'teknup-mastering' ); ?></h2>
		<p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=teknup-mastering-jobs' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'View All Jobs', 'teknup-mastering' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=teknup-mastering-settings' ) ); ?>" class="button">
				<?php esc_html_e( 'Settings', 'teknup-mastering' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=teknup-mastering-logs' ) ); ?>" class="button">
				<?php esc_html_e( 'View Logs', 'teknup-mastering' ); ?>
			</a>
		</p>
	</div>
</div>
