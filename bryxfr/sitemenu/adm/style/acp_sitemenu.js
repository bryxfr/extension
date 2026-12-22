/**
 * Site Menu: fields of the form that serve the chosen type of link, and drawing of the icon while its name is typed.
 * The page answers with the icon it would save.
 */
(function () {
	'use strict';

	var icon = document.getElementById('item_icon');
	var label = document.getElementById('item_label');
	var page = document.getElementById('item_page');
	var parent = document.getElementById('parent_id');
	var preview = document.getElementById('item_icon_preview');
	var type = document.getElementById('item_type');
	var offered = '';
	var timer = 0;
	var last = 0;

	function show() {
		var request = ++last;

		fetch(preview.getAttribute('data-url') + '&icon=' + encodeURIComponent(icon.value), {
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function (response) {
			return response.json();
		}).then(function (answer) {
			if (request === last) {
				preview.innerHTML = answer.svg || '';
			}
		}).catch(function () {
			if (request === last) {
				preview.innerHTML = '';
			}
		});
	}

	/** Shows the fields of the chosen type. Without this script they all show, and the page keeps those of the type. */
	function arrange() {
		Array.prototype.forEach.call(document.querySelectorAll('#bryxfr_sitemenu_edit dl[data-types]'), function (field) {
			var serves = field.getAttribute('data-types').split(' ').indexOf(type.value) !== -1;

			field.hidden = !serves || (field.hasAttribute('data-bar') && parent.value !== '0');
		});

		label.required = type.value === 'address' || type.value === 'title';
		label.placeholder = type.value === 'page' ? page.options[page.selectedIndex].text : '';
	}

	/** Offers the icon of the chosen page, unless another one was typed. */
	function offerIcon() {
		if (type.value === 'page' && (icon.value === '' || icon.value === offered)) {
			offered = page.options[page.selectedIndex].getAttribute('data-icon');
			icon.value = offered;
			show();
		}
	}

	type.addEventListener('change', function () {
		arrange();
		offerIcon();
	});

	page.addEventListener('change', function () {
		arrange();
		offerIcon();
	});

	parent.addEventListener('change', arrange);

	icon.addEventListener('input', function () {
		clearTimeout(timer);
		timer = setTimeout(show, 200);
	});

	arrange();
})();
