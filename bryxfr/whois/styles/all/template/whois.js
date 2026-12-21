/**
 * Whois. An extension for the phpBB Forum Software package.
 *
 * Sends the Whois links of phpBB (action=whois) to the lookup page of the extension, and copies the summary of a
 * lookup.
 */
(function () {
	'use strict';

	var settings = document.getElementById('bryxfr-whois-links');

	function isIp(value) {
		if (/^[0-9]{1,3}(?:\.[0-9]{1,3}){3}$/.test(value)) {
			return value.split('.').every(function (part) {
				return Number(part) <= 255;
			});
		}

		if (value.indexOf(':') !== -1 && /^[0-9a-f:.]+$/i.test(value)) {
			try {
				return !!new URL('http://[' + value + ']/').hostname;
			} catch (error) {
				return false;
			}
		}

		return false;
	}

	if (settings) {
		var base = new URL(settings.getAttribute('data-url'), window.location.href);

		document.querySelectorAll('a[href*="action=whois"]').forEach(function (link) {
			try {
				var url = new URL(link.href, window.location.href);
				var ip = url.searchParams.get('user_ip') || url.searchParams.get('ip') || '';

				if (url.origin !== window.location.origin || url.searchParams.get('action') !== 'whois' || !isIp(ip)) {
					return;
				}

				var target = new URL(base.href);
				target.searchParams.set('q', ip);
				link.href = target.href;
				link.removeAttribute('onclick');
			} catch (error) {
				// Links that cannot be read keep their behaviour.
			}
		});
	}

	var button = document.getElementById('bryxfr-whois-copy');
	var source = document.getElementById('bryxfr-whois-text');
	var status = document.getElementById('bryxfr-whois-copy-status');

	if (!button || !source || !status || !navigator.clipboard) {
		return;
	}

	button.hidden = false;
	button.addEventListener('click', function () {
		navigator.clipboard.writeText(source.value.trim()).then(function () {
			status.textContent = status.getAttribute('data-copied');
		}).catch(function () {
			status.textContent = '';
			source.select();
		});
	});
}());
