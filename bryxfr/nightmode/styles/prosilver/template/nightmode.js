/**
 * Night Mode: light / dark switch of the header, and colours written in the pages.
 *
 * The dark stylesheet is turned on or off at once through its media query, then the choice is saved in the
 * background. Without script, the link of the switch saves the choice and reloads the page. The other open tabs of
 * the board follow the new choice.
 *
 * Colours written in the pages (group colours of the names, [color] BBCode) that are too dark for the dark
 * background are made lighter until they can be read, and come back when the light appearance returns.
 */
(function() {
	'use strict';

	var stylesheet = document.getElementById('bryxfr-nightmode-css');

	if (!stylesheet || !window.matchMedia) {
		return;
	}

	/** Media query of the dark stylesheet for each appearance, as written by the extension */
	var MEDIA = {
		light: 'not all',
		dark: 'screen',
		auto: 'screen and (prefers-color-scheme: dark)'
	};

	/** Key shared by the tabs of the board to tell each other the new appearance */
	var STORAGE = 'bryxfr_nightmode';

	/** Places where colours can be written in the pages, on the board and in the ACP */
	var COLOURED = [
		'.postbody [style*="color"]',
		'.content [style*="color"]',
		'.signature [style*="color"]',
		'.username-coloured[style*="color"]',
		'.stat-block [style*="color"]',
		'.profile-details [style*="color"]',
		'h2[style*="color"]',
		'#cp-main [style*="color"]',
		'#main [style*="color"]',
		'.dropdown-contents [style*="color"]'
	].join(', ');

	/** Background below everything, the page background of the dark stylesheet */
	var PAGE = [52, 59, 70];

	/** Contrast asked for the colours written in the pages (WCAG AA) */
	var CONTRAST = 4.5;

	var device = window.matchMedia('(prefers-color-scheme: dark)');
	var pending = false;

	/**
	 * Whether the dark stylesheet applies now.
	 *
	 * @return {boolean}
	 */
	function dark() {
		return window.matchMedia(stylesheet.media).matches;
	}

	/**
	 * Red, green and blue of a computed colour, with its opacity.
	 *
	 * @param {string} colour
	 * @return {number[]|null}
	 */
	function channels(colour) {
		var match = /rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)/.exec(colour || '');

		return match ? [+match[1], +match[2], +match[3], match[4] === undefined ? 1 : +match[4]] : null;
	}

	/**
	 * Colour really seen behind an element: backgrounds of its parents laid on each other up to the first opaque one.
	 *
	 * @param {Element} element
	 * @param {Map} cache	Background of each parent, read once per pass
	 * @return {number[]}
	 */
	function backdrop(element, cache) {
		var layers = [];
		var result = PAGE.slice();

		for (var node = element; node && node.nodeType === 1; node = node.parentElement) {
			if (!cache.has(node)) {
				cache.set(node, channels(window.getComputedStyle(node).backgroundColor));
			}

			var rgba = cache.get(node);

			if (rgba && rgba[3] > 0) {
				layers.push(rgba);

				if (rgba[3] >= 1) {
					break;
				}
			}
		}

		for (var i = layers.length - 1; i >= 0; i--) {
			for (var c = 0; c < 3; c++) {
				result[c] = Math.round(layers[i][c] * layers[i][3] + result[c] * (1 - layers[i][3]));
			}
		}

		return result;
	}

	/**
	 * Relative luminance of a colour.
	 *
	 * @param {number[]} rgb
	 * @return {number}
	 */
	function luminance(rgb) {
		var weights = [0.2126, 0.7152, 0.0722];
		var value = 0;

		for (var i = 0; i < 3; i++) {
			var channel = rgb[i] / 255;
			value += weights[i] * (channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
		}

		return value;
	}

	/**
	 * Colour made lighter, keeping its hue, until it can be read on a dark background. On a light background chosen
	 * by the author (a highlighted block), the colour is left as it is.
	 *
	 * @param {number[]} rgb
	 * @param {number[]} background
	 * @return {number[]}
	 */
	function readable(rgb, background) {
		var base = luminance(background);

		if (base >= 0.18) {
			return rgb;
		}

		for (var step = 0; step < 20 && (luminance(rgb) + 0.05) / (base + 0.05) < CONTRAST; step++) {
			rgb = rgb.map(function(channel) {
				return Math.round(channel + (255 - channel) * 0.15);
			});
		}

		return rgb;
	}

	/**
	 * Gives back the colours written in the page, then makes lighter those too dark for the dark appearance.
	 * Writes, then reads, then writes, so that the browser computes the styles only once.
	 *
	 * @return {void}
	 */
	function adjust() {
		var elements = Array.prototype.filter.call(document.querySelectorAll(COLOURED), function(element) {
			return element.style.color !== '';
		});

		elements.forEach(function(element) {
			if (element.hasAttribute('data-bryxfr-nightmode-colour')) {
				element.style.color = element.getAttribute('data-bryxfr-nightmode-colour');
				element.removeAttribute('data-bryxfr-nightmode-colour');
			}
		});

		if (!dark()) {
			return;
		}

		var cache = new Map();
		var changes = [];

		elements.forEach(function(element) {
			var rgb = channels(window.getComputedStyle(element).color);

			if (!rgb) {
				return;
			}

			var lighter = readable(rgb.slice(0, 3), backdrop(element, cache));

			if (lighter.join() !== rgb.slice(0, 3).join()) {
				changes.push([element, element.style.color, 'rgb(' + lighter.join(', ') + ')']);
			}
		});

		changes.forEach(function(change) {
			change[0].setAttribute('data-bryxfr-nightmode-colour', change[1]);
			change[0].style.color = change[2];
		});
	}

	/**
	 * Colours computed again after the next paint, once for several changes close together.
	 *
	 * @return {void}
	 */
	function schedule() {
		if (pending) {
			return;
		}

		pending = true;
		window.requestAnimationFrame(function() {
			window.setTimeout(function() {
				pending = false;
				adjust();
			}, 0);
		});
	}

	/**
	 * Colour of the bar of mobile browsers, when the page gives one: dark background in the dark appearance.
	 *
	 * @return {void}
	 */
	function bar() {
		var night = dark();

		document.querySelectorAll('meta[name="theme-color"]').forEach(function(meta) {
			if (!meta.hasAttribute('data-bryxfr-nightmode-day')) {
				meta.setAttribute('data-bryxfr-nightmode-day', meta.getAttribute('content') || '');
			}

			meta.setAttribute('content', night ? 'rgb(' + PAGE.join(', ') + ')' : meta.getAttribute('data-bryxfr-nightmode-day'));
		});
	}

	/**
	 * Shows an appearance on this page.
	 *
	 * @param {string} mode light, dark or auto
	 * @return {void}
	 */
	function apply(mode) {
		if (!MEDIA.hasOwnProperty(mode)) {
			return;
		}

		stylesheet.media = MEDIA[mode];

		document.querySelectorAll('.bryxfr-nightmode-switch').forEach(function(link) {
			link.setAttribute('data-mode', mode);
		});

		bar();
		schedule();
	}

	document.querySelectorAll('.bryxfr-nightmode-switch').forEach(function(link) {
		link.addEventListener('click', function(event) {
			if (!window.fetch) {
				return;
			}

			event.preventDefault();

			var mode = dark() ? 'light' : 'dark';

			apply(mode);

			try {
				window.localStorage.setItem(STORAGE, mode);
			} catch (e) {
				// Storage refused: the other tabs follow at their next page
			}

			fetch(link.getAttribute('data-' + mode), {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			});
		});
	});

	// Choice made in another tab of the board
	window.addEventListener('storage', function(event) {
		if (event.key === STORAGE && event.newValue) {
			apply(event.newValue);
		}
	});

	// Device switching between light and dark, for the appearance that follows it
	var follow = function() {
		bar();
		schedule();
	};

	if (device.addEventListener) {
		device.addEventListener('change', follow);
	} else if (device.addListener) {
		device.addListener(follow);
	}

	// Paper stays light: colours written in the page come back while printing
	window.addEventListener('beforeprint', function() {
		var media = stylesheet.media;

		stylesheet.media = 'not all';
		adjust();
		stylesheet.media = media;
	});

	window.addEventListener('afterprint', schedule);

	// Content loaded later, such as lists opened in a panel
	if (window.MutationObserver) {
		new MutationObserver(function(records) {
			if (!dark()) {
				return;
			}

			for (var i = 0; i < records.length; i++) {
				for (var j = 0; j < records[i].addedNodes.length; j++) {
					var node = records[i].addedNodes[j];

					if (node.nodeType === 1 && (node.matches(COLOURED) || node.querySelector(COLOURED))) {
						schedule();
						return;
					}
				}
			}
		}).observe(document.body, { childList: true, subtree: true });
	}

	bar();

	if (document.readyState === 'complete') {
		adjust();
	} else {
		window.addEventListener('load', adjust);
	}
})();
