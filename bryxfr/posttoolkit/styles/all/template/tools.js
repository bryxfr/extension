/**
 * Post Toolkit: what the tools of the editor (templates, images) share. Their buttons are in the toolbar of phpBB,
 * or in the one of the visual editor, which takes its place. A tool acts at once or opens a panel under its button.
 */
(function () {
	'use strict';

	/** Space between a button and its panel, in pixels */
	var GAP = 4;

	/** Width of the editor under which a panel takes it all, in pixels */
	var NARROW = 500;

	/** Height a panel always has room for, in pixels */
	var MIN_HEIGHT = 260;

	/** Time a message that is not an error stays, in milliseconds */
	var NOTICE_TIME = 5000;

	/** Icons of the messages, by type */
	var ICONS = { busy: 'fa-refresh fa-spin', done: 'fa-check', error: 'fa-exclamation-circle' };

	/** What each tool does, by name: called with its button */
	var actions = {};

	/** Places where the message is written, and the functions told about each of them */
	var surfaces = [];
	var watchers = [];

	/** Panel open now, with its button */
	var opened = null;

	var status = null;
	var timer = null;

	/**
	 * Text area of phpBB, which holds the message sent with the form.
	 *
	 * @return {HTMLTextAreaElement}
	 */
	function message() {
		return status.closest('form').querySelector('textarea[name="message"]');
	}

	/**
	 * Shows a message under the toolbar. Errors stay until the next message or until they are closed.
	 *
	 * @param {string} text		Empty to remove the message
	 * @param {string} [type]	busy, done or error
	 */
	function say(text, type) {
		clearTimeout(timer);
		status.querySelector('.ptk-status-text').textContent = text;
		status.querySelector('.icon').className = 'icon fa fa-fw ' + (ICONS[type] || '');
		status.classList.toggle('ptk-status-on', text !== '');
		status.classList.toggle('ptk-status-error', type === 'error');

		if (type === 'done') {
			timer = setTimeout(say, NOTICE_TIME, '');
		}
	}

	/**
	 * Inserts text at the caret of the message: through the function of phpBB, which the visual editor replaces,
	 * or straight in the text area where phpBB has no toolbar, such as in the quick reply.
	 *
	 * @param {string} text
	 */
	function insert(text) {
		var textarea = message();

		if (typeof window.insert_text === 'function' && textarea.form.id === 'postform') {
			window.insert_text(text);
		} else {
			var start = textarea.selectionStart;

			textarea.value = textarea.value.slice(0, start) + text + textarea.value.slice(textarea.selectionEnd);
			textarea.selectionStart = textarea.selectionEnd = start + text.length;
			textarea.focus();
		}

		// The live preview follows this event
		textarea.dispatchEvent(new Event('input'));
	}

	/**
	 * Asks the board for a JSON answer. A failure is an error holding the message of the board, or nothing when
	 * there is none to show: no connection, or an answer that is not JSON.
	 *
	 * @param {string} url
	 * @param {Object} [options]	Options of fetch()
	 * @return {Promise}
	 */
	function request(url, options) {
		return fetch(url, Object.assign({
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}, options)).then(function (response) {
			return response.json().then(function (answer) {
				return { ok: response.ok, answer: answer };
			});
		}).catch(function () {
			return { ok: false, answer: {} };
		}).then(function (result) {
			if (!result.ok) {
				throw new Error(result.answer.MESSAGE_TEXT || '');
			}

			return result.answer;
		});
	}

	/**
	 * Closes the open panel.
	 *
	 * @param {boolean} [focus]	Whether its button takes the focus back
	 */
	function close(focus) {
		if (!opened) {
			return;
		}

		var button = opened.button;

		opened.panel.hidden = true;
		opened = null;
		button.classList.remove('active');
		button.setAttribute('aria-expanded', 'false');

		if (focus === true) {
			button.focus();
		}
	}

	/** Closes the open panel when something else on the page is pressed or takes the focus */
	function leave(event) {
		if (opened && !opened.panel.contains(event.target) && !opened.button.contains(event.target)) {
			close();
		}
	}

	/** Puts the open panel under its button, within the width of the editor */
	function place() {
		var panel = opened.panel;
		var button = opened.button.getBoundingClientRect();
		var frame = (opened.button.closest('.sceditor-container') || opened.button.parentNode).getBoundingClientRect();
		var narrow = frame.width < NARROW;

		panel.style.width = narrow ? frame.width + 'px' : '';
		panel.style.maxHeight = Math.max(MIN_HEIGHT, window.innerHeight - button.bottom - 2 * GAP) + 'px';
		panel.style.top = window.pageYOffset + button.bottom + GAP + 'px';
		panel.style.left = window.pageXOffset + Math.max(frame.left, Math.min(narrow ? frame.left : button.left, frame.right - panel.offsetWidth)) + 'px';
	}

	/**
	 * Opens a panel under a button, in the colours of the text area, or closes it when it is already open.
	 *
	 * @param {HTMLElement}	panel
	 * @param {HTMLElement}	button
	 * @return {boolean} Whether the panel is now open
	 */
	function toggle(panel, button) {
		var again = opened && opened.panel === panel;
		var page = window.getComputedStyle(message());

		close(again);

		if (again) {
			return false;
		}

		panel.style.borderColor = page.borderTopColor;
		panel.style.backgroundColor = page.backgroundColor;
		panel.style.color = page.color;
		tell(panel, '');
		document.body.appendChild(panel);
		panel.hidden = false;
		button.classList.add('active');
		button.setAttribute('aria-expanded', 'true');
		opened = { panel: panel, button: button };
		place();
		panel.scrollIntoView({ block: 'nearest' });
		panel.focus({ preventScroll: true });

		return true;
	}

	/**
	 * Shows a message in a panel.
	 *
	 * @param {HTMLElement}	panel
	 * @param {string}		text
	 */
	function tell(panel, text) {
		panel.querySelector('.ptk-panel-message').textContent = text;
	}

	/** Escape closes a panel, the arrows go from one of its buttons to the next */
	function keys(event) {
		var step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[event.key];

		if (event.key === 'Escape') {
			event.preventDefault();
			close(true);
		} else if (step && event.target.tagName !== 'INPUT') {
			var items = Array.prototype.filter.call(this.querySelectorAll('button, a, input'), function (item) {
				return item.offsetParent !== null && !item.disabled;
			});
			var position = items.indexOf(event.target);

			if (items.length) {
				event.preventDefault();
				items[position === -1 && step < 0 ? items.length - 1 : (position + step + items.length) % items.length].focus();
			}
		}
	}

	/**
	 * Adds a place where the message is written: a text area, or the document of the visual editor.
	 *
	 * @param {EventTarget} surface
	 */
	function addSurface(surface) {
		surfaces.push(surface);
		watchers.forEach(function (watcher) {
			watcher(surface);
		});
	}

	window.bryxfrPosttoolkit = {
		say: say,
		tell: tell,
		insert: insert,
		request: request,
		close: close,

		/**
		 * Uses a tool, from its button in the toolbar of phpBB or of the visual editor.
		 *
		 * @param {string}		name
		 * @param {HTMLElement}	button
		 */
		run: function (name, button) {
			if (actions[name]) {
				actions[name](button);
			}
		},

		/**
		 * Gives a tool what it does.
		 *
		 * @param {string}		name
		 * @param {Function}	action	Called with the button
		 */
		action: function (name, action) {
			actions[name] = action;
		},

		/**
		 * Gives a tool the panel it opens.
		 *
		 * @param {string}		name
		 * @param {HTMLElement}	panel
		 * @param {Function}	show	Called each time the panel opens
		 */
		panel: function (name, panel, show) {
			panel.addEventListener('keydown', keys);
			actions[name] = function (button) {
				if (toggle(panel, button)) {
					show();
				}
			};
		},

		/**
		 * Calls a function with each place where the message is written, those added later included.
		 *
		 * @param {Function} watcher
		 */
		watch: function (watcher) {
			watchers.push(watcher);
			surfaces.forEach(watcher);
		},

		/**
		 * Follows the visual editor: messages go under its toolbar, and the message is written in it.
		 *
		 * @param {HTMLElement}	container
		 * @param {Document}	content
		 */
		adopt: function (container, content) {
			if (status) {
				container.querySelector('.sceditor-toolbar').insertAdjacentElement('afterend', status);
				content.addEventListener('pointerdown', close);
				addSurface(container.querySelector('textarea'));
				addSurface(content);
			}
		}
	};

	function start() {
		status = document.querySelector('.ptk-status');

		if (!status) {
			return;
		}

		Array.prototype.forEach.call(document.querySelectorAll('.ptk-tool'), function (button) {
			button.addEventListener('click', function () {
				window.bryxfrPosttoolkit.run(button.getAttribute('data-ptk-tool'), button);
			});
		});

		status.querySelector('.ptk-status-close').addEventListener('click', function () {
			say('');
		});

		document.addEventListener('pointerdown', leave);
		document.addEventListener('focusin', leave);
		window.addEventListener('resize', function () {
			if (opened) {
				place();
			}
		});

		addSurface(message());
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
