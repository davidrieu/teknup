/**
 * Teknup AI Mastering - Admin JavaScript
 */

(function($) {
	'use strict';

	$(document).ready(function() {
		// Auto-refresh jobs page every 30 seconds if on jobs page
		if ($('.teknup-admin-jobs').length > 0) {
			setInterval(function() {
				location.reload();
			}, 30000);
		}

		// Confirm before clearing logs
		$('button[name="teknup_clear_logs"]').on('click', function(e) {
			if (!confirm(teknupMastering.confirmClearLogs || 'Are you sure you want to clear all logs?')) {
				e.preventDefault();
			}
		});

		// Toggle password visibility
		$('.teknup-toggle-password').on('click', function() {
			var input = $(this).siblings('input');
			if (input.attr('type') === 'password') {
				input.attr('type', 'text');
				$(this).text('Hide');
			} else {
				input.attr('type', 'password');
				$(this).text('Show');
			}
		});

		// Live stats update (if on dashboard)
		if ($('.teknup-admin-dashboard').length > 0) {
			updateDashboardStats();
			setInterval(updateDashboardStats, 60000); // Every minute
		}
	});

	function updateDashboardStats() {
		// This would make an AJAX call to get updated stats
		// For now, it's a placeholder
		console.log('Updating dashboard stats...');
	}

})(jQuery);
