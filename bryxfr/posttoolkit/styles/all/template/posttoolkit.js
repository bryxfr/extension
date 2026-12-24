/**
 * Post Toolkit: inserts the BBCodes chosen in the toolbar and shows a live preview of the message.
 */
(function () {
	'use strict';

	/** Wait after the last key before refreshing the preview, in milliseconds */
	var DELAY = 800;

	/** Boxes of the form that change how the message shows */
	var OPTIONS = ['disable_bbcode', 'disable_smilies', 'disable_magic_url'];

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
		Array.prototype.forEach.call(document.querySelectorAll('.ptk-select'), function (select) {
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
		var panel = document.querySelector('.ptk-preview');
		var textarea = document.getElementById('message');
		if (!panel || !textarea || !window.fetch) {
			return;
		}

		var toggle = panel.querySelector('.ptk-preview-toggle');
		var box = panel.querySelector('.ptk-preview-box');
		var timer = null;
		var request = 0;

		function refresh() {
			var number = ++request;
			var data = new FormData();
			panel.classList.add('ptk-loading');
			data.append('message', textarea.value);

			// Options of the message, turned off for it by its author
			OPTIONS.forEach(function (name) {
				var option = textarea.form && textarea.form.elements[name];

				if (option && option.checked) {
					data.append(name, '1');
				}
			});

			fetch(panel.getAttribute('data-url'), {
				method: 'POST',
				body: data,
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function (response) {
				return response.json();
			}).catch(function () {
				// No connection, or an answer that is not JSON: the message of the browser is technical and in its own language
				return {};
			}).then(function (answer) {
				// Only the answer to the last request counts
				if (number !== request) {
					return;
				}

				if (typeof answer.html === 'string') {
					// This HTML comes from the renderer of phpBB
					box.innerHTML = answer.html;
				} else {
					box.textContent = answer.MESSAGE_TEXT || panel.getAttribute('data-failed');
				}
				panel.classList.remove('ptk-loading');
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
		textarea.form.addEventListener('change', function (event) {
			if (OPTIONS.indexOf(event.target.name) !== -1) {
				schedule();
			}
		});
		// Buttons of the editor change the text without an input event
		textarea.addEventListener('focus', schedule);
		document.addEventListener('click', function (event) {
			if (event.target.closest && event.target.closest('#format-buttons, .ptk-toolbar, #smiley-box')) {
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
