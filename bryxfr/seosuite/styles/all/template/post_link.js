/**
 * SEO Suite: links to a message copied some time ago.
 *
 * The readable address of a message holds the topic and the page it was on (/t12p20-title#p45). Once messages placed
 * before it have been deleted, moved or approved, it is on another page, or in another topic once its own has been split
 * or merged: the board tells where it is.
 */
(function () {
	'use strict';

	var link = document.getElementById('bryxfr-seosuite-post');
	var hash = window.location.hash;

	if (!link || !window.fetch || !/^#p[1-9][0-9]*$/.test(hash) || document.getElementById(hash.slice(1))) {
		return;
	}

	window.fetch(link.getAttribute('data-url') + hash.slice(2), { method: 'HEAD', cache: 'no-store' }).then(function (response) {
		// A late answer does not take away the page where a reply is being written
		var writing = Array.prototype.some.call(document.querySelectorAll('textarea'), function (field) {
			return field.value !== field.defaultValue;
		});

		// The board sends to the page of a message that can be read. Otherwise the reader stays on this page: message
		// deleted, hidden from him, or in a forum that asks for a password or a login
		if (!writing && response.ok && response.redirected && response.url !== window.location.href.split('#')[0]) {
			window.location.replace(response.url + hash);
		}
	}).catch(function () {});
})();
