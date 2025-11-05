<?php
/**
 * Subscription Manager - WooCommerce Subscriptions integration
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subscription_Manager class
 */
class Subscription_Manager {

	/**
	 * Plan limits
	 *
	 * @var array
	 */
	private $plan_limits = array(
		'free-trial' => array(
			'name'           => 'Free Trial',
			'monthly_limit'  => 3,
			'priority_queue' => false,
			'advanced_controls' => false,
			'batch_processing' => false,
			'api_access'      => false,
		),
		'starter' => array(
			'name'           => 'Starter',
			'monthly_limit'  => 20,
			'priority_queue' => false,
			'advanced_controls' => true,
			'batch_processing' => false,
			'api_access'      => false,
		),
		'pro' => array(
			'name'           => 'Pro',
			'monthly_limit'  => -1, // Unlimited
			'priority_queue' => true,
			'advanced_controls' => true,
			'batch_processing' => true,
			'batch_size'      => 5,
			'api_access'      => false,
		),
		'label' => array(
			'name'           => 'Label',
			'monthly_limit'  => -1, // Unlimited
			'priority_queue' => true,
			'advanced_controls' => true,
			'batch_processing' => true,
			'batch_size'      => 10,
			'api_access'      => true,
		),
	);

	/**
	 * Get user's active subscription
	 *
	 * @param int $user_id User ID.
	 * @return object|null Subscription object or null.
	 */
	public function get_active_subscription( $user_id ) {
		if ( ! function_exists( 'wcs_get_users_subscriptions' ) ) {
			return null;
		}

		$subscriptions = wcs_get_users_subscriptions( $user_id );

		foreach ( $subscriptions as $subscription ) {
			if ( $subscription->has_status( 'active' ) ) {
				return $subscription;
			}
		}

		return null;
	}

	/**
	 * Get user's plan
	 *
	 * @param int $user_id User ID.
	 * @return string|null Plan slug or null.
	 */
	public function get_user_plan( $user_id ) {
		// Check if user has used free trial
		$free_trial_used = get_user_meta( $user_id, 'teknup_free_trial_used', true );

		$subscription = $this->get_active_subscription( $user_id );

		if ( ! $subscription ) {
			// No active subscription, check if eligible for free trial
			if ( ! $free_trial_used ) {
				return 'free-trial';
			}
			return null;
		}

		// Get subscription product
		$items = $subscription->get_items();
		$product = null;

		foreach ( $items as $item ) {
			$product = $item->get_product();
			break;
		}

		if ( ! $product ) {
			return null;
		}

		// Get plan from product meta
		$plan_slug = get_post_meta( $product->get_id(), '_teknup_plan_slug', true );

		if ( empty( $plan_slug ) ) {
			// Try to determine from product name
			$product_name = strtolower( $product->get_name() );

			if ( strpos( $product_name, 'label' ) !== false ) {
				$plan_slug = 'label';
			} elseif ( strpos( $product_name, 'pro' ) !== false ) {
				$plan_slug = 'pro';
			} elseif ( strpos( $product_name, 'starter' ) !== false ) {
				$plan_slug = 'starter';
			}
		}

		return $plan_slug;
	}

	/**
	 * Get plan limits
	 *
	 * @param string $plan_slug Plan slug.
	 * @return array|null Plan limits or null.
	 */
	public function get_plan_limits( $plan_slug ) {
		return isset( $this->plan_limits[ $plan_slug ] ) ? $this->plan_limits[ $plan_slug ] : null;
	}

	/**
	 * Get user's plan limits
	 *
	 * @param int $user_id User ID.
	 * @return array|null Plan limits or null.
	 */
	public function get_user_limits( $user_id ) {
		$plan = $this->get_user_plan( $user_id );

		if ( ! $plan ) {
			return null;
		}

		return $this->get_plan_limits( $plan );
	}

	/**
	 * Check if user can upload
	 *
	 * @param int $user_id User ID.
	 * @return bool|WP_Error True if can upload, WP_Error otherwise.
	 */
	public function can_user_upload( $user_id ) {
		$limits = $this->get_user_limits( $user_id );

		if ( ! $limits ) {
			return new \WP_Error(
				'no_subscription',
				__( 'You need an active subscription to use this service.', 'teknup-mastering' )
			);
		}

		// Check if unlimited
		if ( -1 === $limits['monthly_limit'] ) {
			return true;
		}

		// Check monthly usage
		$job_manager = new Job_Manager();
		$usage = $job_manager->get_monthly_usage( $user_id );

		if ( $usage >= $limits['monthly_limit'] ) {
			return new \WP_Error(
				'limit_reached',
				sprintf(
					__( 'You have reached your monthly limit of %d tracks. Please upgrade your plan to continue.', 'teknup-mastering' ),
					$limits['monthly_limit']
				)
			);
		}

		return true;
	}

