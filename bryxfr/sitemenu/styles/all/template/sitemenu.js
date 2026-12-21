/**
 * Site Menu: one sub-menu open at a time, closed by a click elsewhere or the Escape key.
 */
(function () {
	'use strict';

	function close(except) {
		Array.prototype.forEach.call(document.querySelectorAll('.bryxfr-sitemenu details[open]'), function (details) {
			if (!except || !details.contains(except)) {
				details.removeAttribute('open');
			}
		});
	}

	document.addEventListener('click', function (event) {
		close(event.target.closest ? event.target.closest('.bryxfr-sitemenu details') : null);
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			close(null);
		}
	});
})();
