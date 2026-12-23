/**
 * Post Toolkit: images of the member in the editor. Sends those chosen, pasted or dropped and inserts their BBCode,
 * and lists those already sent, to insert or delete.
 */
(function () {
	'use strict';

	var TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

	var tools = window.bryxfrPosttoolkit;

	/**
	 * Whether a file is an image the board accepts.
	 *
	 * @param {File} file
	 * @return {boolean}
	 */
	function accepted(file) {
		return TYPES.indexOf(file.type) !== -1;
	}

	/**
	 * Wires the sending of images: file chooser, paste and drop.
	 *
	 * @param {HTMLElement}	panel
	 * @param {Function}	sent	Called after each group of images
	 */
	function setupSending(panel, sent) {
		var input = panel.querySelector('.ptk-images-file');
		var max = parseInt(panel.getAttribute('data-max'), 10) || 0;
		var queue = Promise.resolve();
		var inside = false;

		/** Sends one image and inserts its BBCode */
		function send(file) {
			if (!accepted(file)) {
				return Promise.reject(new Error(panel.getAttribute('data-invalid')));
			}
			if (max && file.size > max) {
				return Promise.reject(new Error(panel.getAttribute('data-too-big')));
			}

			var data = new FormData();

			data.append('image', file, file.name || 'image');

			return tools.request(panel.getAttribute('data-upload'), { method: 'POST', body: data }).then(function (answer) {
				tools.insert(answer.bbcode + '\n');
			});
		}

		/** Sends images one after the other, in their order, then says how it went */
		function sendAll(files) {
			var errors = [];

			Array.prototype.forEach.call(files, function (file) {
				queue = queue.then(function () {
					tools.say(panel.getAttribute('data-sending'), 'busy');

					return send(file);
				}).catch(function (error) {
					errors.push(file.name + panel.getAttribute('data-colon') + ' ' + (error.message || panel.getAttribute('data-failed')));
				});
			});

			queue = queue.then(function () {
				if (errors.length) {
					tools.say(errors.join('\n'), 'error');
				} else {
					tools.say(panel.getAttribute('data-sent'), 'done');
				}
				if (errors.length < files.length) {
					sent();
				}
			});
		}

		tools.action('upload', function () {
			tools.close();
			input.click();
		});

		input.addEventListener('change', function () {
			// The list of the field empties with it
			var files = Array.prototype.slice.call(input.files);

			input.value = '';
			if (files.length) {
				sendAll(files);
			}
		});

		/** Remembers whether what is dragged comes from this page, such as an image moved in the message */
		function follow(event) {
			inside = event.type === 'dragstart';
		}

		// Before the visual editor and the attachments of phpBB, which would take the images too
		tools.watch(function (surface) {
			var page = surface.ownerDocument || surface;

			page.addEventListener('dragstart', follow, true);
			page.addEventListener('dragend', follow, true);

			surface.addEventListener('paste', function (event) {
				var types = Array.prototype.slice.call(event.clipboardData.types);
				var files = Array.prototype.filter.call(event.clipboardData.files, accepted);

				// Word processors add a picture of the text they copy
				if (files.length && (types.indexOf('text/html') === -1 || types.indexOf('text/plain') === -1)) {
					event.preventDefault();
					event.stopImmediatePropagation();
					sendAll(files);
				}
			}, true);

			surface.addEventListener('dragover', function (event) {
				if (!inside && Array.prototype.indexOf.call(event.dataTransfer.types, 'Files') !== -1) {
					event.preventDefault();
				}
			});

			surface.addEventListener('drop', function (event) {
				var files = inside ? [] : Array.prototype.slice.call(event.dataTransfer.files);
				var attachments = window.phpbb.plupload && window.phpbb.plupload.uploader;

				inside = false;

				// phpBB attaches the other files dropped on the message; without it, the browser would open them
				if (!files.length || (attachments && !files.every(accepted))) {
					return;
				}

				event.preventDefault();
				event.stopImmediatePropagation();
				// phpBB marks its text area while files are dragged over it
				if (surface.classList) {
					surface.classList.remove('drag-n-drop', 'drag-n-drop-highlight');
				}
				sendAll(files);
			}, true);
		});
	}

	/**
	 * Wires the list of the images of the member.
	 *
	 * @param {HTMLElement} panel
	 * @return {Function} Loads the list again when it is on the page
	 */
	function setupList(panel) {
		var list = panel.querySelector('.ptk-images-list');
		var model = panel.querySelector('.ptk-images-item');
		var usage = panel.querySelector('.ptk-images-usage');
		var none = panel.querySelector('.ptk-images-none');
		var more = panel.querySelector('.ptk-images-more');
		var next = 0;
		var loaded = false;

		function fail(error) {
			tools.tell(panel, error.message || panel.getAttribute('data-error'));
		}

		/** Deletes an image at the second press, without a dialog box that would stop the page */
		function remove(button, image) {
			if (!button.classList.contains('ptk-images-sure')) {
				button.classList.add('ptk-images-sure');
				button.title = panel.getAttribute('data-confirm');
				button.querySelector('span').textContent = button.title;
				return;
			}

			button.disabled = true;
			tools.request(panel.getAttribute('data-delete').replace('/delete/0', '/delete/' + image.id), { method: 'POST' }).then(function (answer) {
				tools.tell(panel, answer.message);
				panel.focus();

				return load(true);
			}).catch(function (error) {
				button.disabled = false;
				fail(error);
			});
		}

		/** Adds one image to the list */
		function add(image) {
			var item = model.content.firstElementChild.cloneNode(true);
			var picture = item.querySelector('img');
			var button = item.querySelector('.ptk-images-remove');
			var label = button.title;

			picture.src = image.url;
			picture.alt = image.label;
			picture.title = image.label;

			item.querySelector('.ptk-images-insert').addEventListener('click', function () {
				tools.close();
				tools.insert(image.bbcode + '\n');
			});

			button.addEventListener('click', function () {
				remove(button, image);
			});
			button.addEventListener('blur', function () {
				button.classList.remove('ptk-images-sure');
				button.title = label;
				button.querySelector('span').textContent = label;
			});

			list.appendChild(item);
		}

		/**
		 * Loads images, from the first one when the list starts again.
		 *
		 * @param {boolean} again
		 * @return {Promise}
		 */
		function load(again) {
			var url = panel.getAttribute('data-list');

			return tools.request(url + (url.indexOf('?') === -1 ? '?' : '&') + 'start=' + (again ? 0 : next)).then(function (answer) {
				if (again) {
					list.textContent = '';
				}
				answer.images.forEach(add);
				usage.textContent = answer.usage;
				next = answer.next;
				more.hidden = !answer.more;
				none.hidden = list.children.length > 0;
				loaded = true;
			}).catch(fail);
		}

		more.addEventListener('click', function () {
			load(false);
		});

		tools.panel('images', panel, function () {
			if (!loaded) {
				load(true);
			}
		});

		return function () {
			if (loaded) {
				load(true);
			}
		};
	}

	function start() {
		var panel = document.querySelector('.ptk-images');

		if (panel) {
			setupSending(panel, setupList(panel));
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
