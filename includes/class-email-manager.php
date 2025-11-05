<?php
/**
 * Email Manager - Handles email notifications
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email_Manager class
 */
class Email_Manager {

	/**
	 * Send job completed email
	 *
	 * @param int $job_id Job ID.
	 * @return bool Success.
	 */
	public function send_job_completed_email( $job_id ) {
		$job_manager = new Job_Manager();
		$job = $job_manager->get_job( $job_id );

		if ( ! $job ) {
			return false;
		}

		$user = get_userdata( $job->user_id );

		if ( ! $user ) {
			return false;
		}

		$file_manager = new File_Manager();
		$download_url = $file_manager->generate_download_url(
			$job->mastered_file_path,
			$job->id,
			$job->user_id
		);

		$subject = __( '🎉 Your track is ready!', 'teknup-mastering' );

		$message = $this->get_template( 'job-completed', array(
			'user_name'     => $user->display_name,
			'track_name'    => $job->original_filename,
			'download_url'  => $download_url,
			'dashboard_url' => wc_get_account_endpoint_url( 'teknup-dashboard' ),
		) );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$result = wp_mail( $user->user_email, $subject, $message, $headers );

		if ( $result ) {
			Teknup_Mastering::log( 'Job completed email sent to user ' . $job->user_id );
		} else {
			Teknup_Mastering::log( 'Failed to send job completed email to user ' . $job->user_id, 'error' );
		}

		return $result;
	}

	/**
	 * Send job failed email
	 *
	 * @param int $job_id Job ID.
	 * @return bool Success.
	 */
	public function send_job_failed_email( $job_id ) {
		$job_manager = new Job_Manager();
		$job = $job_manager->get_job( $job_id );

		if ( ! $job ) {
			return false;
		}

		$user = get_userdata( $job->user_id );

		if ( ! $user ) {
			return false;
		}

		$subject = __( 'Issue with your mastering job', 'teknup-mastering' );

		$message = $this->get_template( 'job-failed', array(
			'user_name'    => $user->display_name,
			'track_name'   => $job->original_filename,
			'error_message' => $job->error_message,
			'support_url'  => admin_url( 'admin.php?page=teknup-mastering-support' ),
		) );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$result = wp_mail( $user->user_email, $subject, $message, $headers );

		if ( $result ) {
			Teknup_Mastering::log( 'Job failed email sent to user ' . $job->user_id );
		} else {
			Teknup_Mastering::log( 'Failed to send job failed email to user ' . $job->user_id, 'error' );
		}

		return $result;
	}

	/**
	 * Send welcome email
	 *
	 * @param int $user_id User ID.
	 * @return bool Success.
	 */
	public function send_welcome_email( $user_id ) {
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return false;
		}

		$subject = __( 'Welcome to Teknup AI Mastering!', 'teknup-mastering' );

		$message = $this->get_template( 'welcome', array(
			'user_name'    => $user->display_name,
			'upload_url'   => wc_get_account_endpoint_url( 'teknup-upload' ),
			'dashboard_url' => wc_get_account_endpoint_url( 'teknup-dashboard' ),
		) );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$result = wp_mail( $user->user_email, $subject, $message, $headers );

		if ( $result ) {
			Teknup_Mastering::log( 'Welcome email sent to user ' . $user_id );
		} else {
			Teknup_Mastering::log( 'Failed to send welcome email to user ' . $user_id, 'error' );
		}

