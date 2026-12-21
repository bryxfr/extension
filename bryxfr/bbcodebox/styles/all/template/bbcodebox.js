/**
 * BBCode Box: inserts the BBCodes chosen in the toolbar and shows a live preview of the message.
 */
(function () {
	'use strict';

	/** Wait after the last key before refreshing the preview, in milliseconds */
	var DELAY = 800;

	/**
	 * Inserts a BBCode around the selection, or alone, with the editor of phpBB.
	 *
	 * @param {string} open
	 * @param {string} close
	 */
	function insert(open, close) {
		if (close !== '' && typeof window.bbfontstyle === 'function') {
			window.bbfontstyle(open, close);
		} else if (typeof window.insert_text === 'function') {
			window.insert_text(open);
		}
	}

	function setupToolbar() {
		Array.prototype.forEach.call(document.querySelectorAll('.bbcb-select'), function (select) {
			select.addEventListener('change', function () {
				var option = select.options[select.selectedIndex];
				if (option && option.value !== '') {
					insert(option.getAttribute('data-open'), option.getAttribute('data-close'));
				}
				select.selectedIndex = 0;
			});
		});
	}

	function setupPreview() {
		var panel = document.querySelector('.bbcb-preview');
		var textarea = document.getElementById('message');
		if (!panel || !textarea || !window.fetch) {
			return;
		}

		var toggle = panel.querySelector('.bbcb-preview-toggle');
		var box = panel.querySelector('.bbcb-preview-box');
		var timer = null;
		var request = 0;

		function refresh() {
			var number = ++request;
			var data = new FormData();
			panel.classList.add('bbcb-loading');
			data.append('message', textarea.value);

			fetch(panel.getAttribute('data-url'), {
				method: 'POST',
				body: data,
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function (response) {
				return response.json().then(function (answer) {
					if (!response.ok || typeof answer.html !== 'string') {
						throw new Error(answer.MESSAGE_TEXT || '');
					}
					return answer.html;
				});
			}).then(function (html) {
				// Only the answer to the last request counts; the HTML comes from the renderer of phpBB
				if (number === request) {
					box.innerHTML = html;
				}
			}).catch(function (error) {
				if (number === request) {
					box.textContent = error.message || panel.getAttribute('data-failed');
				}
			}).then(function () {
				if (number === request) {
					panel.classList.remove('bbcb-loading');
				}
			});
		}

		function schedule() {
			if (!box.hidden) {
				clearTimeout(timer);
				timer = setTimeout(refresh, DELAY);
			}
		}

		toggle.addEventListener('click', function () {
			box.hidden = !box.hidden;
			toggle.setAttribute('aria-expanded', box.hidden ? 'false' : 'true');
			if (!box.hidden) {
				refresh();
			}
		});

		textarea.addEventListener('input', schedule);
		// Buttons of the editor change the text without an input event
		textarea.addEventListener('focus', schedule);
		document.addEventListener('click', function (event) {
			if (event.target.closest && event.target.closest('#format-buttons, .bbcb-toolbar, #smiley-box')) {
				schedule();
			}
		});
	}

	function start() {
		setupToolbar();
		setupPreview();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
