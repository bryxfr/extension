/**
 * Theme Editor: live preview of the board.
 */
(function () {
	'use strict';

	/**
	 * Live preview: real pages of the board in a frame, showing the drafts; the changes being
	 * made are added as style elements of the frame, which keeps its own page when it is
	 * reloaded.
	 */
	var live = {
		frame: null,
		styles: {},
		hidden: [],

		start: function () {
			live.frame = document.getElementById('bryxfr-theme-live-frame');
			if (live.frame) {
				live.frame.addEventListener('load', live.apply);
			}
		},

		/** Page of the board in the frame, or null while there is none. */
		document: function () {
			try {
				var doc = live.frame.contentDocument;
				return doc.head && doc.location.href !== 'about:blank' ? doc : null;
			} catch (e) {
				return null;
			}
		},

		/** Sets the CSS of a change, under its own key. */
		css: function (key, css) {
			live.styles[key] = css;
			live.apply();
		},

		/** Turns off an element of the page (selector) replaced by a change. */
		hide: function (selector) {
			if (live.hidden.indexOf(selector) === -1) {
				live.hidden.push(selector);
			}
			live.apply();
		},

		apply: function () {
			var doc = live.document();
			if (!doc) {
				return;
			}

			live.hidden.forEach(function (selector) {
				Array.prototype.forEach.call(doc.querySelectorAll(selector), function (element) {
					element.disabled = true;
					if (element.tagName === 'LINK') {
						element.media = 'not all';
					}
				});
			});

			Object.keys(live.styles).forEach(function (key) {
				var id = 'bryxfr-theme-live-' + key;
				var style = doc.getElementById(id);
				if (!style) {
					style = doc.createElement('style');
					style.id = id;
					doc.head.appendChild(style);
				}
				style.textContent = live.styles[key];
			});
		}
	};

	window.bryxfrThemeLive = live;

	/** Dialogs: close buttons. */
	function startDialogs() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-dialog-close]'), function (button) {
			button.addEventListener('click', function () {
				var dialog = button.closest('dialog');
				if (dialog) {
					dialog.close();
				}
			});
		});
	}

	function start() {
		live.start();
		startDialogs();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
