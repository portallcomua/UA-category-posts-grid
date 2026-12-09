(function () {
	'use strict';

	function initGrid(wrapper) {
		var loadBtn = wrapper.querySelector('.uacpg-ajax-load-btn');
		if (!loadBtn) {
			return;
		}

		var gridEl = wrapper.querySelector('.uacpg-grid');
		var wrapEl = wrapper.querySelector('.uacpg-view-all-wrap');
		if (!gridEl || !wrapEl) {
			return;
		}

		loadBtn.addEventListener('click', function (event) {
			event.preventDefault();
			event.stopPropagation();
			if (loadBtn.disabled) {
				return;
			}

			var gridId = parseInt(wrapper.getAttribute('data-grid-id') || '0', 10);
			var offset = parseInt(wrapper.getAttribute('data-offset') || '0', 10);
			var rawIds = wrapper.getAttribute('data-loaded-ids') || '';
			var loadedIds = rawIds ? rawIds.split(',').map(function (id) { return parseInt(id, 10); }).filter(Boolean) : [];

			if (!gridId) {
				return;
			}

			var labelEl = loadBtn.querySelector('.uacpg-btn-label');
			var defaultText = loadBtn.getAttribute('data-default-text') || (labelEl ? labelEl.textContent : loadBtn.textContent);
			var loadingText = loadBtn.getAttribute('data-loading-text') || 'Завантаження...';

			loadBtn.disabled = true;
			loadBtn.setAttribute('aria-busy', 'true');
			loadBtn.classList.add('uacpg-is-loading');
			if (labelEl) {
				labelEl.textContent = loadingText;
			}

			requestMorePosts(gridId, offset, loadedIds)
				.then(function (data) {
					if (data && data.html) {
						var temp = document.createElement('div');
						temp.innerHTML = data.html;
						var newCards = Array.prototype.slice.call(temp.children);
						newCards.forEach(function (card) {
							card.classList.add('uacpg-card-entering', 'uacpg-card-appended');
							gridEl.appendChild(card);
						});
					}

					if (data && typeof data.next_offset === 'number') {
						wrapper.setAttribute('data-offset', String(data.next_offset));
					}

					if (data && Array.isArray(data.new_ids) && data.new_ids.length) {
						var mergedIds = loadedIds.concat(data.new_ids);
						wrapper.setAttribute('data-loaded-ids', mergedIds.join(','));
					}

					ensureCollapseButton(wrapper, wrapEl, loadBtn);

					if (!data || !data.has_more) {
						handleEndReached(wrapper, wrapEl, loadBtn);
					} else {
						loadBtn.disabled = false;
						loadBtn.removeAttribute('aria-busy');
						loadBtn.classList.remove('uacpg-is-loading');
						if (labelEl) {
							labelEl.textContent = defaultText;
						}
					}
				})
				.catch(function () {
					loadBtn.disabled = false;
					loadBtn.removeAttribute('aria-busy');
					loadBtn.classList.remove('uacpg-is-loading');
					if (labelEl) {
						labelEl.textContent = defaultText;
					}
				});
		});
	}

	function requestMorePosts(gridId, offset, loadedIds) {
		var cfg = window.uacpgAjaxConfig || {};

		if (cfg.restUrl) {
			return fetch(cfg.restUrl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify({
					grid_id: gridId,
					offset: offset,
					loaded_ids: loadedIds,
					nonce: cfg.nonce || ''
				})
			}).then(function (res) {
				if (!res.ok) {
					throw new Error('REST failed');
				}
				return res.json();
			}).catch(function () {
				return fallbackAdminAjax(cfg, gridId, offset, loadedIds);
			});
		}

		return fallbackAdminAjax(cfg, gridId, offset, loadedIds);
	}

	function fallbackAdminAjax(cfg, gridId, offset, loadedIds) {
		var formData = new FormData();
		formData.append('action', 'uacpg_load_more');
		formData.append('grid_id', String(gridId));
		formData.append('offset', String(offset));
		formData.append('loaded_ids', loadedIds.join(','));
		formData.append('nonce', cfg.nonce || '');

		return fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
			method: 'POST',
			body: formData
		})
			.then(function (res) { return res.json(); })
			.then(function (json) {
				if (!json || !json.success) {
					throw new Error('AJAX failed');
				}
				return json.data;
			});
	}

	function handleEndReached(wrapper, wrapEl, loadBtn) {
		var endBehavior = wrapper.getAttribute('data-end-behavior') || 'hide';
		var endText = wrapper.getAttribute('data-end-text') || '';

		loadBtn.style.display = 'none';
		loadBtn.disabled = false;
		loadBtn.classList.remove('uacpg-is-loading');

		if (endBehavior === 'message' && endText && !wrapEl.querySelector('.uacpg-end-message')) {
			var msg = document.createElement('p');
			msg.className = 'uacpg-end-message';
			msg.textContent = endText;
			wrapEl.insertBefore(msg, wrapEl.firstChild);
		}
	}

	function ensureCollapseButton(wrapper, wrapEl, loadBtn) {
		if (wrapper.getAttribute('data-allow-collapse') !== '1') {
			return;
		}
		if (wrapEl.querySelector('.uacpg-collapse-btn')) {
			return;
		}

		var collapseBtn = document.createElement('button');
		collapseBtn.type = 'button';
		collapseBtn.className = 'uacpg-collapse-btn';
		collapseBtn.textContent = wrapper.getAttribute('data-collapse-text') || 'Згорнути';

		collapseBtn.addEventListener('click', function () {
			var appended = wrapper.querySelectorAll('.uacpg-card-appended');
			Array.prototype.forEach.call(appended, function (el) {
				el.remove();
			});

			var initialCount = parseInt(wrapper.getAttribute('data-initial-count') || '0', 10);
			wrapper.setAttribute('data-offset', String(initialCount));

			var currentCards = wrapper.querySelectorAll('.uacpg-card');
			var initialIds = Array.prototype.map.call(currentCards, function (el) {
				return el.getAttribute('data-post-id');
			}).filter(Boolean);
			wrapper.setAttribute('data-loaded-ids', initialIds.join(','));

			var endMsg = wrapEl.querySelector('.uacpg-end-message');
			if (endMsg) {
				endMsg.remove();
			}

			var labelEl = loadBtn.querySelector('.uacpg-btn-label');
			if (labelEl) {
				labelEl.textContent = loadBtn.getAttribute('data-default-text') || 'Дивитись всі';
			}
			loadBtn.style.display = '';
			loadBtn.disabled = false;
			loadBtn.removeAttribute('aria-busy');
			collapseBtn.remove();

			wrapper.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		});

		wrapEl.appendChild(collapseBtn);
	}

	document.addEventListener('DOMContentLoaded', function () {
		var wrappers = document.querySelectorAll('.uacpg-wrapper');
		Array.prototype.forEach.call(wrappers, initGrid);
	});
})();
