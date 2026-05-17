(function () {
	'use strict';

	if (typeof uceData === 'undefined') {
		return;
	}

	function initContainer(container) {
		var count = container.getAttribute('data-count');
		var daysAhead = container.getAttribute('data-days-ahead');
		var showDescription = container.getAttribute('data-show-description');
		var calendarId = container.getAttribute('data-calendar-id');
		var statusEl = container.querySelector('.uce-events__status');
		var listEl = container.querySelector('.uce-events__list');

		if (!calendarId || !daysAhead) {
			showError(container, statusEl, listEl, uceData.i18n.error);
			return;
		}

		var body = new FormData();
		body.append('action', 'uce_get_events');
		body.append('nonce', uceData.nonce);
		body.append('calendar_id', calendarId);
		body.append('days_ahead', daysAhead);
		body.append('count', count || '5');
		body.append('show_description', showDescription === '1' ? '1' : '0');

		fetch(uceData.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body,
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				if (!data || !data.success) {
					var message =
						data && data.data && data.data.message
							? data.data.message
							: uceData.i18n.error;
					showError(container, statusEl, listEl, message);
					return;
				}

				container.classList.remove('uce-events--loading');
				container.classList.add('uce-events--loaded');

				if (statusEl) {
					statusEl.hidden = true;
				}

				if (listEl) {
					listEl.hidden = false;
					listEl.innerHTML = data.data.html || '';
				}
			})
			.catch(function () {
				showError(container, statusEl, listEl, uceData.i18n.error);
			});
	}

	function showError(container, statusEl, listEl, message) {
		container.classList.add('uce-events--error');

		if (statusEl) {
			statusEl.textContent = message;
			statusEl.setAttribute('role', 'alert');
		}

		if (listEl) {
			listEl.hidden = true;
			listEl.innerHTML = '';
		}
	}

	function boot() {
		var containers = document.querySelectorAll('.uce-events[data-calendar-id]');

		containers.forEach(function (container) {
			container.classList.add('uce-events--loading');
			initContainer(container);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
