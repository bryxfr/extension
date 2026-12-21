/**
 * Advertisements: AdSense units shown only once the visitor agreed, image views counted.
 *
 * Before any agreement, only the consent message of Google (its TCF consent manager) is loaded. The AdSense script
 * comes once the visitor agreed to storage on the device (purpose 1) for Google (vendor 755), or when the visitor
 * is not concerned by the GDPR. When the agreement is taken back, no new advertisement is asked for. Each unit has
 * a fixed place, so the page does not move; units below the top of the page are asked for when they come near the
 * screen. When the AdSense script is blocked, the optional notice asks to allow advertisements.
 *
 * When the board counts them, a view of an image advertisement is sent once half of it was on screen, without
 * cookie: nothing about the visitor is sent.
 */
(function() {
	'use strict';

	var config = document.getElementById('bryxfr-ads-config');

	if (!config) {
		return;
	}

	/** Google, in the list of vendors of the TCF */
	var GOOGLE = 755;

	/** Days the closed notice stays away */
	var WEEK = 7 * 24 * 3600 * 1000;

	var NOTICE_KEY = 'bryxfr_ads_notice';

	/**
	 * Sends the view of each image advertisement once half of it was on screen.
	 *
	 * @return {void}
	 */
	function countViews() {
		var blocks = document.querySelectorAll('.bryxfr-ads[data-view]');

		if (!blocks.length || !window.fetch || !window.IntersectionObserver) {
			return;
		}

		var observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (!entry.isIntersecting) {
					return;
				}

				observer.unobserve(entry.target);

				try {
					fetch(entry.target.getAttribute('data-view'), {
						method: 'POST',
						credentials: 'omit',
						cache: 'no-store',
						keepalive: true
					}).catch(function() {});
				} catch (e) {
					// Not sent: the view is not counted
				}
			});
		}, { threshold: 0.5 });

		Array.prototype.forEach.call(blocks, function(block) {
			observer.observe(block);
		});
	}

	/**
	 * Shows the notice asking to allow advertisements, unless it was closed in the last week.
	 *
	 * @return {void}
	 */
	function showNotice() {
		var notice = document.getElementById('bryxfr-ads-notice');

		if (!notice || config.getAttribute('data-adblock') !== '1') {
			return;
		}

		try {
			if (Date.now() - Number(window.localStorage.getItem(NOTICE_KEY) || 0) < WEEK) {
				return;
			}
		} catch (e) {
			// No storage: the notice shows
		}

		notice.hidden = false;
		notice.querySelector('.bryxfr-ads-close').addEventListener('click', function() {
			notice.hidden = true;

			try {
				window.localStorage.setItem(NOTICE_KEY, String(Date.now()));
			} catch (e) {
				// No storage: the notice comes back on the next page
			}
		});
	}

	/**
	 * AdSense units of the page, asked for once the visitor agreed.
	 *
	 * @return {void}
	 */
	function adsense() {
		var client = config.getAttribute('data-client') || '';
		var blocks = Array.prototype.slice.call(document.querySelectorAll('.bryxfr-ads-adsense'));

		if (!/^ca-pub-\d{16}$/.test(client) || !blocks.length) {
			return;
		}

		// Another script of the page already handles AdSense: it keeps its own requests and consent
		if (document.querySelector('script[src*="pagead2.googlesyndication.com/pagead/js/adsbygoogle.js"]')) {
			return;
		}

		var allowed = false;
		var blocked = false;
		var loaded = false;
		var listening = false;

		window.adsbygoogle = window.adsbygoogle || [];
		window.adsbygoogle.pauseAdRequests = 1;

		/** Loads the AdSense script, once */
		function load() {
			if (loaded) {
				return;
			}

			loaded = true;

			var script = document.createElement('script');
			script.async = true;
			script.crossOrigin = 'anonymous';
			script.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + encodeURIComponent(client);
			script.addEventListener('error', function() {
				blocked = true;
				window.adsbygoogle.pauseAdRequests = 1;
				render();
				showNotice();
			});
			document.head.appendChild(script);
		}

		/** Loads the consent message of Google alone, without any advertising script */
		function consentManager() {
			if (typeof window.__tcfapi === 'function' || document.querySelector('script[src*="fundingchoicesmessages.google.com/i/"]')) {
				return;
			}

			var script = document.createElement('script');
			script.async = true;
			script.src = 'https://fundingchoicesmessages.google.com/i/' + client.replace(/^ca-/, '') + '?ers=1';
			document.head.appendChild(script);

			// Hidden frame the consent message of Google looks for
			var frame = document.createElement('iframe');
			frame.name = 'googlefcPresent';
			frame.title = '';
			frame.tabIndex = -1;
			frame.hidden = true;
			frame.setAttribute('aria-hidden', 'true');
			document.body.appendChild(frame);
		}

		/** Shows the units the visitor may see, and asks Google for those near the screen */
		function render() {
			blocks.forEach(function(block) {
				var unit = block.querySelector('.bryxfr-ads-unit');
				var shown = allowed && !blocked && unit.getAttribute('data-ad-status') !== 'unfilled';

				block.classList.toggle('bryxfr-ads-shown', shown);

				if (!shown || unit.hasAttribute('data-requested') || unit.getBoundingClientRect().width <= 0) {
					return;
				}

				if (!block.classList.contains('bryxfr-ads-top') && !unit.hasAttribute('data-near')) {
					return;
				}

				unit.setAttribute('data-requested', '1');
				unit.classList.add('adsbygoogle');

				try {
					window.adsbygoogle.push({});
				} catch (e) {
					block.classList.remove('bryxfr-ads-shown');
				}
			});
		}

		/**
		 * Reads the choice of the visitor in the TCF data of the consent manager.
		 *
		 * @param {Object} data
		 * @param {boolean} success
		 */
		function consent(data, success) {
			var ready = success === true && data && data.cmpStatus === 'loaded';
			var done = ready && (data.eventStatus === 'tcloaded' || data.eventStatus === 'useractioncomplete');
			var restrictions = data && data.publisher && data.publisher.restrictions;
			var restricted = restrictions && restrictions[1] && restrictions[1][GOOGLE] === 0;

			allowed = !!(ready && (data.gdprApplies === false || (data.gdprApplies === true && done && !restricted
				&& data.tcString && data.purpose && data.purpose.consents && data.purpose.consents[1] === true
				&& data.vendor && data.vendor.consents && data.vendor.consents[GOOGLE] === true)));

			window.adsbygoogle.pauseAdRequests = (allowed && !blocked) ? 0 : 1;

			if (allowed) {
				load();
			}

			render();
		}

		/** Follows the choice of the visitor, once the consent manager is there */
		function listen() {
			if (listening || typeof window.__tcfapi !== 'function') {
				return;
			}

			listening = true;

			try {
				window.__tcfapi('addEventListener', 2, consent);
			} catch (e) {
				consent(null, false);
			}
		}

		window.googlefc = window.googlefc || {};
		window.googlefc.callbackQueue = window.googlefc.callbackQueue || [];
		window.googlefc.callbackQueue.push({ CONSENT_API_READY: listen });

		consentManager();
		listen();

		// Units below the top of the page are asked for 300 pixels before they reach the screen
		var units = blocks.map(function(block) {
			return block.querySelector('.bryxfr-ads-unit');
		});

		if (window.IntersectionObserver) {
			var near = new IntersectionObserver(function(entries) {
				entries.forEach(function(entry) {
					if (entry.isIntersecting) {
						entry.target.setAttribute('data-near', '1');
						near.unobserve(entry.target);
						render();
					}
				});
			}, { rootMargin: '300px 0px' });

			units.forEach(function(unit) {
				near.observe(unit);
			});
		} else {
			units.forEach(function(unit) {
				unit.setAttribute('data-near', '1');
			});
		}

		// Google tells when a unit stays empty: its place is then hidden
		if (window.MutationObserver) {
			var status = new MutationObserver(render);

			units.forEach(function(unit) {
				status.observe(unit, { attributes: true, attributeFilter: ['data-ad-status'] });
			});
		}

		window.addEventListener('resize', render);
	}

	countViews();
	adsense();
})();
