/**
 * Theme Editor: shows the code of each colour as it is chosen, and puts a colour back to the prosilver value.
 */
(function () {
	'use strict';

	function start() {
		Array.prototype.forEach.call(document.querySelectorAll('#bryxfr_theme_edit input[type="color"]'), function (input) {
			input.addEventListener('input', function () {
				var code = input.nextElementSibling;
				if (code && code.tagName === 'CODE') {
					code.textContent = input.value;
				}
			});
		});

		Array.prototype.forEach.call(document.querySelectorAll('.bryxfr-theme-reset'), function (button) {
			button.addEventListener('click', function () {
				var input = document.getElementById(button.getAttribute('data-target'));
				if (input) {
					input.value = input.getAttribute('data-default');
					input.dispatchEvent(new Event('input'));
				}
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
