<?php
/**
 * Dashboard Page Template
 *
 * @package Teknup_Mastering
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id = get_current_user_id();
$subscription_manager = new \Teknup_Mastering\Subscription_Manager();
$job_manager = new \Teknup_Mastering\Job_Manager();

$usage = $subscription_manager->get_user_usage( $user_id );
$total_jobs = $job_manager->get_user_jobs_count( $user_id );
$completed_jobs = $job_manager->get_user_jobs_count( $user_id, 'completed' );
$processing_jobs = $job_manager->get_user_jobs_count( $user_id, 'processing' );
$recent_jobs = $job_manager->get_user_jobs( $user_id, array( 'limit' => 5 ) );
?>

<div class="teknup-container">
	<div class="teknup-glass-card">
		<h1 style="color: var(--teknup-red-dark); text-align: center; text-transform: uppercase; letter-spacing: 3px;">
			<?php esc_html_e( 'Your Dashboard', 'teknup-mastering' ); ?>
		</h1>

		<!-- Stats Row -->
		<div class="teknup-stats-row">
			<div class="teknup-stat-box">
				<div class="teknup-stat-label"><?php esc_html_e( 'This Month', 'teknup-mastering' ); ?></div>
				<div class="teknup-stat-value"><?php echo esc_html( $usage['used'] ); ?></div>
			</div>

			<div class="teknup-stat-box">
				<div class="teknup-stat-label"><?php esc_html_e( 'Remaining', 'teknup-mastering' ); ?></div>
				<div class="teknup-stat-value">
					<?php echo $usage['unlimited'] ? '∞' : esc_html( $usage['remaining'] ); ?>
				</div>
			</div>

			<div class="teknup-stat-box">
				<div class="teknup-stat-label"><?php esc_html_e( 'Total Mastered', 'teknup-mastering' ); ?></div>
				<div class="teknup-stat-value"><?php echo esc_html( $completed_jobs ); ?></div>
			</div>

			<div class="teknup-stat-box">
				<div class="teknup-stat-label"><?php esc_html_e( 'Processing', 'teknup-mastering' ); ?></div>
				<div class="teknup-stat-value"><?php echo esc_html( $processing_jobs ); ?></div>
			</div>
		</div>

		<!-- Plan Info -->
		<div class="teknup-glass-card" style="background: linear-gradient(135deg, rgba(139, 0, 0, 0.05), rgba(220, 20, 60, 0.05));">
			<h2 style="color: var(--teknup-red-dark); text-transform: uppercase; letter-spacing: 2px; margin-top: 0;">
				<?php esc_html_e( 'Your Plan', 'teknup-mastering' ); ?>
			</h2>
			<p style="font-size: 24px; font-weight: bold; color: var(--teknup-red-dark); margin: 10px 0;">
				<?php echo esc_html( $usage['limits']['name'] ?? 'No Plan' ); ?>
			</p>
			<?php if ( $usage['limits'] ) : ?>
				<ul style="list-style: none; padding: 0;">
					<?php if ( $usage['limits']['monthly_limit'] === -1 ) : ?>
						<li>✓ <?php esc_html_e( 'Unlimited monthly mastering', 'teknup-mastering' ); ?></li>
					<?php else : ?>
						<li>✓ <?php echo esc_html( $usage['limits']['monthly_limit'] ); ?> <?php esc_html_e( 'masters per month', 'teknup-mastering' ); ?></li>
					<?php endif; ?>

					<?php if ( $usage['limits']['priority_queue'] ) : ?>
						<li>✓ <?php esc_html_e( 'Priority processing queue', 'teknup-mastering' ); ?></li>
					<?php endif; ?>

					<?php if ( $usage['limits']['advanced_controls'] ) : ?>
						<li>✓ <?php esc_html_e( 'Advanced controls', 'teknup-mastering' ); ?></li>
					<?php endif; ?>

					<?php if ( $usage['limits']['batch_processing'] ) : ?>
						<li>✓ <?php esc_html_e( 'Batch processing', 'teknup-mastering' ); ?></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
			<p style="margin-top: 20px;">
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'subscriptions' ) ); ?>" class="teknup-button">
					<?php esc_html_e( 'Manage Subscription', 'teknup-mastering' ); ?>
				</a>
			</p>
		</div>

		<!-- Recent Jobs -->
		<?php if ( ! empty( $recent_jobs ) ) : ?>
			<h2 style="color: var(--teknup-red-dark); text-transform: uppercase; letter-spacing: 2px; margin-top: 40px;">
				<?php esc_html_e( 'Recent Jobs', 'teknup-mastering' ); ?>
			</h2>
			<div class="teknup-job-list">
				<?php foreach ( $recent_jobs as $job ) : ?>
					<div class="teknup-job-item">
						<div class="teknup-job-icon">🎵</div>
						<div class="teknup-job-info">
							<h3><?php echo esc_html( $job->original_filename ); ?></h3>
							<div class="teknup-job-meta">
								<?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $job->created_at ) ) ); ?>
							</div>
						</div>
						<div>
							<span class="teknup-status <?php echo esc_attr( $job->status ); ?>">
								<?php echo esc_html( ucfirst( $job->status ) ); ?>
							</span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<p style="text-align: center; margin-top: 20px;">
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'teknup-history' ) ); ?>" class="teknup-button">
					<?php esc_html_e( 'View All Jobs', 'teknup-mastering' ); ?>
				</a>
			</p>
		<?php else : ?>
			<div class="teknup-alert info">
				<p><?php esc_html_e( 'You haven\'t mastered any tracks yet. Ready to get started?', 'teknup-mastering' ); ?></p>
				<p style="text-align: center; margin-top: 20px;">
					<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'teknup-upload' ) ); ?>" class="teknup-button">
						<?php esc_html_e( 'Upload Your First Track', 'teknup-mastering' ); ?>
					</a>
				</p>
			</div>
		<?php endif; ?>
	</div>
</div>
