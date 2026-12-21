/**
 * Theme Editor: keeps the preview of the drafts from page to page, on the links of the board.
 */
(function () {
	'use strict';

	var meta = document.querySelector('meta[name="bryxfr-theme-preview"]');
	if (!meta) {
		return;
	}

	var parameter = 'bryxfr_theme_preview';
	var theme = meta.getAttribute('content');

	function keep(link) {
		var url;
		try {
			url = new URL(link.href, window.location.href);
		} catch (e) {
			return;
		}

		if (url.origin !== window.location.origin || /\/adm\//.test(url.pathname) || url.searchParams.has(parameter)) {
			return;
		}

		url.searchParams.set(parameter, theme);
		link.href = url.toString();
	}

	document.addEventListener('click', function (event) {
		var link = event.target.closest ? event.target.closest('a[href]') : null;
		if (link) {
			keep(link);
		}
	}, true);
})();
