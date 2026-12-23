/**
 * Theme Editor: page of the themes. Everything works without this script, which only spares some clicks.
 */
(function () {
	'use strict';

	var MENU = 'details.bryxfr-theme-more[open]';

	function closeMenus(except) {
		Array.prototype.forEach.call(document.querySelectorAll(MENU), function (menu) {
			if (menu !== except) {
				menu.open = false;
			}
		});
	}

	/** Opens the form that a link leads to, and puts the cursor in its first field. */
	function openForm(hash) {
		var target = /^#(bryxfr_theme|schedule)_\w+$/.test(hash) ? document.getElementById(hash.slice(1)) : null;
		var fold = target ? target.closest('details.bryxfr-page-fold') : null;
		var field = target === fold && fold ? fold.querySelector('input, select') : target;

		if (!fold) {
			return false;
		}

		fold.open = true;
		fold.scrollIntoView({block: 'nearest'});
		field.focus();

		return true;
	}

	document.addEventListener('click', function (event) {
		var link = event.target.closest('a[href^="#"]');

		closeMenus(event.target.closest(MENU));
		if (link && openForm(link.getAttribute('href'))) {
			event.preventDefault();
		}
	});

	document.addEventListener('keydown', function (event) {
		var menu = event.key === 'Escape' ? event.target.closest(MENU) : null;

		if (menu) {
			menu.open = false;
			menu.querySelector('summary').focus();
		}
	});

	openForm(window.location.hash);
})();
