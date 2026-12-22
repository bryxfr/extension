/**
 * Post Toolkit: sends images chosen, pasted or dropped in the editor, then inserts their BBCode.
 *
 * Replaced by tools_images.js. Only used by the pages the board compiled before version 1.1.14, until its cache is purged:
 * to remove in a next version.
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
	 * Reads a JSON answer, and rejects it with its message when it is an error.
	 *
	 * @param {Response} response
	 * @return {Promise}
	 */
	function json(response) {
		return response.json().then(function (answer) {
			if (!response.ok) {
				throw new Error(answer.MESSAGE_TEXT || '');
			}
			return answer;
		});
	}

	/**
	 * Wires the "My images" panel: the images of the member, to insert or delete.
	 *
	 * @param {HTMLElement} panel
	 * @param {HTMLTextAreaElement} textarea
	 * @param {function} say
	 */
	function mine(panel, textarea, say) {
		var toggle = panel.querySelector('.bryxfr-posttoolkit-images-toggle');
		var box = panel.querySelector('.bryxfr-posttoolkit-images-panel');
		var list = panel.querySelector('.bryxfr-posttoolkit-images-thumbs');
		var usage = panel.querySelector('.bryxfr-posttoolkit-images-usage');
		var more = panel.querySelector('.bryxfr-posttoolkit-images-more');
		var model = panel.querySelector('.bryxfr-posttoolkit-images-item');
		var next = 0;
		var loaded = false;

		if (!toggle || !box || !model || !model.content) {
			return;
		}

		/** Adds one image to the list */
		function add(image) {
			var item = model.content.firstElementChild.cloneNode(true);
			var img = item.querySelector('img');
			var remove = item.querySelector('.bryxfr-posttoolkit-images-remove');

			img.src = image.url;
			img.alt = image.label;
			img.title = image.label;

			item.querySelector('.bryxfr-posttoolkit-images-insert').addEventListener('click', function () {
				insert(textarea, image.bbcode + '\n');
				say(panel.getAttribute('data-inserted'));
			});

			// Two clicks delete the image, without a dialog box that would stop the page
			remove.addEventListener('click', function () {
				if (!remove.classList.contains('bryxfr-posttoolkit-images-sure')) {
					remove.classList.add('bryxfr-posttoolkit-images-sure');
					remove.setAttribute('data-label', remove.textContent);
					remove.textContent = panel.getAttribute('data-confirm');
					return;
				}

				remove.disabled = true;
				fetch(panel.getAttribute('data-delete').replace('/delete/0', '/delete/' + image.id), {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				}).then(json).then(function (answer) {
					item.parentNode.removeChild(item);
					say(answer.message);
					load(true);
				}).catch(function (error) {
					remove.disabled = false;
					say(error.message || panel.getAttribute('data-failed'));
				});
			});

			remove.addEventListener('blur', function () {
				if (remove.classList.contains('bryxfr-posttoolkit-images-sure')) {
					remove.classList.remove('bryxfr-posttoolkit-images-sure');
					remove.textContent = remove.getAttribute('data-label');
				}
			});

			list.appendChild(item);
		}

		/**
		 * Loads the images, from the first one when the list starts again.
		 *
		 * @param {boolean} again
		 */
		function load(again) {
			var url = panel.getAttribute('data-panel');
			var start = again ? 0 : next;

			return fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'start=' + start, {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(json).then(function (answer) {
				if (again) {
					list.textContent = '';
				}
				answer.images.forEach(add);
				usage.textContent = answer.usage;
				next = answer.next;
				more.hidden = !answer.more;
				loaded = true;
			}).catch(function (error) {
				say(error.message || panel.getAttribute('data-failed'));
			});
		}

		toggle.addEventListener('click', function () {
			var open = box.hidden;

			box.hidden = !open;
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');

			if (open && !loaded) {
				load(true);
			}
		});

		more.addEventListener('click', function () {
			load(false);
		});

		panel.addEventListener('bryxfr-posttoolkit-images-sent', function () {
			if (loaded) {
				load(true);
			}
		});
	}

	/**
	 * Wires one sending panel.
	 *
	 * @param {HTMLElement} panel
	 */
	function setup(panel) {
		var textarea = document.getElementById('message');
		var input = panel.querySelector('.bryxfr-posttoolkit-images-file');
		var status = panel.querySelector('.bryxfr-posttoolkit-images-status');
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
				panel.dispatchEvent(new CustomEvent('bryxfr-posttoolkit-images-sent'));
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

		mine(panel, textarea, say);

		panel.querySelector('.bryxfr-posttoolkit-images-choose').addEventListener('click', function () {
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

		Array.prototype.forEach.call(document.querySelectorAll('.bryxfr-posttoolkit-images'), setup);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