		return $result;
	}

	/**
	 * Send limit reached email
	 *
	 * @param int $user_id User ID.
	 * @return bool Success.
	 */
	public function send_limit_reached_email( $user_id ) {
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return false;
		}

		$subscription_manager = new Subscription_Manager();
		$usage = $subscription_manager->get_user_usage( $user_id );

		$subject = __( 'You\'ve reached your monthly limit', 'teknup-mastering' );

		$message = sprintf(
			'<html><body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
			<div style="max-width: 600px; margin: 0 auto; padding: 20px;">
				<h2 style="color: #8B0000;">Monthly Limit Reached</h2>
				<p>Hi %s,</p>
				<p>You\'ve reached your monthly limit of %d tracks on your %s plan.</p>
				<p>Want to keep mastering? Upgrade your plan to get more tracks per month or unlimited mastering!</p>
				<p style="text-align: center; margin: 30px 0;">
					<a href="%s" style="background: linear-gradient(135deg, #8B0000, #DC143C); color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">Upgrade Now</a>
				</p>
				<p>Best regards,<br>The Teknup Team</p>
			</div>
			</body></html>',
			esc_html( $user->display_name ),
			$usage['total'],
			esc_html( $usage['limits']['name'] ),
			esc_url( wc_get_account_endpoint_url( 'subscriptions' ) )
		);

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$result = wp_mail( $user->user_email, $subject, $message, $headers );

		if ( $result ) {
			Teknup_Mastering::log( 'Limit reached email sent to user ' . $user_id );
		} else {
			Teknup_Mastering::log( 'Failed to send limit reached email to user ' . $user_id, 'error' );
		}

		return $result;
	}

	/**
	 * Get email template
	 *
	 * @param string $template Template name.
	 * @param array  $vars Template variables.
	 * @return string Email content.
	 */
	private function get_template( $template, $vars = array() ) {
		$template_file = TEKNUP_MASTERING_PLUGIN_DIR . 'templates/emails/' . $template . '.php';

		if ( ! file_exists( $template_file ) ) {
			return $this->get_default_template( $template, $vars );
		}

		ob_start();
		extract( $vars );
		include $template_file;
		return ob_get_clean();
	}

	/**
	 * Get default email template
	 *
	 * @param string $template Template name.
	 * @param array  $vars Template variables.
	 * @return string Email content.
	 */
	private function get_default_template( $template, $vars ) {
		$defaults = array(
			'user_name' => '',
			'track_name' => '',
			'download_url' => '',
			'dashboard_url' => '',
			'upload_url' => '',
			'error_message' => '',
			'support_url' => '',
		);

		$vars = wp_parse_args( $vars, $defaults );

		$base_style = 'font-family: Arial, sans-serif; line-height: 1.6; color: #333;';
		$container_style = 'max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;';
		$header_style = 'color: #8B0000; margin-bottom: 20px;';
		$button_style = 'background: linear-gradient(135deg, #8B0000, #DC143C); color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;';

		switch ( $template ) {
			case 'job-completed':
				return sprintf(
					'<html><body style="%s">
					<div style="%s">
						<h2 style="%s">🎉 Your Track is Ready!</h2>
						<p>Hi %s,</p>
						<p>Great news! Your track <strong>%s</strong> has been mastered and is ready to download.</p>
						<p style="text-align: center;">
							<a href="%s" style="%s">Download Your Track</a>
						</p>
						<p>You can also access all your mastered tracks from your dashboard:</p>
						<p style="text-align: center;">
							<a href="%s">View Dashboard</a>
						</p>
						<p>Keep creating amazing music!</p>
						<p>Best regards,<br>The Teknup Team</p>
					</div>
					</body></html>',
					$base_style,
					$container_style,
					$header_style,
					esc_html( $vars['user_name'] ),
					esc_html( $vars['track_name'] ),
					esc_url( $vars['download_url'] ),
					$button_style,
					esc_url( $vars['dashboard_url'] )
				);

			case 'job-failed':
				return sprintf(
					'<html><body style="%s">
					<div style="%s">
						<h2 style="%s">Issue with Your Mastering Job</h2>
						<p>Hi %s,</p>
						<p>We\'re sorry, but there was an issue processing your track <strong>%s</strong>.</p>
						%s
						<p>Please try uploading your track again. If the problem persists, don\'t hesitate to contact our support team.</p>
						<p style="text-align: center;">
							<a href="%s" style="%s">Contact Support</a>
						</p>
						<p>We apologize for the inconvenience.</p>
						<p>Best regards,<br>The Teknup Team</p>
					</div>
					</body></html>',
					$base_style,
					$container_style,
					$header_style,
					esc_html( $vars['user_name'] ),
					esc_html( $vars['track_name'] ),
					! empty( $vars['error_message'] ) ? '<p><strong>Error:</strong> ' . esc_html( $vars['error_message'] ) . '</p>' : '',
					esc_url( $vars['support_url'] ),
					$button_style
				);

			case 'welcome':
				return sprintf(
					'<html><body style="%s">
					<div style="%s">
						<h2 style="%s">Welcome to Teknup AI Mastering!</h2>
						<p>Hi %s,</p>
						<p>Thank you for joining Teknup AI Mastering! We\'re excited to help you create professional-quality masters for your music.</p>
						<h3>Getting Started:</h3>
						<ol>
							<li>Upload your track</li>
							<li>Choose your mastering settings</li>
							<li>Receive your master in under a minute</li>
							<li>Download and enjoy!</li>
						</ol>
						<p style="text-align: center;">
							<a href="%s" style="%s">Upload Your First Track</a>
						</p>
						<p>Need help? Check out our <a href="%s">dashboard</a> for tips and your usage statistics.</p>
						<p>Happy mastering!</p>
						<p>Best regards,<br>The Teknup Team</p>
					</div>
					</body></html>',
					$base_style,
					$container_style,
					$header_style,
					esc_html( $vars['user_name'] ),
					esc_url( $vars['upload_url'] ),
					$button_style,
					esc_url( $vars['dashboard_url'] )
				);

			default:
				return '';
		}
	}
}
