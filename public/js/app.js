/**
 * Teknup AI Mastering - Frontend JavaScript
 * Simplified version without React build process
 */

(function($) {
	'use strict';

	var TekupMastering = {
		init: function() {
			this.setupUpload();
			this.setupJobPolling();
			this.setupAudioPlayer();
		},

		setupUpload: function() {
			var $uploadArea = $('.teknup-upload-area');
			var $fileInput = $('#teknup-file-input');

			// Click to upload
			$uploadArea.on('click', function() {
				$fileInput.click();
			});

			// Drag and drop
			$uploadArea.on('dragover', function(e) {
				e.preventDefault();
				e.stopPropagation();
				$(this).addClass('dragging');
			});

			$uploadArea.on('dragleave', function(e) {
				e.preventDefault();
				e.stopPropagation();
				$(this).removeClass('dragging');
			});

			$uploadArea.on('drop', function(e) {
				e.preventDefault();
				e.stopPropagation();
				$(this).removeClass('dragging');

				var files = e.originalEvent.dataTransfer.files;
				if (files.length > 0) {
					TekupMastering.handleFileUpload(files[0]);
				}
			});

			// File input change
			$fileInput.on('change', function() {
				if (this.files.length > 0) {
					TekupMastering.handleFileUpload(this.files[0]);
				}
			});

			// Form submission
			$('#teknup-upload-form').on('submit', function(e) {
				e.preventDefault();
				TekupMastering.createJob();
			});
		},

		handleFileUpload: function(file) {
			// Validate file
			var allowedTypes = ['audio/wav', 'audio/mpeg', 'audio/mp3', 'audio/flac', 'audio/aiff'];
			var maxSize = 500 * 1024 * 1024; // 500 MB

			if (!allowedTypes.includes(file.type) && !file.name.match(/\.(wav|mp3|flac|aiff|aif)$/i)) {
				alert('Invalid file type. Only WAV, MP3, FLAC, and AIFF files are allowed.');
				return;
			}

			if (file.size > maxSize) {
				alert('File size exceeds 500 MB limit.');
				return;
			}

			// Show progress
			$('.teknup-upload-status').html('<p>Uploading file...</p>');
			$('.teknup-progress-container').show();

			// Create FormData
			var formData = new FormData();
			formData.append('file', file);

			// Upload file
			$.ajax({
				url: teknupMastering.apiUrl + '/upload',
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				xhr: function() {
					var xhr = new window.XMLHttpRequest();
					xhr.upload.addEventListener('progress', function(e) {
						if (e.lengthComputable) {
							var percent = Math.round((e.loaded / e.total) * 100);
							$('.teknup-progress-bar').css('width', percent + '%');
							$('.teknup-progress-text').text(percent + '%');
						}
					}, false);
					return xhr;
				},
				beforeSend: function(xhr) {
					xhr.setRequestHeader('X-WP-Nonce', teknupMastering.nonce);
				},
				success: function(response) {
					if (response.success) {
						// Store file info
						$('#teknup-file-path').val(response.file.file_path);
						$('#teknup-file-size').val(response.file.file_size);
						$('#teknup-original-filename').val(response.file.original_filename);

						$('.teknup-upload-status').html('<p class="success">File uploaded successfully! Configure your settings and click "Start Mastering".</p>');
						$('.teknup-settings-panel').show();
						$('.teknup-start-button').show();
					} else {
						$('.teknup-upload-status').html('<p class="error">Upload failed: ' + response.message + '</p>');
					}
				},
				error: function(xhr) {
					var message = 'Upload failed. Please try again.';
					if (xhr.responseJSON && xhr.responseJSON.message) {
						message = xhr.responseJSON.message;
					}
					$('.teknup-upload-status').html('<p class="error">' + message + '</p>');
				}
			});
		},

		createJob: function() {
			var jobData = {
				file_path: $('#teknup-file-path').val(),
				original_filename: $('#teknup-original-filename').val(),
				file_size: $('#teknup-file-size').val(),
				intensity: $('#teknup-intensity').val(),
				genre: $('#teknup-genre').val(),
				target_lufs: parseFloat($('#teknup-target-lufs').val())
			};

			$('.teknup-upload-status').html('<p>Starting mastering job...</p>');

			$.ajax({
				url: teknupMastering.apiUrl + '/job',
				type: 'POST',
				data: JSON.stringify(jobData),
				contentType: 'application/json',
				beforeSend: function(xhr) {
					xhr.setRequestHeader('X-WP-Nonce', teknupMastering.nonce);
				},
				success: function(response) {
					if (response.success) {
						$('.teknup-upload-status').html('<p class="success">Job started! Job ID: ' + response.job_id + '</p>');
						$('#current-job-id').val(response.job_id);
						$('.teknup-job-status').show();
						TekupMastering.pollJobStatus(response.job_id);
					} else {
						$('.teknup-upload-status').html('<p class="error">Failed to start job: ' + response.message + '</p>');
					}
				},
				error: function(xhr) {
					var message = 'Failed to start job. Please try again.';
					if (xhr.responseJSON && xhr.responseJSON.message) {
						message = xhr.responseJSON.message;
					}
					$('.teknup-upload-status').html('<p class="error">' + message + '</p>');
				}
			});
		},

		setupJobPolling: function() {
			var jobId = $('#current-job-id').val();
			if (jobId) {
				this.pollJobStatus(jobId);
			}
		},

		pollJobStatus: function(jobId) {
			var pollInterval = setInterval(function() {
				$.ajax({
					url: teknupMastering.apiUrl + '/job/' + jobId,
					type: 'GET',
					beforeSend: function(xhr) {
						xhr.setRequestHeader('X-WP-Nonce', teknupMastering.nonce);
					},
					success: function(job) {
						$('.teknup-job-status-text').html('<span class="teknup-status ' + job.status + '">' + job.status.toUpperCase() + '</span>');

						if (job.status === 'completed') {
							clearInterval(pollInterval);
							$('.teknup-upload-status').html('<p class="success">Mastering completed!</p>');
							if (job.download_url) {
								$('.teknup-download-section').html(
									'<a href="' + job.download_url + '" class="teknup-button">Download Your Master</a>'
								);
							}
						} else if (job.status === 'failed') {
							clearInterval(pollInterval);
							var errorMsg = job.error_message || 'Job failed';
							$('.teknup-upload-status').html('<p class="error">' + errorMsg + '</p>');
						}
					},
					error: function() {
						clearInterval(pollInterval);
					}
				});
			}, 2000); // Poll every 2 seconds
		},

		setupAudioPlayer: function() {
			// Simple audio player controls
			$('.teknup-play-button').on('click', function() {
				var audio = $(this).siblings('audio')[0];
				if (audio.paused) {
					audio.play();
					$(this).text('⏸');
				} else {
					audio.pause();
					$(this).text('▶');
				}
			});
		}
	};

	$(document).ready(function() {
		TekupMastering.init();
	});

})(jQuery);
