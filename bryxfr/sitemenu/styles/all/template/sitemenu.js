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

	function each(list, callback) {
		Array.prototype.forEach.call(list, callback);
	}

	function toggleOf(item) {
		return item.querySelector('.bryxfr-sitemenu-toggle');
	}

	function setOpen(item, open) {
		item.classList.toggle(OPEN, open);
		toggleOf(item).setAttribute('aria-expanded', open ? 'true' : 'false');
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

	/** Wide screens: the sub-menus float over the page and open when they are pointed at or focused. */
	function isFloating(item) {
		return window.getComputedStyle(item.querySelector('.bryxfr-sitemenu-sub')).position === 'absolute';
	}

	function setUpItem(item) {
		function enter(event) {
			if (item.contains(event.relatedTarget) || !isFloating(item)) {
				return;
			}

			// The pointer goes before a sub-menu left open, or kept open by the focus
			if (event.type === 'mouseenter' && !item.classList.contains(OPEN)) {
				closeInside(item.parentNode);

				each(item.parentNode.children, function (sibling) {
					sibling.classList.add(CLOSED);
				});
			}

			item.classList.remove(CLOSED);
			place(item);
		}

		// A sub-menu closed on purpose stays closed until the pointer and the focus are both gone
		function leave(event) {
			if (!item.contains(event.relatedTarget) && !item.matches(':hover') && !item.contains(document.activeElement)) {
				item.classList.remove(CLOSED);
			}
		}

		item.addEventListener('mouseenter', enter);
		item.addEventListener('focusin', enter);
		item.addEventListener('mouseleave', leave);
		item.addEventListener('focusout', leave);

		// One sub-menu open per level
		toggleOf(item).addEventListener('click', function () {
			var open = !item.classList.contains(OPEN);

			closeInside(item.parentNode);
			setOpen(item, open);
			item.classList.toggle(CLOSED, !open);
			place(item);
		});
	}

	function setUpList(button, list) {
		function setListOpen(open) {
			list.classList.toggle(OPEN, open);
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
		}

		button.addEventListener('click', function (event) {
			event.preventDefault();
			setListOpen(!list.classList.contains(OPEN));
		});

		// A link shown as a button answers to the space bar too
		button.addEventListener('keydown', function (event) {
			if (event.key === ' ') {
				event.preventDefault();
				button.click();
			}
		});

		return setListOpen;
	}

	function setUp(nav) {
		var button = nav.querySelector('.bryxfr-sitemenu-open-list');
		var list = nav.querySelector('.bryxfr-sitemenu-list');
		var setListOpen = button && list ? setUpList(button, list) : null;
		var items = [];

		each(nav.querySelectorAll('.bryxfr-sitemenu-sub'), function (sub) {
			if (toggleOf(sub.parentNode)) {
				items.push(sub.parentNode);
				setUpItem(sub.parentNode);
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
				if (item.parentNode === list) {
					if (item.querySelector('.bryxfr-sitemenu-sub').contains(focused)) {
						toggleOf(item).focus();
					}

					item.classList.add(CLOSED);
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
