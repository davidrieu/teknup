<?php
/**
 * Frontend - Public interface
 *
 * @package Teknup_Mastering
 */

namespace Teknup_Mastering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend class
 */
class Frontend {

	/**
	 * Enqueue public styles
	 */
	public function enqueue_styles() {
		if ( is_account_page() || $this->is_teknup_endpoint() ) {
			wp_enqueue_style(
				'teknup-mastering-public',
				TEKNUP_MASTERING_PLUGIN_URL . 'public/css/public.css',
				array(),
				TEKNUP_MASTERING_VERSION
			);
		}
	}

	/**
	 * Enqueue public scripts
	 */
	public function enqueue_scripts() {
		if ( is_account_page() || $this->is_teknup_endpoint() ) {
			wp_enqueue_script(
				'teknup-mastering-app',
				TEKNUP_MASTERING_PLUGIN_URL . 'public/js/app.js',
				array( 'jquery', 'wp-element', 'wp-api' ),
				TEKNUP_MASTERING_VERSION,
				true
			);

			wp_localize_script( 'teknup-mastering-app', 'teknupMastering', array(
				'apiUrl'    => rest_url( 'teknup-mastering/v1' ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'uploadUrl' => wc_get_account_endpoint_url( 'teknup-upload' ),
				'dashboardUrl' => wc_get_account_endpoint_url( 'teknup-dashboard' ),
			) );
		}
	}

	/**
	 * Add my account menu items
	 *
	 * @param array $items Menu items.
	 * @return array Modified menu items.
	 */
	public function add_my_account_menu_items( $items ) {
		$new_items = array();

		// Insert after dashboard
		foreach ( $items as $key => $item ) {
			$new_items[ $key ] = $item;

			if ( 'dashboard' === $key ) {
				$new_items['teknup-dashboard'] = __( 'Teknup Dashboard', 'teknup-mastering' );
				$new_items['teknup-upload'] = __( 'Upload Track', 'teknup-mastering' );
				$new_items['teknup-history'] = __( 'Mastering History', 'teknup-mastering' );
			}
		}

		return $new_items;
	}

	/**
	 * Add my account endpoints
	 */
	public function add_my_account_endpoints() {
		add_rewrite_endpoint( 'teknup-dashboard', EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( 'teknup-upload', EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( 'teknup-history', EP_ROOT | EP_PAGES );
	}

	/**
	 * Dashboard endpoint content
	 */
	public function dashboard_endpoint_content() {
		include TEKNUP_MASTERING_PLUGIN_DIR . 'public/partials/dashboard.php';
	}

	/**
	 * Upload endpoint content
	 */
	public function upload_endpoint_content() {
		include TEKNUP_MASTERING_PLUGIN_DIR . 'public/partials/upload.php';
	}

	/**
	 * History endpoint content
	 */
	public function history_endpoint_content() {
		include TEKNUP_MASTERING_PLUGIN_DIR . 'public/partials/history.php';
	}

	/**
	 * Check if current page is a Teknup endpoint
	 *
	 * @return bool
	 */
	private function is_teknup_endpoint() {
		global $wp;

		$endpoints = array( 'teknup-dashboard', 'teknup-upload', 'teknup-history' );

		foreach ( $endpoints as $endpoint ) {
			if ( isset( $wp->query_vars[ $endpoint ] ) ) {
				return true;
			}
		}

		return false;
	}
}
