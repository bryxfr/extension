/**
 * Night Mode: switch between day and night, and colours written in the pages.
 *
 * The page already has its class, bryxfr-day or bryxfr-night, set in its head. The choice made with the switch is kept
 * by a cookie of the device, and in the account of the member. The other open pages of the board follow it.
 *
 * Colours written in the pages (names of the groups, [color] BBCode) that are too dark for a night background are made
 * lighter until they read, and come back in day mode and on paper.
 */
(function () {
	'use strict';

	var settings = window.bryxfrNightmode;
	var stylesheet = document.getElementById('bryxfr-nightmode-css');

	if (!settings || !stylesheet) {
		return;
	}

	var root = document.documentElement;
	var device = window.matchMedia('(prefers-color-scheme: dark)');
	var cookie = settings.cookie;

	/** Lifetime of the cookie, in seconds: one year */
	var LIFETIME = 31536000;

	/** Key by which the open pages of the board tell each other that the choice changed */
	var STORAGE = 'bryxfr_nightmode';

	/** Contrast asked for the colours written in the pages (WCAG AA) */
	var CONTRAST = 4.5;

	/** Colours written in the pages, and links on them; those already changed keep the original one in this attribute */
	var WRITTEN = '[style*="color"], [style*="background-color"] a';
	var ORIGINAL = 'data-bryxfr-nightmode-colour';

	/** Texts that read on a light background and on a dark one, for the backgrounds chosen by an author */
	var DARK_TEXT = [31, 41, 55];
	var LIGHT_TEXT = [255, 255, 255];

	/**
	 * Whether the page is shown in night mode.
	 *
	 * @return {boolean}
	 */
	function isNight() {
		return root.classList.contains('bryxfr-night');
	}

	/**
	 * Choice kept by the device.
	 *
	 * @return {string} light, dark, or an empty string
	 */
	function remembered() {
		var value = '';

		document.cookie.split('; ').forEach(function (entry) {
			if (cookie && entry.indexOf(cookie.name + '=') === 0) {
				value = entry.slice(cookie.name.length + 1);
			}
		});

		return value === 'light' || value === 'dark' ? value : '';
	}

	/**
	 * Keep a choice on the device, or forget it when it is empty.
	 *
	 * @param {string} mode
	 * @return {void}
	 */
	function remember(mode) {
		if (!cookie) {
			return;
		}

		document.cookie = cookie.name + '=' + mode + '; max-age=' + (mode ? LIFETIME : 0) + '; path=' + cookie.path + '; samesite=lax'
			+ (cookie.domain ? '; domain=' + cookie.domain : '') + (cookie.secure ? '; secure' : '');
	}

	/**
	 * Tell the other open pages of the board that the choice changed.
	 *
	 * @return {void}
	 */
	function tell() {
		try {
			window.localStorage.setItem(STORAGE, String(Date.now()));
		} catch (e) {
			// Storage refused: the other pages follow when they are looked at again
		}
	}

	/**
	 * Keep a choice in the account of the member. The request goes on if the page is left.
	 *
	 * @param {string} mode
	 * @param {boolean} [again] Whether the choice is sent for the second time
	 * @return {void}
	 */
	function save(mode, again) {
		if (!settings.save || !window.fetch) {
			return;
		}

		var data = new FormData();
		data.append('mode', mode);
		data.append('hash', settings.hash);

		window.fetch(settings.save, {
			method: 'POST',
			body: data,
			credentials: 'same-origin',
			keepalive: true,
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function (response) {
			return response.json();
		}).then(function (answer) {
			// The session of the member changed since the page was loaded
			if (answer.hash && !again) {
				settings.hash = answer.hash;
				save(mode, true);
			}
		}).catch(function () {
			// The device keeps the choice
		});
	}

	/**
	 * Red, green, blue and opacity of a computed colour.
	 *
	 * @param {string} colour
	 * @return {number[]|null}
	 */
	function channels(colour) {
		var match = /^rgba?\((\d+), (\d+), (\d+)(?:, ([\d.]+))?\)$/.exec(colour);

		return match ? [+match[1], +match[2], +match[3], match[4] === undefined ? 1 : +match[4]] : null;
	}

	/**
	 * Colour of the background of an element: the lightest one of a gradient, on which a light text reads the least.
	 *
	 * @param {Element} element
	 * @return {number[]|null}
	 */
	function surface(element) {
		var style = window.getComputedStyle(element);
		var gradient = /gradient\(/.test(style.backgroundImage) && style.backgroundImage.match(/rgba?\([^)]*\)/g);

		return gradient ? gradient.map(channels).filter(Boolean).reduce(function (lightest, colour) {
			return lightest && luminance(lightest) >= luminance(colour) ? lightest : colour;
		}, null) : channels(style.backgroundColor);
	}

	/**
	 * Colour seen behind an element: the backgrounds of its parents, laid on each other up to the first opaque one.
	 *
	 * @param {Element}	element
	 * @param {Map}		cache	Background of each parent, read once
	 * @return {number[]}
	 */
	function backdrop(element, cache) {
		var layers = [];
		var result = [0, 0, 0];

		for (var node = element; node; node = node.parentElement) {
			if (!cache.has(node)) {
				cache.set(node, surface(node));
			}

			var layer = cache.get(node);

			if (layer && layer[3] > 0) {
				layers.unshift(layer);

				if (layer[3] === 1) {
					break;
				}
			}
		}

		layers.forEach(function (layer) {
			result = result.map(function (channel, i) {
				return layer[i] * layer[3] + channel * (1 - layer[3]);
			});
		});

		return result;
	}

	/**
	 * Relative luminance of a colour (WCAG).
	 *
	 * @param {number[]} colour
	 * @return {number}
	 */
	function luminance(colour) {
		return [0.2126, 0.7152, 0.0722].reduce(function (sum, weight, i) {
			var channel = colour[i] / 255;

			return sum + weight * (channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
		}, 0);
	}

	/**
	 * Contrast ratio of two colours (WCAG).
	 *
	 * @param {number[]} first
	 * @param {number[]} second
	 * @return {number}
	 */
	function contrast(first, second) {
		var a = luminance(first);
		var b = luminance(second);

		return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
	}

	/**
	 * Colour that reads on a background, for an element whose style gives a colour or a background.
	 *
	 * @param {Element}		element
	 * @param {number[]}	colour
	 * @param {number[]}	background
	 * @return {number[]} The colour itself when nothing has to change
	 */
	function readable(element, colour, background) {
		if (contrast(colour, background) >= CONTRAST) {
			return colour;
		}

		// The author chose the background and left the text to the board, whose night text is light
		if (!element.style.color) {
			return contrast(DARK_TEXT, background) >= contrast(LIGHT_TEXT, background) ? DARK_TEXT : LIGHT_TEXT;
		}

		// The author chose both, or the text lies on a light block: same colours as in day mode
		if (luminance(background) >= 0.18) {
			return colour;
		}

		for (var step = 0; step < 20 && contrast(colour, background) < CONTRAST; step++) {
			colour = colour.map(function (channel) {
				return Math.round(channel + (255 - channel) * 0.15);
			});
		}

		return colour;
	}

	/**
	 * Give back the colours written in the page, then change those that do not read in night mode.
	 *
	 * Writes, then reads, then writes: the browser works out the styles only once.
	 *
	 * @param {boolean} night
	 * @return {void}
	 */
	function adjust(night) {
		document.querySelectorAll('[' + ORIGINAL + ']').forEach(function (element) {
			element.style.color = element.getAttribute(ORIGINAL);
			element.removeAttribute(ORIGINAL);
		});

		if (!night) {
			return;
		}

		var cache = new Map();
		var changes = [];

		document.body.querySelectorAll(WRITTEN).forEach(function (element) {
			var isLink = element.nodeName === 'A';

			if (!element.style.color && !element.style.backgroundColor && !isLink) {
				return;
			}

			var colour = channels(window.getComputedStyle(element).color);

			if (colour) {
				colour = colour.slice(0, 3);
				var better = readable(element, colour, backdrop(element, cache));

				// A text on a written background keeps its colour when the one it inherits changes
				if (better !== colour || (!element.style.color && !isLink)) {
					changes.push([element, better]);
				}
			}
		});

		changes.forEach(function (change) {
			change[0].setAttribute(ORIGINAL, change[0].style.color);
			change[0].style.color = 'rgb(' + change[1].join(', ') + ')';
		});
	}

	var pending = false;

	/**
	 * Change the colours written in the page after it is drawn: the switch answers at once.
	 *
	 * @return {void}
	 */
	function schedule() {
		if (pending) {
			return;
		}

		pending = true;
		window.requestAnimationFrame(function () {
			window.setTimeout(function () {
				pending = false;
				adjust(isNight());
			}, 0);
		});
	}

	/**
	 * Switches of the page, and colour of the bar of mobile browsers when the page gives one.
	 *
	 * @return {void}
	 */
	function refresh() {
		var night = isNight();

		document.querySelectorAll('.bryxfr-nightmode-switch').forEach(function (button) {
			var label = button.getAttribute(night ? 'data-light' : 'data-dark');

			button.title = label;
			button.querySelector('.sr-only').textContent = label;
		});

		document.querySelectorAll('meta[name="theme-color"]').forEach(function (meta) {
			if (!meta.hasAttribute(ORIGINAL)) {
				meta.setAttribute(ORIGINAL, meta.content);
			}

			meta.content = night ? window.getComputedStyle(document.body).backgroundColor : meta.getAttribute(ORIGINAL);
		});
	}

	/**
	 * Show the page in day or night mode.
	 *
	 * @param {string} mode light or dark
	 * @return {void}
	 */
	function show(mode) {
		var night = mode === 'dark';

		if (night) {
			stylesheet.media = 'screen';
		}

		if (night !== isNight()) {
			root.classList.toggle('bryxfr-night', night);
			root.classList.toggle('bryxfr-day', !night);
			refresh();
			schedule();
		}
	}

	/**
	 * Follow a choice made in another page of the board.
	 *
	 * @return {void}
	 */
	function follow() {
		var mode = remembered();

		if (mode) {
			settings.mode = mode;
			show(mode);
		}
	}

	document.addEventListener('click', function (event) {
		if (!event.target.closest('.bryxfr-nightmode-switch')) {
			return;
		}

		settings.mode = isNight() ? 'light' : 'dark';
		show(settings.mode);
		remember(settings.mode);
		save(settings.mode);
		tell();
	});

	// The device goes from light to dark, at sunset for example
	device.addEventListener('change', function () {
		if (settings.mode === 'auto') {
			show(device.matches ? 'dark' : 'light');
		}
	});

	window.addEventListener('storage', function (event) {
		if (event.key === STORAGE) {
			follow();
		}
	});

	document.addEventListener('visibilitychange', function () {
		if (!document.hidden) {
			follow();
		}
	});

	// Page shown again by the "Back" button, as it was left
	window.addEventListener('pageshow', function (event) {
		if (event.persisted) {
			follow();
		}
	});

	window.addEventListener('beforeprint', function () {
		adjust(false);
	});

	window.addEventListener('afterprint', schedule);

	// The choice of the account wins over the one of the device
	if (settings.member && remembered() !== (settings.mode === 'auto' ? '' : settings.mode)) {
		remember(settings.mode === 'auto' ? '' : settings.mode);
	}

	refresh();

	/**
	 * Change the colours of the page once its own scripts are done, then those of what they add later.
	 *
	 * @return {void}
	 */
	function start() {
		// jQuery may run the scripts of phpBB, which give their colours to the columns of the ACP, just after this event
		schedule();

		new MutationObserver(function (records) {
			var coloured = isNight() && records.some(function (record) {
				return Array.prototype.some.call(record.addedNodes, function (node) {
					return node.nodeType === 1 && (node.matches(WRITTEN) || node.querySelector(WRITTEN));
				});
			});

			if (coloured) {
				schedule();
			}
		}).observe(document.body, { childList: true, subtree: true });
	}

	if (document.readyState === 'complete') {
		start();
	} else {
		window.addEventListener('load', start);
	}
})();
