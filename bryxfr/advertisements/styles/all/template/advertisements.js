/* Advertisements: loads Google AdSense once for the units of the page, and shows the optional notice when it is blocked. */
(function() {
	'use strict';

	var config = document.getElementById('bryxfr-ads-config');
	var units = document.querySelectorAll('ins.bryxfr-ads-unit');
	var storageKey = 'bryxfr_ads_notice';
	var week = 7 * 24 * 3600 * 1000;

	if (!config || !units.length) {
		return;
	}

	function showNotice() {
		var notice = document.getElementById('bryxfr-ads-notice');

		if (!notice || config.getAttribute('data-adblock') !== '1') {
			return;
		}

		try {
			if (Date.now() - Number(window.localStorage.getItem(storageKey) || 0) < week) {
				return;
			}
		} catch (e) {}

		notice.hidden = false;
		notice.querySelector('.bryxfr-ads-close').addEventListener('click', function() {
			notice.hidden = true;

			try {
				window.localStorage.setItem(storageKey, String(Date.now()));
			} catch (e) {}
		});
	}

	var script = document.createElement('script');
	script.async = true;
	script.crossOrigin = 'anonymous';
	script.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + encodeURIComponent(config.getAttribute('data-client'));
	script.onerror = showNotice;
	document.head.appendChild(script);

	window.adsbygoogle = window.adsbygoogle || [];
	for (var i = 0; i < units.length; i++) {
		window.adsbygoogle.push({});
	}
})();
