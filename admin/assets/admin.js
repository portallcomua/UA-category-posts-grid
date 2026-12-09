(function ($) {
	'use strict';

	$(document).ready(function () {
		// Tabs
		$('.uacpg-tab-btn').on('click', function () {
			var tab = $(this).data('tab');
			$('.uacpg-tab-btn').removeClass('is-active');
			$(this).addClass('is-active');
			$('.uacpg-tab-panel').removeClass('is-active');
			$('.uacpg-tab-panel[data-panel="' + tab + '"]').addClass('is-active');
		});

		// Copy shortcode button
		$(document).on('click', '.uacpg-copy-btn', function () {
			var btn = $(this);
			var text = btn.data('copy');
			if (!text) {
				return;
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(function () {
					showCopied(btn);
				});
			} else {
				var temp = $('<input>').val(text).appendTo('body').select();
				document.execCommand('copy');
				temp.remove();
				showCopied(btn);
			}
		});

		function showCopied(btn) {
			var orig = btn.text();
			btn.text((window.uacpgAdmin && window.uacpgAdmin.copiedText) || 'Скопійовано!');
			setTimeout(function () {
				btn.text(orig);
			}, 1500);
		}

		// Category search filter
		$('.uacpg-cat-search').on('input', function () {
			var q = $(this).val().toLowerCase().trim();
			$('.uacpg-cat-item').each(function () {
				var name = String($(this).data('name') || '');
				$(this).toggle(!q || name.indexOf(q) !== -1);
			});
		});

		// Toggle count mode fields
		function syncCountMode() {
			var mode = $('input[name="uacpg[count_mode]"]:checked').val() || 'grid';
			$('.uacpg-only-grid').toggle(mode === 'grid');
			$('.uacpg-only-exact').toggle(mode === 'exact');
		}
		$('input[name="uacpg[count_mode]"]').on('change', syncCountMode);
		syncCountMode();

		// Toggle View All action fields
		function syncViewAllAction() {
			var action = $('#uacpg_view_all_action').val() || 'self';
			$('.uacpg-viewall-link-row').toggle(action !== 'ajax' && action !== 'pagination');
			$('.uacpg-viewall-ajax-row').toggle(action === 'ajax');
		}
		$('#uacpg_view_all_action').on('change', syncViewAllAction);
		syncViewAllAction();

		// Media uploader for placeholder
		$(document).on('click', '.uacpg-media-btn', function (e) {
			e.preventDefault();
			var targetSelector = $(this).data('target');
			var frame = wp.media({
				title: 'Оберіть зображення-заглушку',
				button: { text: 'Використати' },
				multiple: false
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				if (attachment && attachment.url) {
					$(targetSelector).val(attachment.url);
				}
			});
			frame.open();
		});

		// Admin Live Preview
		$('#uacpg-refresh-preview').on('click', function () {
			var btn = $(this);
			var area = $('#uacpg-live-preview-area');
			var formData = $('#post').serialize();

			btn.prop('disabled', true);
			$.post(uacpgAdmin.ajaxUrl, {
				action: 'uacpg_admin_preview',
				nonce: uacpgAdmin.previewNonce,
				form: formData
			})
				.done(function (res) {
					if (res && res.success && res.data && res.data.html) {
						area.html(res.data.html);
					}
				})
				.always(function () {
					btn.prop('disabled', false);
				});
		});
	});
})(jQuery);
