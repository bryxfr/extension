/**
 * Site Menu: drawing of the icon while its name is typed. The page answers with the icon it would save.
 */
(function () {
	'use strict';

	var field = document.getElementById('item_icon');
	var preview = document.getElementById('item_icon_preview');
	var timer = 0;
	var last = 0;

	function show() {
		var request = ++last;

		fetch(preview.getAttribute('data-url') + '&icon=' + encodeURIComponent(field.value), {
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function (response) {
			return response.json();
		}).then(function (icon) {
			if (request === last) {
				preview.innerHTML = icon.svg || '';
			}
		}).catch(function () {
			if (request === last) {
				preview.innerHTML = '';
			}
		});
	}

	field.addEventListener('input', function () {
		clearTimeout(timer);
		timer = setTimeout(show, 200);
	});
})();
