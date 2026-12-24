/**
 * Mentions: suggests members while @name is typed in the message, and writes the chosen name.
 */
(function () {
	'use strict';

	/** Text before the caret ending with @name or @"name with spaces" */
	var QUOTED = /(^|[\s(>\]])@"([^"\r\n]*)$/;
	var PLAIN = /(^|[\s(>\]])@([^\s"@<>\[\]]*)$/;

	/** Names that must be written between quotes */
	var NEEDS_QUOTES = /[\s"@<>\[\]]|[.,;:!?)']$/;

	/** Wait after the last key before searching, in milliseconds */
	var DELAY = 200;

	/**
	 * Wires the suggestions of one message box.
	 *
	 * @param {HTMLTextAreaElement} textarea
	 * @param {HTMLElement} config
	 */
	function setup(textarea, config) {
		var url = config.getAttribute('data-url');
		var min = parseInt(config.getAttribute('data-min'), 10) || 1;
		var list = document.createElement('ul');
		var users = [];
		var active = -1;
		var token = null;
		var timer = null;
		var request = 0;

		list.className = 'bryxfr-posttoolkit-mentions-list';
		list.setAttribute('role', 'listbox');
		list.setAttribute('aria-label', config.getAttribute('data-label'));
		list.id = 'ptk-mentions-' + document.querySelectorAll('.bryxfr-posttoolkit-mentions-list').length;
		textarea.setAttribute('aria-autocomplete', 'list');
		textarea.setAttribute('aria-controls', list.id);
		list.hidden = true;
		document.body.appendChild(list);

		function close() {
			list.hidden = true;
			users = [];
			token = null;
			select(-1);
		}

		/** The @name being typed, with where it starts, or null */
		function current() {
			// A visual editor hides the text area and writes the message in it
			if (textarea.offsetParent === null || textarea.selectionStart !== textarea.selectionEnd) {
				return null;
			}

			var before = textarea.value.slice(0, textarea.selectionStart);
			var quoted = QUOTED.exec(before);
			var match = quoted || PLAIN.exec(before);
			if (!match) {
				return null;
			}

			var query = match[2];
			return { start: before.length - query.length - (quoted ? 2 : 1), query: query };
		}

		/** Whether the name searched for is still the one before the caret: the search only follows a pause */
		function isCurrent() {
			var now = current();

			return token !== null && now !== null && now.start === token.start && now.query === token.query;
		}

		function place() {
			var rect = textarea.getBoundingClientRect();
			var left = window.getComputedStyle(textarea).direction === 'rtl' ? rect.right - list.offsetWidth : rect.left;
			// Over the text area when the editor fills the screen: there is no room under it
			var over = textarea.closest('.sceditor-maximize') ? list.offsetHeight + 4 : 0;
			list.style.top = (window.pageYOffset + rect.bottom + 2 - over) + 'px';
			list.style.left = (window.pageXOffset + left) + 'px';
		}

		function select(index) {
			active = index;
			// Said by a screen reader, while the focus stays in the text
			if (index === -1) {
				textarea.removeAttribute('aria-activedescendant');
			} else {
				textarea.setAttribute('aria-activedescendant', list.id + '-' + index);
			}
			Array.prototype.forEach.call(list.children, function (item, i) {
				item.setAttribute('aria-selected', i === index ? 'true' : 'false');
			});
		}

		function show(found) {
			users = found;
			list.textContent = '';

			if (!users.length) {
				var empty = document.createElement('li');
				empty.className = 'bryxfr-posttoolkit-mentions-empty';
				empty.textContent = config.getAttribute('data-none');
				list.appendChild(empty);
			}

			users.forEach(function (user, index) {
				var item = document.createElement('li');
				item.setAttribute('role', 'option');
				item.id = list.id + '-' + index;
				if (user.avatar) {
					var avatar = document.createElement('img');
					avatar.className = 'bryxfr-posttoolkit-mentions-avatar';
					avatar.src = user.avatar;
					avatar.alt = '';
					item.appendChild(avatar);
				}
				var name = document.createElement('span');
				name.textContent = user.name;
				if (user.colour) {
					name.style.color = user.colour;
				}
				item.appendChild(name);
				item.addEventListener('mousedown', function (event) {
					event.preventDefault();
					choose(index);
				});
				list.appendChild(item);
			});

			list.hidden = false;
			place();
			list.scrollIntoView({ block: 'nearest' });
			select(users.length ? 0 : -1);
		}

		function choose(index) {
			var user = users[index];
			if (!user || !isCurrent()) {
				close();
				return;
			}

			var name = NEEDS_QUOTES.test(user.name) ? '"' + user.name + '"' : user.name;
			var end = textarea.selectionStart;
			var text = '@' + name + ' ';

			textarea.value = textarea.value.slice(0, token.start) + text + textarea.value.slice(end);
			textarea.selectionStart = textarea.selectionEnd = token.start + text.length;
			textarea.focus();
			close();

			// The live preview follows the message typed
			textarea.dispatchEvent(new Event('input'));
		}

		function search() {
			token = current();
			if (!token || token.query.length < min) {
				close();
				return;
			}

			var number = ++request;
			var query = token.query;

			fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(query), {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function (response) {
				return response.ok ? response.json() : null;
			}).then(function (data) {
				// Only the answer to the last search counts
				if (number === request && data && isCurrent()) {
					show(data.users || []);
				}
			}).catch(close);
		}

		textarea.addEventListener('input', function () {
			clearTimeout(timer);
			timer = setTimeout(search, DELAY);
		});

		textarea.addEventListener('keydown', function (event) {
			if (list.hidden || !users.length || !isCurrent()) {
				if (event.key === 'Escape' || event.key === 'Enter' || event.key === 'Tab') {
					close();
				}
				return;
			}

			if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
				event.preventDefault();
				select((active + (event.key === 'ArrowDown' ? 1 : users.length - 1)) % users.length);
			} else if (event.key === 'Enter' || event.key === 'Tab') {
				event.preventDefault();
				choose(active);
			} else if (event.key === 'Escape') {
				event.preventDefault();
				close();
			}
		});

		textarea.addEventListener('blur', close);
		window.addEventListener('resize', function () {
			if (!list.hidden) {
				place();
			}
		});
	}

	function start() {
		var config = document.querySelector('.bryxfr-posttoolkit-mentions-config');
		if (!config || !window.fetch) {
			return;
		}

		Array.prototype.forEach.call(document.querySelectorAll('textarea[name="message"]'), function (textarea) {
			setup(textarea, config);
		});

		// Text box of a visual editor that replaces the message box (source mode of SCEditor), wired on first focus.
		document.addEventListener('focusin', function (event) {
			var textarea = event.target;

			if (textarea.tagName === 'TEXTAREA' && !textarea.hasAttribute('data-bryxfr-posttoolkit-mentions') && textarea.closest && textarea.closest('.sceditor-container')) {
				textarea.setAttribute('data-bryxfr-posttoolkit-mentions', '1');
				setup(textarea, config);
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
