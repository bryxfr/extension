/**
 * Night Mode: light / dark switch of the header.
 *
 * The dark stylesheet is turned on or off at once through its media query, then the choice is saved in the
 * background. Without script, the link of the switch saves the choice and reloads the page.
 */
(function() {
	'use strict';

	var stylesheet = document.getElementById('bryxfr-nightmode-css');
	var device = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

	/**
	 * Whether the page is shown dark now.
	 *
	 * @param {string} mode light, dark or auto
	 * @return {boolean}
	 */
	function isDark(mode) {
		return mode === 'dark' || (mode === 'auto' && device !== null && device.matches);
	}

	document.querySelectorAll('.bryxfr-nightmode-switch').forEach(function(link) {
		link.addEventListener('click', function(event) {
			if (!stylesheet || !window.fetch) {
				return;
			}

			event.preventDefault();

			var mode = isDark(link.getAttribute('data-mode')) ? 'light' : 'dark';

			stylesheet.media = (mode === 'dark') ? 'screen' : 'not all';
			link.setAttribute('data-mode', mode);

			fetch(link.getAttribute('data-' + mode), {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			});
		});
	});
})();
