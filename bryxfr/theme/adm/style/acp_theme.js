/**
 * Theme Editor: live preview of the board, colours tab and code editor.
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

	/** Colour arithmetic, as on the server. */
	var colour = {
		rgb: function (hex) {
			var value = parseInt(hex.slice(1), 16);
			return [value >> 16 & 255, value >> 8 & 255, value & 255];
		},

		hex: function (rgb) {
			return '#' + rgb.map(function (channel) {
				var value = Math.round(Math.min(255, Math.max(0, channel))).toString(16);
				return value.length < 2 ? '0' + value : value;
			}).join('');
		},

		mix: function (first, second, weight) {
			var a = colour.rgb(first);
			var b = colour.rgb(second);
			return colour.hex(a.map(function (channel, i) {
				return channel + (b[i] - channel) * weight;
			}));
		},

		luminance: function (hex) {
			var weights = [0.2126, 0.7152, 0.0722];
			return colour.rgb(hex).reduce(function (sum, channel, i) {
				channel /= 255;
				return sum + weights[i] * (channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
			}, 0);
		},

		contrast: function (first, second) {
			var a = colour.luminance(first);
			var b = colour.luminance(second);
			return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
		},

		readable: function (background) {
			return colour.contrast('#ffffff', background) >= colour.contrast('#1f2937', background) ? '#ffffff' : '#1f2937';
		},

		/** Darkens a background, only as much as needed, when neither white nor dark grey reads on it. */
		readableBackground: function (background) {
			while (colour.contrast(colour.readable(background), background) < 4.5) {
				background = colour.mix(background, '#000000', 0.04);
			}
			return background;
		},

		/** Darkens a colour until it reads on the background. */
		readableOn: function (hex, background) {
			for (var step = 0; step < 20 && colour.contrast(hex, background) < 4.5; step++) {
				hex = colour.mix(hex, '#000000', 0.1);
			}
			return hex;
		},

		/** Every colour from a main colour and an accent colour. */
		palette: function (main, accent) {
			var white = '#ffffff';
			var header = colour.readableBackground(main);
			var category = colour.readableBackground(colour.mix(main, '#000000', 0.25));
			var link = colour.readableOn(accent, white);
			return {
				page: colour.mix(main, white, 0.93),
				wrap: white,
				text: colour.readableOn(colour.mix(main, '#333333', 0.75), white),
				link: link,
				link_hover: colour.mix(link, '#000000', 0.35),
				header: header,
				header_text: colour.readable(header),
				navbar: colour.mix(main, white, 0.8),
				category: category,
				category_text: colour.readable(category),
				row: colour.mix(main, white, 0.9),
				row_hover: colour.mix(accent, white, 0.85),
				row_border: white,
				post_one: colour.mix(main, white, 0.95),
				post_two: colour.mix(main, white, 0.9),
				post_text: '#333333',
				quote: colour.mix(accent, white, 0.92),
				quote_border: colour.mix(accent, white, 0.6),
				code: white,
				panel: colour.mix(main, white, 0.92),
				panel_text: '#28313f',
				input: white,
				input_text: '#333333',
				button: colour.mix(main, white, 0.94),
				button_text: colour.readableOn(accent, colour.mix(main, white, 0.94))
			};
		}
	};

	/** Colours tab: presets, quick palette, colour fields, contrasts and their live preview. */
	function startColours() {
		var form = document.getElementById('bryxfr_theme_colours');
		if (!form) {
			return;
		}

		var fields = Array.prototype.slice.call(form.querySelectorAll('.bryxfr-theme-colour'));
		var pending = document.getElementById('bryxfr-theme-pending');
		var initial = new FormData(form);

		function valid(value) {
			return /^#[0-9a-f]{6}$/i.test(value);
		}

		function value(key) {
			var field = document.getElementById('colour-' + key);
			if (!field) {
				return '#000000';
			}
			return valid(field.value.trim()) ? field.value.trim().toLowerCase() : field.getAttribute('data-default');
		}

		function set(field, hex) {
			field.value = hex;
			field.dispatchEvent(new Event('input', { bubbles: true }));
		}

		function settingsCss() {
			var variables = '';
			var css = '';

			fields.forEach(function (field) {
				var hex = field.value.trim().toLowerCase();
				if (!valid(hex)) {
					return;
				}
				var variable = '--bryxfr-theme-' + field.getAttribute('data-key').replace(/_/g, '-');
				variables += variable + ': ' + hex + ';';
				css += field.getAttribute('data-selector') + ' { ' + field.getAttribute('data-property') + ': var(' + variable + ');' + (field.getAttribute('data-flat') ? ' background-image: none;' : '') + ' }\n' + (field.getAttribute('data-rules') || '') + '\n';
			});

			var font = form.querySelector('.bryxfr-theme-font');
			if (font && font.value) {
				css += 'body, h1, h2, h3, h4, .content, .postbody, input, select, textarea, button { font-family: ' + font.options[font.selectedIndex].getAttribute('data-stack') + '; }\n';
			}

			Array.prototype.forEach.call(form.querySelectorAll('.bryxfr-theme-size'), function (size) {
				if (size.value !== '' && size.checkValidity()) {
					css += size.getAttribute('data-selector') + ' { font-size: ' + parseInt(size.value, 10) + 'px; }\n';
				}
			});

			return (variables ? ':root { ' + variables + ' }\n' : '') + css;
		}

		function contrasts() {
			Array.prototype.forEach.call(form.querySelectorAll('[data-contrast-with]'), function (badge) {
				var field = badge.parentNode.querySelector('.bryxfr-theme-colour');
				var ratio = colour.contrast(value(field.getAttribute('data-key')), value(badge.getAttribute('data-contrast-with')));
				var low = ratio < 4.5;
				badge.textContent = badge.getAttribute(low ? 'data-low' : 'data-ok').replace('%s', ratio.toFixed(1));
				badge.classList.toggle('bryxfr-theme-contrast-low', low);
			});
		}

		function changed() {
			var now = new FormData(form);
			var same = true;
			initial.forEach(function (entry, key) {
				if (now.get(key) !== entry) {
					same = false;
				}
			});
			if (pending) {
				pending.textContent = same ? '' : pending.getAttribute('data-unsaved');
			}
		}

		function update() {
			contrasts();
			changed();
			live.css('colours', settingsCss());
		}

		// The saved colours of the page are replaced by the colours of the form
		live.hide('#bryxfr-theme-colours');

		// The night colours come with the saved style sheet: no switch of Night Mode next to unsaved ones
		live.hide('.bryxfr-nightmode-switch');

		fields.forEach(function (field) {
			var picker = form.querySelector('[data-for="' + field.id + '"]');

			field.addEventListener('input', function () {
				var hex = field.value.trim();
				if (picker) {
					picker.value = valid(hex) ? hex.toLowerCase() : field.getAttribute('data-default');
				}
			});

			if (picker) {
				picker.addEventListener('input', function () {
					set(field, picker.value);
				});
			}
		});

		Array.prototype.forEach.call(form.querySelectorAll('[data-reset]'), function (button) {
			button.addEventListener('click', function () {
				set(document.getElementById(button.getAttribute('data-reset')), '');
			});
		});

		Array.prototype.forEach.call(form.querySelectorAll('[data-preset]'), function (button) {
			button.addEventListener('click', function () {
				var settings = JSON.parse(button.getAttribute('data-preset'));
				var prosilver = !Object.keys(settings).length;

				fields.forEach(function (field) {
					set(field, settings[field.getAttribute('data-key')] || '');
				});

				// "prosilver" also puts back the font and the sizes
				if (prosilver) {
					Array.prototype.forEach.call(form.querySelectorAll('.bryxfr-theme-font, .bryxfr-theme-size'), function (field) {
						field.value = '';
					});
				}

				Array.prototype.forEach.call(form.querySelectorAll('[data-preset]'), function (other) {
					other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
				});

				var status = document.getElementById('bryxfr-theme-preset-status');
				status.textContent = status.getAttribute('data-selected').replace('%s', button.querySelector('strong').textContent);
				update();
			});
		});

		Array.prototype.forEach.call(form.querySelectorAll('[data-palette]'), function (picker) {
			picker.addEventListener('input', function () {
				var colours = colour.palette(document.getElementById('bryxfr-theme-palette-main').value, document.getElementById('bryxfr-theme-palette-accent').value);

				fields.forEach(function (field) {
					var key = field.getAttribute('data-key');
					if (colours[key]) {
						set(field, colours[key]);
					}
				});

				var status = document.getElementById('bryxfr-theme-palette-status');
				status.textContent = status.getAttribute('data-applied');
			});
		});

		document.getElementById('bryxfr-theme-palette-main').value = value('header');
		document.getElementById('bryxfr-theme-palette-accent').value = value('link_hover');

		form.addEventListener('input', update);
		form.addEventListener('change', update);
		form.addEventListener('reset', function () {
			window.setTimeout(function () {
				fields.forEach(function (field) {
					field.dispatchEvent(new Event('input'));
				});
				update();
			}, 0);
		});

		update();
	}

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
		startColours();
		startCode();
		startDialogs();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
