/**
 * Theme Editor: choice of a part of the board by a click in the preview of the workshop.
 */
(function () {
	'use strict';

	/** Width of the icon at the start of a row, in pixels: beyond it, the click is on the row. */
	var ICON_WIDTH = 46;

	var STYLE = '#bryxfr-theme-pick { position: fixed; z-index: 2147483647; box-sizing: border-box; border: 2px solid #115098; border-radius: 4px;'
		+ ' box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.85), inset 0 0 0 1px rgba(255, 255, 255, 0.85); pointer-events: none; }'
		+ ' #bryxfr-theme-pick span { position: absolute; left: -2px; bottom: 100%; padding: 2px 8px; border-radius: 4px 4px 0 0; background: #115098; color: #ffffff;'
		+ ' font: bold 12px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; white-space: nowrap; }'
		+ ' #bryxfr-theme-pick.is-below span { bottom: auto; top: 100%; border-radius: 0 0 4px 4px; }'
		+ ' .bryxfr-theme-picking, .bryxfr-theme-picking * { cursor: pointer !important; }';

	/**
	 * parts			list of selector, keys and icon, from the most precise to the widest
	 * label(key)		name of a part, from its first setting
	 * chosen(found)	called with the settings of the part that was clicked, then of the parts around it
	 */
	window.bryxfrThemePick = function (parts, label, chosen) {
		var active = false;
		var current = null;

		/** Whether a point is on the icon at the start of an element. */
		function onIcon(element, x) {
			var box = element.getBoundingClientRect();
			var right = element.ownerDocument.defaultView.getComputedStyle(element).direction === 'rtl';
			return right ? box.right - x <= ICON_WIDTH : x - box.left <= ICON_WIDTH;
		}

		/** Part of an element: the first one that it matches. */
		function partOf(element, x) {
			return parts.filter(function (part) {
				return element.matches(part.selector) && (!part.icon || onIcon(element, x));
			})[0];
		}

		/** Parts at a point, from the element to the whole page. */
		function find(element, x) {
			var found = [];

			for (; element && element.nodeType === 1; element = element.parentElement) {
				var part = partOf(element, x);
				if (part && !found.some(function (other) {
					return other.part.keys[0] === part.keys[0];
				})) {
					found.push({ part: part, element: element });
				}
			}
			return found;
		}

		function hide(doc) {
			var box = doc.getElementById('bryxfr-theme-pick');
			if (box) {
				box.parentNode.removeChild(box);
			}
		}

		/** Outlines a part, with its name. */
		function outline(doc, found) {
			hide(doc);
			if (!found) {
				return;
			}

			var view = doc.defaultView;
			var rect = found.element.getBoundingClientRect();
			var left = Math.max(rect.left, 0);
			var top = Math.max(rect.top, 0);
			var width = Math.min(rect.right, view.innerWidth) - left;
			var box = doc.createElement('div');
			var name = doc.createElement('span');

			if (found.part.icon) {
				width = ICON_WIDTH;
				left = view.getComputedStyle(found.element).direction === 'rtl' ? rect.right - width : rect.left;
			}

			box.id = 'bryxfr-theme-pick';
			box.className = top < 26 ? 'is-below' : '';
			box.style.left = left + 'px';
			box.style.top = top + 'px';
			box.style.width = width + 'px';
			box.style.height = Math.max(Math.min(rect.bottom, view.innerHeight) - top, 4) + 'px';
			name.textContent = label(found.part.keys[0]);
			box.appendChild(name);
			doc.documentElement.appendChild(box);

			// A box as high as the page has no room for its name around it
			if (box.offsetHeight > view.innerHeight - 40) {
				name.style.top = '0';
				name.style.bottom = 'auto';
			}
		}

		function watch(doc) {
			var style = doc.createElement('style');
			style.textContent = STYLE;
			doc.head.appendChild(style);
			current = doc;
			doc.documentElement.classList.toggle('bryxfr-theme-picking', active);

			doc.addEventListener('mousemove', function (event) {
				if (active) {
					outline(doc, find(event.target, event.clientX)[0]);
				}
			});
			doc.addEventListener('focusin', function (event) {
				if (active) {
					outline(doc, find(event.target, Infinity)[0]);
				}
			});
			doc.documentElement.addEventListener('mouseleave', function () {
				hide(doc);
			});
			doc.addEventListener('scroll', function () {
				hide(doc);
			}, true);

			// Nothing works in the page while its parts are chosen: neither the links nor the scripts of the board
			['mousedown', 'mouseup', 'click', 'dblclick', 'submit'].forEach(function (type) {
				doc.addEventListener(type, function (event) {
					if (!active) {
						return;
					}

					event.preventDefault();
					event.stopImmediatePropagation();
					if (type === 'click') {
						var found = find(event.target, event.detail ? event.clientX : Infinity);
						if (found.length) {
							outline(doc, found[0]);
							chosen(found.map(function (one) {
								return one.part.keys;
							}));
						}
					}
				}, true);
			});
		}

		return {
			watch: watch,

			toggle: function (on) {
				active = on;
				if (current) {
					current.documentElement.classList.toggle('bryxfr-theme-picking', active);
					hide(current);
				}
			}
		};
	};
})();
