/* AI Internal Linking Manager - Admin JavaScript (v8.0) */
jQuery(document).ready(function ($) {
	'use strict';

	let progressInterval = null;
	let notificationTimer = null;
	let isProcessingBatch = false;
	let consecutiveErrors = 0;

	init();

	function init() {
		bindGlobalEvents();
		bindKeywordsEvents();
		bindSettingsEvents();
		bindImportExportEvents();
		bindReportsEvents();
		bindTrashEvents();

		// Poll progress only if queue is currently active.
		const initialPending = parseInt($('#aiinlito-processing-count').text(), 10) || 0;
		if (initialPending > 0 && $('#aiinlito-progress-container').length) {
			startProgressPolling();
		}
	}

	/* =========================================================================
	 * Utilities
	 * ========================================================================= */

	function escapeHtml(str) {
		return String(str === null || str === undefined ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function extractErrorMessage(response, fallback) {
		if (response && response.data) {
			if (typeof response.data === 'string') {
				return response.data;
			}
			if (response.data.message) {
				return response.data.message;
			}
		}
		return fallback || 'An unexpected error occurred.';
	}

	function setButtonLoading($btn, loading) {
		if (!$btn || !$btn.length) {
			return;
		}
		const $text = $btn.find('.aiinlito-btn-text');
		const $spinner = $btn.find('.aiinlito-spinner');

		$btn.prop('disabled', loading);
		if ($text.length && $spinner.length) {
			$text.toggle(!loading);
			$spinner.toggle(loading);
		}
	}

	function showNotification(message, type, duration) {
		duration = duration || 5000;

		if (notificationTimer) {
			clearTimeout(notificationTimer);
		}

		$('.aiinlito-notification').remove();

		const safeType = ['success', 'error', 'warning'].indexOf(type) !== -1 ? type : 'success';
		const $notice = $('<div>', {
			class: 'aiinlito-notification aiinlito-notification-' + safeType,
			role: 'alert',
			'aria-live': 'polite',
			text: message
		});

		const $container = $('.aiinlito-container').length ? $('.aiinlito-container') : $('.wrap');
		$container.prepend($notice);

		$notice.on('click', function () {
			$(this).fadeOut(200, function () {
				$(this).remove();
			});
		});

		notificationTimer = setTimeout(function () {
			$notice.fadeOut(300, function () {
				$(this).remove();
			});
		}, duration);
	}

	function triggerPostExportCsv() {
		const $form = $('<form>', {
			method: 'POST',
			action: aiinlito_ajax.ajax_url,
			style: 'display:none;'
		});

		$form.append($('<input>', { type: 'hidden', name: 'action', value: 'aiinlito_export_keywords' }));
		$form.append($('<input>', { type: 'hidden', name: 'nonce', value: aiinlito_ajax.nonce }));

		$('body').append($form);
		$form.trigger('submit');
		$form.remove();
	}

	function downloadBlob(content, filename, mimeType) {
		const blob = new Blob([content], { type: mimeType });
		const url = window.URL.createObjectURL(blob);
		const a = document.createElement('a');
		a.href = url;
		a.download = filename;
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		window.URL.revokeObjectURL(url);
	}

	/* =========================================================================
	 * Global & Modal Events
	 * ========================================================================= */

	function bindGlobalEvents() {
		$(document).on('click', '.aiinlito-modal-close, .aiinlito-modal-overlay', function () {
			$('.aiinlito-modal').hide();
		});

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape') {
				$('.aiinlito-modal:visible').hide();
			}
		});

		// View linked pages report (used on Keywords & Reports pages).
		$(document).on('click', '.aiinlito-view-usage', function (e) {
			e.preventDefault();
			const keywordId = $(this).data('keyword-id');
			if (keywordId) {
				openUsageInNewTab(keywordId);
			}
		});

		// Export settings JSON (used on Settings & Import/Export pages).
		$(document).on('click', '#aiinlito-export-settings', function () {
			const $btn = $(this);
			setButtonLoading($btn, true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_export_settings',
				nonce: aiinlito_ajax.nonce
			})
				.done(function (response) {
					if (response && response.success) {
						const jsonStr = JSON.stringify(response.data, null, 2);
						const dateStr = new Date().toISOString().slice(0, 10);
						downloadBlob(jsonStr, 'aiinlito-settings-' + dateStr + '.json', 'application/json;charset=utf-8;');
						showNotification('Settings exported as JSON.', 'success');
					} else {
						showNotification(extractErrorMessage(response, 'Failed to export settings.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Failed to export settings.', 'error');
				})
				.always(function () {
					setButtonLoading($btn, false);
				});
		});

		$(window).on('beforeunload', function () {
			if (progressInterval) {
				clearInterval(progressInterval);
			}
			if (notificationTimer) {
				clearTimeout(notificationTimer);
			}
		});
	}

	/* =========================================================================
	 * Progress Polling & Batch Processing
	 * ========================================================================= */

	function updateProgressUI(progress) {
		if (!progress) {
			return;
		}

		$('#aiinlito-processing-count').text(progress.pending);

		if (progress.pending > 0) {
			$('#aiinlito-progress-container').show();
			$('#aiinlito-progress-fill').css('width', progress.percentage + '%');
			$('#aiinlito-progress-text').text(progress.percentage + '%');

			const batchSize = Math.max(1, parseInt(aiinlito_ajax.batch_size, 10) || 20);
			const remainingBatches = Math.ceil(progress.pending / batchSize);
			$('#aiinlito-progress-eta').text(
				progress.pending + ' posts left (~' + remainingBatches + ' batch' + (remainingBatches === 1 ? '' : 'es') + ')'
			);
		} else {
			$('#aiinlito-progress-container').hide();
			stopProgressPolling();
		}
	}

	function startProgressPolling() {
		stopProgressPolling();
		progressInterval = setInterval(function () {
			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_get_progress',
				nonce: aiinlito_ajax.progress_nonce
			}).done(function (response) {
				if (response && response.success) {
					updateProgressUI(response.data);
				}
			});
		}, 4000);
	}

	function stopProgressPolling() {
		if (progressInterval) {
			clearInterval(progressInterval);
			progressInterval = null;
		}
	}

	function runBatchProcessing($btn, scanAll) {
		if (isProcessingBatch) {
			return;
		}
		isProcessingBatch = true;
		consecutiveErrors = 0;
		setButtonLoading($btn, true);

		function processNext(isFirst) {
			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_process_keywords',
				nonce: aiinlito_ajax.process_nonce,
				scan_all: isFirst && scanAll ? '1' : '0'
			})
				.done(function (response) {
					if (response && response.success && response.data && response.data.progress) {
						consecutiveErrors = 0;
						const progress = response.data.progress;
						updateProgressUI(progress);

						if (progress.pending > 0) {
							setTimeout(function () {
								processNext(false);
							}, 1500);
						} else {
							isProcessingBatch = false;
							setButtonLoading($btn, false);
							showNotification('All queued posts processed successfully!', 'success');
							setTimeout(function () {
								location.reload();
							}, 1200);
						}
					} else {
						isProcessingBatch = false;
						setButtonLoading($btn, false);
						showNotification(extractErrorMessage(response, 'Processing failed.'), 'error');
					}
				})
				.fail(function () {
					consecutiveErrors++;
					if (consecutiveErrors < 3) {
						setTimeout(function () {
							processNext(false);
						}, 3000);
					} else {
						isProcessingBatch = false;
						setButtonLoading($btn, false);
						showNotification('Processing stopped due to repeated server errors. Remaining items will continue via WP-Cron.', 'error', 8000);
					}
				});
		}

		processNext(true);
	}

	/* =========================================================================
	 * Keywords Page
	 * ========================================================================= */

	function bindKeywordsEvents() {
		if (!$('#aiinlito-add-keyword-form').length) {
			return;
		}

		// Add keyword.
		$('#aiinlito-add-keyword-form').on('submit', function (e) {
			e.preventDefault();

			const $form = $(this);
			const $btn = $form.find('button[type="submit"]');
			const keyword = $('#aiinlito_keyword').val().trim();
			const targetUrl = $('#aiinlito_target_url').val().trim();

			if (!keyword || !targetUrl) {
				showNotification('Please enter both a keyword and target URL.', 'error');
				return;
			}

			setButtonLoading($btn, true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_add_keyword',
				nonce: aiinlito_ajax.nonce,
				keyword: keyword,
				target_url: targetUrl
			})
				.done(function (response) {
					if (response && response.success) {
						showNotification('Keyword added and queued for linking!', 'success');
						$form[0].reset();
						setTimeout(function () {
							location.reload();
						}, 1000);
					} else {
						showNotification(extractErrorMessage(response, 'Failed to add keyword.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Request failed while adding keyword.', 'error');
				})
				.always(function () {
					setButtonLoading($btn, false);
				});
		});

		// Open Edit Modal.
		$(document).on('click', '.aiinlito-edit-keyword', function () {
			$('#aiinlito_edit_id').val($(this).data('keyword-id'));
			$('#aiinlito_edit_keyword').val($(this).data('keyword'));
			$('#aiinlito_edit_url').val($(this).data('url'));
			$('#aiinlito-edit-modal').show();
			$('#aiinlito_edit_keyword').trigger('focus');
		});

		// Submit Edit Keyword.
		$('#aiinlito-edit-keyword-form').on('submit', function (e) {
			e.preventDefault();

			const $btn = $(this).find('button[type="submit"]');
			setButtonLoading($btn, true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_edit_keyword',
				nonce: aiinlito_ajax.nonce,
				keyword_id: $('#aiinlito_edit_id').val(),
				keyword: $('#aiinlito_edit_keyword').val().trim(),
				target_url: $('#aiinlito_edit_url').val().trim()
			})
				.done(function (response) {
					if (response && response.success) {
						$('#aiinlito-edit-modal').hide();
						showNotification(response.data.message || 'Keyword updated!', 'success');
						setTimeout(function () {
							location.reload();
						}, 1000);
					} else {
						showNotification(extractErrorMessage(response, 'Failed to update keyword.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Request failed while updating keyword.', 'error');
				})
				.always(function () {
					setButtonLoading($btn, false);
				});
		});

		// Delete single keyword.
		$(document).on('click', '.aiinlito-delete-keyword', function () {
			const $btn = $(this);
			const keywordId = $btn.data('keyword-id');
			const $row = $btn.closest('tr');

			if (!window.confirm('Move this keyword to trash and unwrap its internal links from your posts?')) {
				return;
			}

			setButtonLoading($btn, true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_delete_keyword',
				nonce: aiinlito_ajax.nonce,
				keyword_id: keywordId
			})
				.done(function (response) {
					if (response && response.success) {
						showNotification(response.data.message || 'Keyword moved to trash.', 'success');
						$row.fadeOut(250, function () {
							$row.remove();
							updateKeywordStatsAfterDelete(1);
						});
					} else {
						showNotification(extractErrorMessage(response, 'Failed to delete keyword.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Request failed while deleting keyword.', 'error');
				})
				.always(function () {
					setButtonLoading($btn, false);
				});
		});

		// Select all checkboxes.
		$('#aiinlito-select-all').on('change', function () {
			$('.aiinlito-keyword-checkbox').prop('checked', this.checked);
		});

		$(document).on('change', '.aiinlito-keyword-checkbox', function () {
			const total = $('.aiinlito-keyword-checkbox').length;
			const checked = $('.aiinlito-keyword-checkbox:checked').length;
			$('#aiinlito-select-all')
				.prop('checked', total > 0 && total === checked)
				.prop('indeterminate', checked > 0 && checked < total);
		});

		// Bulk delete.
		$('#aiinlito-bulk-submit').on('click', function () {
			const action = $('#aiinlito-bulk-action').val();
			const selectedIds = $('.aiinlito-keyword-checkbox:checked')
				.map(function () {
					return this.value;
				})
				.get();

			if (action !== 'delete') {
				showNotification('Please select a bulk action.', 'error');
				return;
			}
			if (!selectedIds.length) {
				showNotification('Please select at least one keyword.', 'error');
				return;
			}
			if (!window.confirm('Move ' + selectedIds.length + ' selected keyword(s) to trash and unwrap their links?')) {
				return;
			}

			const $btn = $(this);
			setButtonLoading($btn, true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_bulk_delete',
				nonce: aiinlito_ajax.nonce,
				keyword_ids: selectedIds
			})
				.done(function (response) {
					if (response && response.success) {
						const deletedIds = response.data.deleted_ids || [];
						deletedIds.forEach(function (id) {
							$('tr[data-keyword-id="' + id + '"]').fadeOut(250, function () {
								$(this).remove();
							});
						});
						updateKeywordStatsAfterDelete(deletedIds.length);
						$('#aiinlito-bulk-action').val('');
						$('#aiinlito-select-all').prop('checked', false).prop('indeterminate', false);
						showNotification(response.data.message || 'Selected keywords moved to trash.', 'success');
					} else {
						showNotification(extractErrorMessage(response, 'Bulk delete failed.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Bulk delete request failed.', 'error');
				})
				.always(function () {
					setButtonLoading($btn, false);
				});
		});

		// Scan & Process All Posts.
		$('#aiinlito-process-keywords').on('click', function () {
			if (!window.confirm('Scan all published posts in your allowed post types and insert internal links in safe batches?')) {
				return;
			}
			runBatchProcessing($(this), true);
		});
	}

	function updateKeywordStatsAfterDelete(count) {
		const $total = $('#aiinlito-total-keywords');
		const $remaining = $('#aiinlito-remaining-slots');
		if ($total.length) {
			const cur = parseInt($total.text(), 10) || 0;
			$total.text(Math.max(0, cur - count));
		}
		if ($remaining.length) {
			const rem = parseInt($remaining.text(), 10) || 0;
			$remaining.text(rem + count);
		}
	}

	/* =========================================================================
	 * XSS-Safe Usage Report Tab
	 * ========================================================================= */

	function openUsageInNewTab(keywordId) {
		const newTab = window.open('', '_blank');
		if (!newTab) {
			showNotification('Popup blocked by browser. Please allow popups for this site to view the usage report.', 'warning');
			return;
		}
		// Prevent reverse tabnabbing.
		newTab.opener = null;

		newTab.document.write(
			'<!DOCTYPE html><html><head><meta charset="utf-8"><title>Loading Keyword Usage...</title>' +
				'<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;padding:40px;background:#f8fafc;text-align:center;color:#475569;}</style>' +
				'</head><body><h3>Loading linked pages...</h3></body></html>'
		);
		newTab.document.close();

		$.post(aiinlito_ajax.ajax_url, {
			action: 'aiinlito_get_keyword_usage',
			nonce: aiinlito_ajax.nonce,
			keyword_id: keywordId
		})
			.done(function (response) {
				if (!response || !response.success || !response.data) {
					renderTabError(newTab, extractErrorMessage(response, 'Unable to load usage data.'));
					return;
				}

				const data = response.data;
				const pages = Array.isArray(data.linked_pages) ? data.linked_pages : [];
				const safeKw = escapeHtml(data.keyword);
				const safeTarget = escapeHtml(data.target_url);

				let rowsHtml = '';
				if (pages.length) {
					pages.forEach(function (page, idx) {
						rowsHtml +=
							'<div class="page-item">' +
							'<div class="page-title"><a href="' + escapeHtml(page.url) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(page.title) + '</a></div>' +
							'<div class="page-url">' + escapeHtml(page.url) + '</div>' +
							'<div class="page-meta"><span class="badge">' + escapeHtml(page.post_type) + '</span>' +
							'<span>Linked: ' + escapeHtml(page.linked_date) + '</span>' +
							'<span>#' + (idx + 1) + '</span></div>' +
							'</div>';
					});
				} else {
					rowsHtml = '<div class="empty">No published pages currently linked for this keyword.</div>';
				}

				const html =
					'<!DOCTYPE html><html><head><meta charset="utf-8"><title>Usage: ' + safeKw + '</title>' +
					'<style>' +
					'body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;margin:0;background:#f8fafc;color:#1e293b;}' +
					'.header{background:linear-gradient(135deg,#15803d,#166534);color:#fff;padding:24px 32px;}' +
					'.header h1{margin:0 0 6px;font-size:24px;}' +
					'.container{max-width:1000px;margin:24px auto;padding:0 20px;}' +
					'.summary{background:#fff;border-radius:10px;padding:20px;margin-bottom:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;}' +
					'.summary-item{background:#f8fafc;padding:12px 16px;border-radius:8px;border-left:4px solid #15803d;}' +
					'.label{font-size:12px;color:#64748b;text-transform:uppercase;margin-bottom:4px;}' +
					'.val{font-size:16px;font-weight:700;word-break:break-all;}' +
					'.page-item{background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-bottom:12px;}' +
					'.page-title a{color:#1d4ed8;font-weight:600;text-decoration:none;font-size:15px;}' +
					'.page-title a:hover{text-decoration:underline;}' +
					'.page-url{font-size:13px;color:#64748b;margin:4px 0 8px;word-break:break-all;}' +
					'.page-meta{display:flex;gap:14px;font-size:12px;color:#475569;align-items:center;}' +
					'.badge{background:#e2e8f0;padding:2px 8px;border-radius:4px;font-weight:600;}' +
					'.empty{text-align:center;padding:40px;background:#fff;border-radius:8px;color:#64748b;}' +
					'</style></head><body>' +
					'<div class="header"><h1>Keyword Usage Report</h1><div>' + safeKw + '</div></div>' +
					'<div class="container">' +
					'<div class="summary">' +
					'<div class="summary-item"><div class="label">Keyword</div><div class="val">' + safeKw + '</div></div>' +
					'<div class="summary-item"><div class="label">Target URL</div><div class="val"><a href="' + safeTarget + '" target="_blank" rel="noopener noreferrer">' + safeTarget + '</a></div></div>' +
					'<div class="summary-item"><div class="label">Linked Pages</div><div class="val">' + pages.length + '</div></div>' +
					'</div>' +
					rowsHtml +
					'</div></body></html>';

				newTab.document.open();
				newTab.document.write(html);
				newTab.document.close();
			})
			.fail(function () {
				renderTabError(newTab, 'Connection error while loading usage report.');
			});
	}

	function renderTabError(tab, msg) {
		tab.document.open();
		tab.document.write(
			'<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error</title></head>' +
				'<body style="font-family:sans-serif;padding:40px;text-align:center;">' +
				'<h2 style="color:#b91c1c;">Error</h2><p>' + escapeHtml(msg) + '</p></body></html>'
		);
		tab.document.close();
	}

	/* =========================================================================
	 * Settings Page
	 * ========================================================================= */

	function bindSettingsEvents() {
		if (!$('#aiinlito-settings-form').length) {
			return;
		}

		$('#aiinlito_process_headings').on('change', function () {
			$('#aiinlito-heading-options').toggle(this.checked);
		});

		$('#aiinlito-settings-form').on('submit', function (e) {
			e.preventDefault();

			const $btn = $(this).find('button[type="submit"]');
			setButtonLoading($btn, true);

			const payload = {
				action: 'aiinlito_save_settings',
				nonce: aiinlito_ajax.nonce,
				max_keywords: $('#aiinlito_max_keywords').val(),
				links_per_100_words: $('#aiinlito_links_per_100_words').val(),
				max_links_per_page: $('#aiinlito_max_links_per_page').val(),
				batch_size: $('#aiinlito_batch_size').val(),
				pagination_limit: $('#aiinlito_pagination_limit').val(),
				allowed_post_types: $('input[name="allowed_post_types[]"]:checked')
					.map(function () {
						return this.value;
					})
					.get(),
				allowed_headings: $('input[name="allowed_headings[]"]:checked')
					.map(function () {
						return this.value;
					})
					.get(),
				process_headings: $('#aiinlito_process_headings').is(':checked') ? '1' : '0',
				exclude_external_links: $('#aiinlito_exclude_external_links').is(':checked') ? '1' : '0',
				case_sensitive: $('#aiinlito_case_sensitive').is(':checked') ? '1' : '0',
				open_new_tab: $('#aiinlito_open_new_tab').is(':checked') ? '1' : '0',
				add_nofollow: $('#aiinlito_add_nofollow').is(':checked') ? '1' : '0',
				delete_data_on_uninstall: $('#aiinlito_delete_data_on_uninstall').is(':checked') ? '1' : '0'
			};

			$.post(aiinlito_ajax.ajax_url, payload)
				.done(function (response) {
					if (response && response.success) {
						showNotification(response.data.message || 'Settings saved!', 'success');
					} else {
						showNotification(extractErrorMessage(response, 'Failed to save settings.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Request failed while saving settings.', 'error');
				})
				.always(function () {
					setButtonLoading($btn, false);
				});
		});

		$('#aiinlito-reset-settings').on('click', function () {
			if (!window.confirm('Reset all plugin settings back to their defaults?')) {
				return;
			}
			const $btn = $(this);
			setButtonLoading($btn, true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_reset_settings',
				nonce: aiinlito_ajax.nonce
			})
				.done(function (response) {
					if (response && response.success) {
						showNotification('Settings reset to defaults. Reloading...', 'success');
						setTimeout(function () {
							location.reload();
						}, 900);
					} else {
						showNotification(extractErrorMessage(response, 'Failed to reset settings.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Failed to reset settings.', 'error');
				})
				.always(function () {
					setButtonLoading($btn, false);
				});
		});

		$('#aiinlito-import-settings-btn').on('click', function () {
			$('#aiinlito-import-settings-file').trigger('click');
		});

		$('#aiinlito-import-settings-file').on('change', function () {
			const file = this.files && this.files[0];
			if (!file) {
				return;
			}

			const formData = new FormData();
			formData.append('action', 'aiinlito_import_settings');
			formData.append('nonce', aiinlito_ajax.nonce);
			formData.append('settings_file', file);

			$.ajax({
				url: aiinlito_ajax.ajax_url,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false
			})
				.done(function (response) {
					if (response && response.success) {
						showNotification('Settings imported! Reloading...', 'success');
						setTimeout(function () {
							location.reload();
						}, 900);
					} else {
						showNotification(extractErrorMessage(response, 'Failed to import settings.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Failed to import settings JSON.', 'error');
				})
				.always(function () {
					$('#aiinlito-import-settings-file').val('');
				});
		});
	}

	/* =========================================================================
	 * Import / Export Page
	 * ========================================================================= */

	function bindImportExportEvents() {
		if (!$('#aiinlito-import-form').length) {
			return;
		}

		$('#aiinlito_import_file').on('change', function () {
			const name = this.files && this.files[0] ? this.files[0].name : 'Choose CSV file (.csv)...';
			$('.aiinlito-file-text').text(name);
		});

		$('#aiinlito-import-form').on('submit', function (e) {
			e.preventDefault();

			const fileInput = $('#aiinlito_import_file')[0];
			if (!fileInput || !fileInput.files || !fileInput.files[0]) {
				showNotification('Please select a CSV file to import.', 'error');
				return;
			}

			const formData = new FormData();
			formData.append('action', 'aiinlito_import_keywords');
			formData.append('nonce', aiinlito_ajax.nonce);
			formData.append('import_file', fileInput.files[0]);

			const $btn = $(this).find('button[type="submit"]');
			setButtonLoading($btn, true);

			$.ajax({
				url: aiinlito_ajax.ajax_url,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false
			})
				.done(function (response) {
					if (response && response.success && response.data) {
						showNotification(response.data.message, 'success');
						$('#aiinlito-import-results').show();
						$('#aiinlito-successful-imports').text(response.data.imported || 0);
						$('#aiinlito-duplicate-imports').text(response.data.duplicates || 0);
						const errs = Array.isArray(response.data.errors) ? response.data.errors : [];
						$('#aiinlito-failed-imports').text(errs.length);

						const $errList = $('#aiinlito-import-error-list').empty();
						if (errs.length) {
							const $ul = $('<ul>', { class: 'aiinlito-import-errors' });
							errs.forEach(function (errMsg) {
								$ul.append($('<li>', { text: errMsg }));
							});
							$errList.append($ul);
						}

						$('#aiinlito_import_file').val('');
						$('.aiinlito-file-text').text('Choose CSV file (.csv)...');
					} else {
						showNotification(extractErrorMessage(response, 'CSV import failed.'), 'error');
					}
				})
				.fail(function () {
					showNotification('CSV import request failed.', 'error');
				})
				.always(function () {
					setButtonLoading($btn, false);
				});
		});

		$('#aiinlito-download-sample').on('click', function () {
			const base = aiinlito_ajax.site_url || 'https://example.com/';
			const csv = [
				'Keyword,Target URL',
				'WordPress SEO,' + base + 'wordpress-seo-guide/',
				'Internal Linking,' + base + 'internal-linking-tips/',
				'Technical SEO,' + base + 'technical-seo/'
			].join('\r\n');

			downloadBlob('\uFEFF' + csv, 'aiinlito-sample-keywords.csv', 'text/csv;charset=utf-8;');
		});

		$('#aiinlito-export-csv').on('click', function () {
			triggerPostExportCsv();
		});

		$('#aiinlito-copy-sample').on('click', function () {
			const text = $('.aiinlito-code-content pre').text();
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard
					.writeText(text)
					.then(function () {
						showNotification('Sample CSV copied to clipboard.', 'success');
					})
					.catch(function () {
						showNotification('Could not copy to clipboard automatically.', 'warning');
					});
			} else {
				showNotification('Copy manually from the preview box above.', 'warning');
			}
		});
	}

	/* =========================================================================
	 * Reports Page
	 * ========================================================================= */

	function bindReportsEvents() {
		if (!$('#aiinlito-refresh-reports').length) {
			return;
		}

		$('#aiinlito-refresh-reports').on('click', function () {
			location.reload();
		});

		$('#aiinlito-export-report').on('click', function () {
			triggerPostExportCsv();
		});

		$('#aiinlito-clear-cache').on('click', function () {
			if (!window.confirm('Clear plugin transients and completed queue history older than 7 days?')) {
				return;
			}
			const $btn = $(this);
			$btn.prop('disabled', true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_clear_cache',
				nonce: aiinlito_ajax.nonce
			})
				.done(function (response) {
					if (response && response.success) {
						showNotification(response.data.message || 'Cleaned successfully.', 'success');
					} else {
						showNotification(extractErrorMessage(response, 'Cleanup failed.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Cleanup request failed.', 'error');
				})
				.always(function () {
					$btn.prop('disabled', false);
				});
		});

		$('#aiinlito-process-now').on('click', function () {
			if (!window.confirm('Queue all published posts in your allowed post types and start linking now?')) {
				return;
			}
			runBatchProcessing($(this), true);
		});

		$('#aiinlito-retry-failed').on('click', function () {
			const $btn = $(this);
			$btn.prop('disabled', true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_retry_failed',
				nonce: aiinlito_ajax.nonce
			})
				.done(function (response) {
					if (response && response.success) {
						showNotification(response.data.message || 'Failed items re-queued.', 'success');
						setTimeout(function () {
							location.reload();
						}, 900);
					} else {
						showNotification(extractErrorMessage(response, 'Retry failed.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Retry request failed.', 'error');
				})
				.always(function () {
					$btn.prop('disabled', false);
				});
		});
	}

	/* =========================================================================
	 * Trash Page
	 * ========================================================================= */

	function bindTrashEvents() {
		if (!$('#aiinlito-trash-bulk-submit').length) {
			return;
		}

		function confirmTrashAction(title, message, onConfirm) {
			$('#aiinlito-confirm-title').text(title);
			$('#aiinlito-confirm-message').text(message);
			$('#aiinlito-confirm-modal').show();

			$('#aiinlito-confirm-ok')
				.off('click')
				.on('click', function () {
					$('#aiinlito-confirm-modal').hide();
					onConfirm();
				});
		}

		$('#aiinlito-confirm-cancel').on('click', function () {
			$('#aiinlito-confirm-modal').hide();
		});

		$('#aiinlito-select-all-trash').on('change', function () {
			$('.aiinlito-trash-checkbox').prop('checked', this.checked);
		});

		$(document).on('change', '.aiinlito-trash-checkbox', function () {
			const total = $('.aiinlito-trash-checkbox').length;
			const checked = $('.aiinlito-trash-checkbox:checked').length;
			$('#aiinlito-select-all-trash').prop('checked', total > 0 && total === checked);
		});

		$(document).on('click', '.aiinlito-restore-keyword', function () {
			const $btn = $(this);
			const trashId = $btn.data('trash-id');
			$btn.prop('disabled', true);

			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_restore_keyword',
				nonce: aiinlito_ajax.nonce,
				trash_id: trashId
			})
				.done(function (response) {
					if (response && response.success) {
						showNotification(response.data.message || 'Keyword restored.', 'success');
						$('tr[data-trash-id="' + trashId + '"]').fadeOut(250, function () {
							$(this).remove();
						});
					} else {
						showNotification(extractErrorMessage(response, 'Failed to restore keyword.'), 'error');
						$btn.prop('disabled', false);
					}
				})
				.fail(function () {
					showNotification('Restore request failed.', 'error');
					$btn.prop('disabled', false);
				});
		});

		$(document).on('click', '.aiinlito-delete-permanent', function () {
			const trashId = $(this).data('trash-id');
			confirmTrashAction(
				'Delete Permanently',
				'Permanently delete this keyword from trash? This cannot be undone.',
				function () {
					$.post(aiinlito_ajax.ajax_url, {
						action: 'aiinlito_delete_permanent',
						nonce: aiinlito_ajax.nonce,
						trash_id: trashId
					})
						.done(function (response) {
							if (response && response.success) {
								showNotification('Item permanently deleted.', 'success');
								$('tr[data-trash-id="' + trashId + '"]').fadeOut(250, function () {
									$(this).remove();
								});
							} else {
								showNotification(extractErrorMessage(response, 'Delete failed.'), 'error');
							}
						})
						.fail(function () {
							showNotification('Delete request failed.', 'error');
						});
				}
			);
		});

		$('#aiinlito-trash-bulk-submit').on('click', function () {
			const action = $('#aiinlito-trash-bulk-action').val();
			const selected = $('.aiinlito-trash-checkbox:checked')
				.map(function () {
					return this.value;
				})
				.get();

			if (!action) {
				showNotification('Please select a bulk action.', 'error');
				return;
			}
			if (!selected.length) {
				showNotification('Please select items first.', 'error');
				return;
			}

			if (action === 'restore') {
				$.post(aiinlito_ajax.ajax_url, {
					action: 'aiinlito_bulk_restore',
					nonce: aiinlito_ajax.nonce,
					trash_ids: selected
				})
					.done(function (response) {
						if (response && response.success) {
							showNotification(response.data.message, 'success');
							setTimeout(function () {
								location.reload();
							}, 900);
						} else {
							showNotification(extractErrorMessage(response, 'Bulk restore failed.'), 'error');
						}
					})
					.fail(function () {
						showNotification('Bulk restore failed.', 'error');
					});
			} else if (action === 'delete') {
				confirmTrashAction(
					'Delete Permanently',
					'Permanently delete ' + selected.length + ' selected item(s)? This cannot be undone.',
					function () {
						$.post(aiinlito_ajax.ajax_url, {
							action: 'aiinlito_bulk_delete_permanent',
							nonce: aiinlito_ajax.nonce,
							trash_ids: selected
						})
							.done(function (response) {
								if (response && response.success) {
									showNotification(response.data.message, 'success');
									setTimeout(function () {
										location.reload();
									}, 900);
								} else {
									showNotification(extractErrorMessage(response, 'Bulk delete failed.'), 'error');
								}
							})
							.fail(function () {
								showNotification('Bulk delete failed.', 'error');
							});
					}
				);
			}
		});

		$('#aiinlito-empty-trash').on('click', function () {
			confirmTrashAction(
				'Empty Trash',
				'Permanently delete ALL items currently in trash? This cannot be undone.',
				function () {
					$.post(aiinlito_ajax.ajax_url, {
						action: 'aiinlito_empty_trash',
						nonce: aiinlito_ajax.nonce
					})
						.done(function (response) {
							if (response && response.success) {
								showNotification(response.data.message || 'Trash emptied.', 'success');
								setTimeout(function () {
									location.reload();
								}, 800);
							} else {
								showNotification(extractErrorMessage(response, 'Failed to empty trash.'), 'error');
							}
						})
						.fail(function () {
							showNotification('Failed to empty trash.', 'error');
						});
				}
			);
		});

		$('#aiinlito-cleanup-expired').on('click', function () {
			$.post(aiinlito_ajax.ajax_url, {
				action: 'aiinlito_cleanup_expired',
				nonce: aiinlito_ajax.nonce
			})
				.done(function (response) {
					if (response && response.success) {
						showNotification(response.data.message, 'success');
						if (response.data.cleaned > 0) {
							setTimeout(function () {
								location.reload();
							}, 800);
						}
					} else {
						showNotification(extractErrorMessage(response, 'Cleanup failed.'), 'error');
					}
				})
				.fail(function () {
					showNotification('Cleanup request failed.', 'error');
				});
		});
	}
});