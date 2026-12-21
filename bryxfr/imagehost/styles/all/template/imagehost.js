/**
 * Image Hosting: sends images chosen, pasted or dropped in the editor, then inserts their BBCode.
 */
(function () {
	'use strict';

	var TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

	/**
	 * Inserts text at the caret of the message, with the editor of phpBB when it is there.
	 *
	 * @param {HTMLTextAreaElement} textarea
	 * @param {string} text
	 */
	function insert(textarea, text) {
		if (typeof window.insert_text === 'function') {
			window.insert_text(text);
			return;
		}

		textarea.value += text;
	}

	/**
	 * Wires one sending panel.
	 *
	 * @param {HTMLElement} panel
	 */
	function setup(panel) {
		var textarea = document.getElementById('message');
		var input = panel.querySelector('.bryxfr-imagehost-file');
		var status = panel.querySelector('.bryxfr-imagehost-status');
		var url = panel.getAttribute('data-url');
		var max = parseInt(panel.getAttribute('data-max'), 10) || 0;
		var queue = Promise.resolve();

		function say(text) {
			status.textContent = text;
		}

		/** Sends one image and inserts its BBCode */
		function send(file) {
			if (TYPES.indexOf(file.type) === -1) {
				return Promise.resolve();
			}

			if (max && file.size > max) {
				say(panel.getAttribute('data-too-big'));
				return Promise.resolve();
			}

			var data = new FormData();
			data.append('image', file, file.name || 'image');
			say(panel.getAttribute('data-sending'));

			return fetch(url, {
				method: 'POST',
				body: data,
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function (response) {
				return response.json().then(function (answer) {
					if (!response.ok || !answer.bbcode) {
						throw new Error(answer.MESSAGE_TEXT || '');
					}
					return answer;
				});
			}).then(function (answer) {
				insert(textarea, answer.bbcode + '\n');
				say(panel.getAttribute('data-sent'));
			}).catch(function (error) {
				say(error.message || panel.getAttribute('data-failed'));
			});
		}

		/** Sends images one after the other, in their order */
		function sendAll(files) {
			Array.prototype.forEach.call(files, function (file) {
				queue = queue.then(function () {
					return send(file);
				});
			});
		}

		function images(list) {
			return Array.prototype.filter.call(list || [], function (file) {
				return TYPES.indexOf(file.type) !== -1;
			});
		}

		panel.querySelector('.bryxfr-imagehost-choose').addEventListener('click', function () {
			input.click();
		});

		input.addEventListener('change', function () {
			sendAll(input.files);
			input.value = '';
		});

		if (!textarea) {
			return;
		}

		textarea.addEventListener('paste', function (event) {
			var files = images(event.clipboardData && event.clipboardData.files);
			if (files.length) {
				event.preventDefault();
				sendAll(files);
			}
		});

		textarea.addEventListener('dragover', function (event) {
			if (event.dataTransfer && Array.prototype.indexOf.call(event.dataTransfer.types, 'Files') !== -1) {
				event.preventDefault();
			}
		});

		textarea.addEventListener('drop', function (event) {
			var files = images(event.dataTransfer && event.dataTransfer.files);
			if (files.length) {
				event.preventDefault();
				sendAll(files);
			}
		});
	}

	function start() {
		if (!window.fetch || !window.FormData) {
			return;
		}

		Array.prototype.forEach.call(document.querySelectorAll('.bryxfr-imagehost'), setup);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
