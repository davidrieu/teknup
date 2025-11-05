<?php
/**
 * Admin Settings Page
 *
 * @package Teknup_Mastering
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap teknup-admin-settings">
	<h1><?php esc_html_e( 'Teknup AI Mastering - Settings', 'teknup-mastering' ); ?></h1>

	<form method="post" action="">
		<?php wp_nonce_field( 'teknup_mastering_settings' ); ?>

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row">
						<label for="dolby_api_key"><?php esc_html_e( 'Dolby.io API Key', 'teknup-mastering' ); ?></label>
					</th>
					<td>
						<input type="password" id="dolby_api_key" name="dolby_api_key" value="<?php echo esc_attr( $dolby_api_key ); ?>" class="regular-text">
						<p class="description"><?php esc_html_e( 'Enter your Dolby.io Media Enhancement API key.', 'teknup-mastering' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="max_file_size"><?php esc_html_e( 'Maximum File Size (MB)', 'teknup-mastering' ); ?></label>
					</th>
					<td>
						<input type="number" id="max_file_size" name="max_file_size" value="<?php echo esc_attr( $max_file_size ); ?>" min="1" max="1000" class="small-text">
						<p class="description"><?php esc_html_e( 'Maximum allowed file size for uploads in megabytes.', 'teknup-mastering' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="default_intensity"><?php esc_html_e( 'Default Intensity', 'teknup-mastering' ); ?></label>
					</th>
					<td>
						<select id="default_intensity" name="default_intensity">
							<option value="light" <?php selected( $default_intensity, 'light' ); ?>><?php esc_html_e( 'Light', 'teknup-mastering' ); ?></option>
							<option value="medium" <?php selected( $default_intensity, 'medium' ); ?>><?php esc_html_e( 'Medium', 'teknup-mastering' ); ?></option>
							<option value="heavy" <?php selected( $default_intensity, 'heavy' ); ?>><?php esc_html_e( 'Heavy', 'teknup-mastering' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Default mastering intensity.', 'teknup-mastering' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="default_lufs"><?php esc_html_e( 'Default Target LUFS', 'teknup-mastering' ); ?></label>
					</th>
					<td>
						<input type="number" id="default_lufs" name="default_lufs" value="<?php echo esc_attr( $default_lufs ); ?>" step="0.1" min="-30" max="0" class="small-text">
						<p class="description"><?php esc_html_e( 'Default target loudness in LUFS (typical: -14.0).', 'teknup-mastering' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="cleanup_days"><?php esc_html_e( 'Cleanup Days', 'teknup-mastering' ); ?></label>
					</th>
					<td>
						<input type="number" id="cleanup_days" name="cleanup_days" value="<?php echo esc_attr( $cleanup_days ); ?>" min="1" max="365" class="small-text">
						<p class="description"><?php esc_html_e( 'Number of days before automatically deleting old files and jobs.', 'teknup-mastering' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="debug_mode"><?php esc_html_e( 'Debug Mode', 'teknup-mastering' ); ?></label>
					</th>
					<td>
						<input type="checkbox" id="debug_mode" name="debug_mode" value="1" <?php checked( $debug_mode, true ); ?>>
						<label for="debug_mode"><?php esc_html_e( 'Enable debug logging', 'teknup-mastering' ); ?></label>
						<p class="description"><?php esc_html_e( 'Enable detailed logging for troubleshooting. Warning: This can generate large log files.', 'teknup-mastering' ); ?></p>
					</td>
				</tr>
			</tbody>
		</table>

		<p class="submit">
			<button type="submit" name="teknup_save_settings" class="button button-primary"><?php esc_html_e( 'Save Settings', 'teknup-mastering' ); ?></button>
		</p>
	</form>

	<hr>

	<h2><?php esc_html_e( 'Test API Connection', 'teknup-mastering' ); ?></h2>
	<p><?php esc_html_e( 'Test your Dolby.io API connection to ensure everything is configured correctly.', 'teknup-mastering' ); ?></p>

	<form method="post" action="">
		<?php wp_nonce_field( 'teknup_mastering_test_api' ); ?>
		<p class="submit">
			<button type="submit" name="teknup_test_api" class="button"><?php esc_html_e( 'Test Connection', 'teknup-mastering' ); ?></button>
		</p>
	</form>

	<hr>

	<h2><?php esc_html_e( 'System Information', 'teknup-mastering' ); ?></h2>
	<table class="widefat">
		<tbody>
			<tr>
				<td><strong><?php esc_html_e( 'Plugin Version', 'teknup-mastering' ); ?></strong></td>
				<td><?php echo esc_html( TEKNUP_MASTERING_VERSION ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'WordPress Version', 'teknup-mastering' ); ?></strong></td>
				<td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'PHP Version', 'teknup-mastering' ); ?></strong></td>
				<td><?php echo esc_html( phpversion() ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'Upload Directory', 'teknup-mastering' ); ?></strong></td>
				<td>
					<?php echo esc_html( TEKNUP_MASTERING_UPLOAD_DIR ); ?>
					<?php if ( is_writable( TEKNUP_MASTERING_UPLOAD_DIR ) ) : ?>
						<span style="color: green;">✓ <?php esc_html_e( 'Writable', 'teknup-mastering' ); ?></span>
					<?php else : ?>
						<span style="color: red;">✗ <?php esc_html_e( 'Not Writable', 'teknup-mastering' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'WooCommerce', 'teknup-mastering' ); ?></strong></td>
				<td>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
						<span style="color: green;">✓ <?php esc_html_e( 'Active', 'teknup-mastering' ); ?></span>
						(<?php echo esc_html( WC()->version ); ?>)
					<?php else : ?>
						<span style="color: red;">✗ <?php esc_html_e( 'Not Active', 'teknup-mastering' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'WooCommerce Subscriptions', 'teknup-mastering' ); ?></strong></td>
				<td>
					<?php if ( class_exists( 'WC_Subscriptions' ) ) : ?>
						<span style="color: green;">✓ <?php esc_html_e( 'Active', 'teknup-mastering' ); ?></span>
						(<?php echo esc_html( WC_Subscriptions::$version ); ?>)
					<?php else : ?>
						<span style="color: red;">✗ <?php esc_html_e( 'Not Active', 'teknup-mastering' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
		</tbody>
	</table>
</div>
