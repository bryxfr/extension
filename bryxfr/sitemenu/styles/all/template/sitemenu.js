/**
 * Site Menu: the "Menu" button of small screens, and the buttons of the sub-menus.
 *
 * Without script, the style sheet opens a sub-menu when it is pointed at or focused, and the "Menu" button is a link
 * to the list of links, which then shows with its sub-menus.
 */
(function () {
	'use strict';

	var OPEN = 'bryxfr-sitemenu-open';
	var CLOSED = 'bryxfr-sitemenu-closed';
	var FLIPPED = 'bryxfr-sitemenu-flipped';
	var READY = 'bryxfr-sitemenu-ready';

	function each(list, callback) {
		Array.prototype.forEach.call(list, callback);
	}

	function toggleOf(item) {
		return item.querySelector('.bryxfr-sitemenu-toggle');
	}

	/** Tells whether a sub-menu shows: over the page, it also opens when it is pointed at or focused. */
	function tell(item) {
		var display = window.getComputedStyle(item.querySelector('.bryxfr-sitemenu-sub')).display;

		toggleOf(item).setAttribute('aria-expanded', display !== 'none' ? 'true' : 'false');
	}

	function setOpen(item, open) {
		item.classList.toggle(OPEN, open);
		tell(item);
	}

	/** Closes the sub-menus inside an element, and tells whether there was one to close. */
	function closeInside(element) {
		var items = element.querySelectorAll('li.' + OPEN);

		each(items, function (item) {
			setOpen(item, false);
		});

		return items.length > 0;
	}

	/** Opens a sub-menu towards the other side when it would leave the window. */
	function place(item) {
		var box;

		item.classList.remove(FLIPPED);
		box = item.querySelector('.bryxfr-sitemenu-sub').getBoundingClientRect();
		item.classList.toggle(FLIPPED, box.left < 0 || box.right > document.documentElement.clientWidth);
	}

	/** Sub-menus over the page open when they are pointed at or focused: all of them, or the right zone on small screens. */
	function isFloating(item) {
		return window.getComputedStyle(item.querySelector('.bryxfr-sitemenu-sub')).position === 'absolute';
	}

	/** Sets up a link that has a sub-menu. One sub-menu is open per level: closeOthers closes those around it. */
	function setUpItem(item, closeOthers) {
		function enter(event) {
			if (item.contains(event.relatedTarget) || !isFloating(item)) {
				return;
			}

			// The pointer and the focus go before a sub-menu left open
			if (!item.classList.contains(OPEN)) {
				closeOthers(item);
			}

			item.classList.remove(CLOSED);
			place(item);
			tell(item);
		}

		// A sub-menu closed on purpose stays closed until the pointer and the focus are both gone
		function leave(event) {
			if (!item.contains(event.relatedTarget) && !item.matches(':hover') && !item.contains(document.activeElement)) {
				item.classList.remove(CLOSED);
			}

			tell(item);
		}

		item.addEventListener('mouseenter', enter);
		item.addEventListener('focusin', enter);
		item.addEventListener('mouseleave', leave);
		item.addEventListener('focusout', leave);

		toggleOf(item).addEventListener('click', function () {
			var open = !item.classList.contains(OPEN);

			closeOthers(item);
			setOpen(item, open);
			item.classList.toggle(CLOSED, !open);
			place(item);
			tell(item);
		});
	}

	function setUpList(nav, button, list) {
		function setListOpen(open) {
			list.classList.toggle(OPEN, open);
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
		}

		button.addEventListener('click', function (event) {
			event.preventDefault();
			closeInside(nav);
			setListOpen(!list.classList.contains(OPEN));
		});

		// A link shown as a button answers to the space bar too
		button.addEventListener('keydown', function (event) {
			if (event.key === ' ') {
				event.preventDefault();
				button.click();
			}
		});

		// From now on this script alone opens and closes the list, even when the link was followed before
		nav.classList.add(READY);

		if (window.location.hash === '#' + list.id) {
			setListOpen(true);
		}

		return setListOpen;
	}

	function setUp(nav) {
		var button = nav.querySelector('.bryxfr-sitemenu-open-list');
		var list = nav.querySelector('.bryxfr-sitemenu-list');
		var setListOpen = button && list ? setUpList(nav, button, list) : null;
		var items = [];

		/** Whether a link is in the bar itself, in one zone or the other. */
		function isInBar(item) {
			return item.parentNode.parentNode === nav;
		}

		/** Closes the sub-menus of the same level, in both zones for the bar. The right zone also folds the list. */
		function closeOthers(item) {
			var inBar = isInBar(item);

			closeInside(inBar ? nav : item.parentNode);

			each(items, function (other) {
				if (other !== item && (inBar ? isInBar(other) : other.parentNode === item.parentNode)) {
					other.classList.add(CLOSED);
					tell(other);
				}
			});

			if (setListOpen && inBar && item.parentNode !== list) {
				setListOpen(false);
			}
		}

		each(nav.querySelectorAll('.bryxfr-sitemenu-sub'), function (sub) {
			if (toggleOf(sub.parentNode)) {
				items.push(sub.parentNode);
				setUpItem(sub.parentNode, closeOthers);
			}
		});

		document.addEventListener('click', function (event) {
			if (!nav.contains(event.target)) {
				closeInside(nav);
			}
		});

		// Escape closes the sub-menus, then the list of small screens. The focus never stays on a hidden link.
		document.addEventListener('keydown', function (event) {
			var focused = document.activeElement;

			if (event.key !== 'Escape') {
				return;
			}

			each(items, function (item) {
				if (isInBar(item)) {
					if (item.querySelector('.bryxfr-sitemenu-sub').contains(focused)) {
						toggleOf(item).focus();
					}

					item.classList.add(CLOSED);
					tell(item);
				}
			});

			if (!closeInside(nav) && setListOpen && list.classList.contains(OPEN)) {
				if (list.contains(focused)) {
					button.focus();
				}

				setListOpen(false);
			}
		});
	}

	each(document.querySelectorAll('.bryxfr-sitemenu'), setUp);
})();
