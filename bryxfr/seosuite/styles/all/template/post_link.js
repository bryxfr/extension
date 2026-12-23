/**
 * SEO Suite: links to a message copied some time ago.
 *
 * The readable address of a message holds the page it was on (/t12p20-title#p45). Once messages placed before it have
 * been deleted, moved or approved, it is on another page: the board tells which one.
 */
(function () {
	'use strict';

	var link = document.getElementById('bryxfr-seosuite-post');
	var hash = window.location.hash;

	if (!link || !window.fetch || !/^#p[1-9][0-9]*$/.test(hash) || document.getElementById(hash.slice(1))) {
		return;
	}

	window.fetch(link.getAttribute('data-url') + hash.slice(2), { method: 'HEAD', cache: 'no-store' }).then(function (response) {
		// The reader stays on this page when the message has been deleted or is hidden from him
		if (response.ok && response.url !== window.location.href.split('#')[0]) {
			window.location.replace(response.url + hash);
		}
	}).catch(function () {});
})();