	/**
	 * Get user's usage info
	 *
	 * @param int $user_id User ID.
	 * @return array Usage info.
	 */
	public function get_user_usage( $user_id ) {
		$plan = $this->get_user_plan( $user_id );
		$limits = $this->get_user_limits( $user_id );

		$job_manager = new Job_Manager();
		$used = $job_manager->get_monthly_usage( $user_id );

		$total = $limits ? $limits['monthly_limit'] : 0;
		$remaining = -1 === $total ? -1 : max( 0, $total - $used );

		return array(
			'plan'      => $plan,
			'limits'    => $limits,
			'used'      => $used,
			'total'     => $total,
			'remaining' => $remaining,
			'unlimited' => -1 === $total,
		);
	}

	/**
	 * Mark free trial as used
	 *
	 * @param int $user_id User ID.
	 */
	public function mark_free_trial_used( $user_id ) {
		$plan = $this->get_user_plan( $user_id );

		if ( 'free-trial' === $plan ) {
			$limits = $this->get_plan_limits( 'free-trial' );
			$job_manager = new Job_Manager();
			$usage = $job_manager->get_monthly_usage( $user_id );

			// Mark as used when limit is reached
			if ( $usage >= $limits['monthly_limit'] ) {
				update_user_meta( $user_id, 'teknup_free_trial_used', true );
				Teknup_Mastering::log( 'Free trial marked as used for user ' . $user_id );
			}
		}
	}

	/**
	 * Reset monthly counter (called on subscription renewal)
	 *
	 * @param object $subscription Subscription object.
	 */
	public function reset_monthly_counter( $subscription ) {
		$user_id = $subscription->get_user_id();

		// Delete cached usage data
		delete_transient( 'teknup_monthly_usage_' . $user_id );

		Teknup_Mastering::log( 'Monthly counter reset for user ' . $user_id );

		// Send email notification
		$user = get_userdata( $user_id );
		if ( $user ) {
			$to = $user->user_email;
			$subject = __( 'Your Teknup Mastering subscription has been renewed', 'teknup-mastering' );
			$message = sprintf(
				__( 'Hi %s,

Your Teknup Mastering subscription has been renewed successfully. Your monthly mastering quota has been reset.

Continue creating amazing music!

Best regards,
The Teknup Team', 'teknup-mastering' ),
				$user->display_name
			);

			wp_mail( $to, $subject, $message );
		}
	}

	/**
	 * Handle subscription cancellation
	 *
	 * @param object $subscription Subscription object.
	 */
	public function handle_cancellation( $subscription ) {
		$user_id = $subscription->get_user_id();

		Teknup_Mastering::log( 'Subscription cancelled for user ' . $user_id );

		// Send email notification
		$user = get_userdata( $user_id );
		if ( $user ) {
			$to = $user->user_email;
			$subject = __( 'Your Teknup Mastering subscription has been cancelled', 'teknup-mastering' );
			$message = sprintf(
				__( 'Hi %s,

We\'re sorry to see you go! Your Teknup Mastering subscription has been cancelled.

You can continue to use the service until the end of your current billing period. After that, your account will be downgraded to the free trial (if available).

If you have any feedback or questions, please don\'t hesitate to contact us.

Best regards,
The Teknup Team', 'teknup-mastering' ),
				$user->display_name
			);

			wp_mail( $to, $subject, $message );
		}
	}

	/**
	 * Handle subscription expiration
	 *
	 * @param object $subscription Subscription object.
	 */
	public function handle_expiration( $subscription ) {
		$user_id = $subscription->get_user_id();

		Teknup_Mastering::log( 'Subscription expired for user ' . $user_id );

		// Send email notification
		$user = get_userdata( $user_id );
		if ( $user ) {
			$to = $user->user_email;
			$subject = __( 'Your Teknup Mastering subscription has expired', 'teknup-mastering' );
			$message = sprintf(
				__( 'Hi %s,

Your Teknup Mastering subscription has expired.

To continue using our service, please renew your subscription from your account page.

We hope to see you back soon!

Best regards,
The Teknup Team', 'teknup-mastering' ),
				$user->display_name
			);

			wp_mail( $to, $subject, $message );
		}
	}

	/**
	 * Get all plan slugs
	 *
	 * @return array Plan slugs.
	 */
	public function get_all_plans() {
		return array_keys( $this->plan_limits );
	}

	/**
	 * Check if user has feature
	 *
	 * @param int    $user_id User ID.
	 * @param string $feature Feature key.
	 * @return bool Has feature.
	 */
	public function user_has_feature( $user_id, $feature ) {
		$limits = $this->get_user_limits( $user_id );

		if ( ! $limits ) {
			return false;
		}

		return isset( $limits[ $feature ] ) && $limits[ $feature ];
	}
}
