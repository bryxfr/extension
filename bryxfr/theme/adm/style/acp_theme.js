/**
 * Theme Editor: live preview of the board and code editor.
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
		images: {},

		start: function () {
			var frame = document.getElementById('bryxfr-theme-live-frame');
			var select = document.getElementById('bryxfr-theme-live-page');
			var open = document.getElementById('bryxfr-theme-live-open');

			if (!frame) {
				return;
			}

			live.frame = frame;
			frame.addEventListener('load', live.apply);

			if (select) {
				select.addEventListener('change', function () {
					frame.src = select.value;
					if (open) {
						open.href = select.value;
					}
				});
			}
		},

		document: function () {
			try {
				return live.frame && live.frame.contentDocument && live.frame.contentDocument.head ? live.frame.contentDocument : null;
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

		/** Replaces the address of the img tags of an image of the theme. */
		image: function (name, url) {
			live.images[name] = url;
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

			Object.keys(live.images).forEach(function (name) {
				Array.prototype.forEach.call(doc.querySelectorAll('img'), function (img) {
					var source = img.getAttribute('data-bryxfr-theme-source') || img.getAttribute('src') || '';
					if (source.split('?')[0].slice(-(name.length + 1)) === '/' + name) {
						img.setAttribute('data-bryxfr-theme-source', source);
						img.src = live.images[name];
					}
				});
			});
		}
	};

	window.bryxfrThemeLive = live;

	/** Code editor of style sheets, scripts and templates, with the live preview of a style sheet. */
	function startCode() {
		var textarea = document.getElementById('bryxfr-theme-code');
		if (!textarea || !window.bryxfrThemeCode) {
			return;
		}

		var file = textarea.getAttribute('data-file');
		var stylesheet = textarea.getAttribute('data-kind') === 'stylesheets';

		if (stylesheet) {
			live.hide('link[data-bryxfr-theme-file="' + file + '"]');
			live.css('file', textarea.value);
		}

		window.bryxfrThemeCode.attach(textarea, textarea.getAttribute('data-language'), function (code) {
			if (stylesheet) {
				live.css('file', code);
			}
		}, JSON.parse(textarea.getAttribute('data-phrases')));
	}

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
		startCode();
		startDialogs();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
