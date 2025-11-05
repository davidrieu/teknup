<?php
/**
 * Upload Page Template
 *
 * @package Teknup_Mastering
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$subscription_manager = new \Teknup_Mastering\Subscription_Manager();
$usage = $subscription_manager->get_user_usage( get_current_user_id() );
?>

<div class="teknup-container">
	<div class="teknup-glass-card">
		<h1 style="color: var(--teknup-red-dark); text-align: center; text-transform: uppercase; letter-spacing: 3px;">
			<?php esc_html_e( 'Upload Your Track', 'teknup-mastering' ); ?>
		</h1>

		<!-- Usage Info -->
		<div class="teknup-quota">
			<div class="teknup-quota-text">
				<?php if ( $usage['unlimited'] ) : ?>
					<strong><?php esc_html_e( 'Unlimited Mastering', 'teknup-mastering' ); ?></strong> -
					<?php echo esc_html( $usage['used'] ); ?> <?php esc_html_e( 'tracks mastered this month', 'teknup-mastering' ); ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'Usage:', 'teknup-mastering' ); ?></strong>
					<?php echo esc_html( $usage['used'] ); ?> / <?php echo esc_html( $usage['total'] ); ?>
					<?php esc_html_e( 'tracks this month', 'teknup-mastering' ); ?>
				<?php endif; ?>
			</div>
			<?php if ( ! $usage['unlimited'] ) : ?>
				<div class="teknup-quota-bar">
					<div class="teknup-quota-fill" style="width: <?php echo esc_attr( ( $usage['used'] / $usage['total'] ) * 100 ); ?>%;"></div>
				</div>
			<?php endif; ?>
		</div>

		<!-- Upload Area -->
		<div class="teknup-upload-area">
			<span class="teknup-upload-icon">🎵</span>
			<div class="teknup-upload-text"><?php esc_html_e( 'Drop your track here', 'teknup-mastering' ); ?></div>
			<div class="teknup-upload-subtext"><?php esc_html_e( 'or click to browse', 'teknup-mastering' ); ?></div>
			<div class="teknup-upload-subtext"><?php esc_html_e( 'Supported formats: WAV, MP3, FLAC, AIFF (Max 500 MB)', 'teknup-mastering' ); ?></div>
		</div>

		<input type="file" id="teknup-file-input" accept=".wav,.mp3,.flac,.aiff,.aif,audio/wav,audio/mpeg,audio/mp3,audio/flac,audio/aiff" style="display: none;">

		<!-- Progress Bar -->
		<div class="teknup-progress-container" style="display: none;">
			<div class="teknup-progress-bar" style="width: 0%;"></div>
			<div class="teknup-progress-text">0%</div>
		</div>

		<!-- Upload Status -->
		<div class="teknup-upload-status"></div>

		<!-- Settings Panel -->
		<form id="teknup-upload-form">
			<input type="hidden" id="teknup-file-path" name="file_path">
			<input type="hidden" id="teknup-file-size" name="file_size">
			<input type="hidden" id="teknup-original-filename" name="original_filename">

			<div class="teknup-settings-panel" style="display: none;">
				<h3 class="teknup-settings-title"><?php esc_html_e( 'Mastering Settings', 'teknup-mastering' ); ?></h3>

				<div class="teknup-setting-row">
					<label class="teknup-setting-label" for="teknup-intensity"><?php esc_html_e( 'Intensity', 'teknup-mastering' ); ?></label>
					<select id="teknup-intensity" name="intensity" class="teknup-select">
						<option value="light"><?php esc_html_e( 'Light - Subtle Enhancement', 'teknup-mastering' ); ?></option>
						<option value="medium" selected><?php esc_html_e( 'Medium - Balanced', 'teknup-mastering' ); ?></option>
						<option value="heavy"><?php esc_html_e( 'Heavy - Maximum Impact', 'teknup-mastering' ); ?></option>
					</select>
				</div>

				<div class="teknup-setting-row">
					<label class="teknup-setting-label" for="teknup-genre"><?php esc_html_e( 'Genre', 'teknup-mastering' ); ?></label>
					<select id="teknup-genre" name="genre" class="teknup-select">
						<option value="electronic" selected><?php esc_html_e( 'Electronic / Techno', 'teknup-mastering' ); ?></option>
						<option value="house"><?php esc_html_e( 'House', 'teknup-mastering' ); ?></option>
						<option value="trance"><?php esc_html_e( 'Trance', 'teknup-mastering' ); ?></option>
						<option value="drum-bass"><?php esc_html_e( 'Drum & Bass', 'teknup-mastering' ); ?></option>
						<option value="dubstep"><?php esc_html_e( 'Dubstep', 'teknup-mastering' ); ?></option>
						<option value="ambient"><?php esc_html_e( 'Ambient', 'teknup-mastering' ); ?></option>
					</select>
				</div>

				<?php if ( $subscription_manager->user_has_feature( get_current_user_id(), 'advanced_controls' ) ) : ?>
					<div class="teknup-setting-row">
						<label class="teknup-setting-label" for="teknup-target-lufs"><?php esc_html_e( 'Target LUFS', 'teknup-mastering' ); ?></label>
						<input type="number" id="teknup-target-lufs" name="target_lufs" value="-14.0" step="0.1" min="-30" max="0" class="teknup-input">
						<small style="color: var(--teknup-gray-light);"><?php esc_html_e( 'Typical streaming: -14.0 LUFS', 'teknup-mastering' ); ?></small>
					</div>
				<?php endif; ?>
			</div>

			<div style="text-align: center; margin: 30px 0;">
				<button type="submit" class="teknup-button teknup-start-button" style="display: none;">
					<?php esc_html_e( 'Start Mastering', 'teknup-mastering' ); ?>
				</button>
			</div>
		</form>

		<!-- Job Status -->
		<input type="hidden" id="current-job-id">
		<div class="teknup-job-status" style="display: none; text-align: center; margin: 30px 0;">
			<h3 style="color: var(--teknup-red-dark); text-transform: uppercase; letter-spacing: 2px;">
				<?php esc_html_e( 'Processing Status', 'teknup-mastering' ); ?>
			</h3>
			<div class="teknup-job-status-text"></div>
		</div>

		<!-- Download Section -->
		<div class="teknup-download-section" style="text-align: center; margin: 30px 0;"></div>
	</div>
</div>
