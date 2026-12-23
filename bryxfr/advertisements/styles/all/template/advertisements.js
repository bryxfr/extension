/**
 * Advertisements: AdSense units shown only once the visitor agreed, image views counted.
 *
 * Before any agreement, only the consent message of Google (its TCF consent manager) is loaded. The AdSense script
 * comes once the visitor agreed to storage on the device (purpose 1) for Google (vendor 755), or when the visitor
 * is not concerned by the GDPR. When the agreement is taken back, no new advertisement is asked for. Each unit has
 * a fixed place, so the page does not move; units below the top of the page are asked for when they come near the
 * screen.
 *
 * When the browser refuses a script of Google or the image of an advertisement, its place is hidden and the event
 * "bryxfr-support" is sent to the page, for the message of support.js. A slow, cut or failing connection and a missing
 * file are not refusals: the file is asked for once more before anything is decided.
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

	/** Milliseconds before a file that failed is asked for once more */
	var RETRY = 2500;

	/** Whether the visitor is leaving the page, which cuts its requests */
	var leaving = false;

	/**
	 * Tells whether the browser refuses a file that did not load. A refused request fails at once whatever its answer
	 * would be, while a server error or a missing file is an answer.
	 *
	 * @param {string} url
	 * @param {Function} refused
	 * @param {Function} answered
	 * @return {void}
	 */
	function askAgain(url, refused, answered) {
		window.setTimeout(function() {
			if (!window.fetch || navigator.onLine === false) {
				return;
			}

			// With the session of the visitor, like the image itself: phpBB opens a new one for a request without cookies.
			fetch(url, { mode: 'no-cors', credentials: 'same-origin', cache: 'no-store' }).then(answered, function() {
				if (!leaving && navigator.onLine !== false) {
					refused();
				}
			});
		}, RETRY);
	}

	/**
	 * Hides the place of a blocked advertisement, without leaving a gap in the page.
	 *
	 * @param {Element} block
	 * @return {void}
	 */
	function hide(block) {
		(block.closest('.bryxfr-ads-row') || block).classList.add('bryxfr-ads-blocked');
	}

	/**
	 * Tells the page that advertisements are blocked.
	 *
	 * @return {void}
	 */
	function tellBlocked() {
		document.dispatchEvent(new CustomEvent('bryxfr-support'));
	}

	/**
	 * Looks for the image advertisements that the browser refuses to load, or hides inside a place that shows.
	 *
	 * @return {void}
	 */
	function watchImages() {
		Array.prototype.forEach.call(document.querySelectorAll('.bryxfr-ads-image'), function(image) {
			var block = image.closest('.bryxfr-ads');
			var asked = false;

			function blocked() {
				hide(block);
				tellBlocked();
			}

			function failed() {
				if (!asked) {
					asked = true;
					askAgain(image.currentSrc || image.src, blocked, function() {
						asked = false;
					});
				}
			}

			image.addEventListener('error', failed);

			// It may have failed before this script
			if (image.complete && !image.naturalWidth) {
				failed();
			}

			window.setTimeout(function() {
				if (block.getClientRects().length && !image.getClientRects().length) {
					blocked();
				}
			}, RETRY);
		});
	}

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
					fetch(entry.target.closest('.bryxfr-ads').getAttribute('data-view'), {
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
			var image = block.querySelector('.bryxfr-ads-image');

			// Until its image is there, a place only shows its label
			if (image.complete && image.naturalWidth) {
				observer.observe(image);
				return;
			}

			image.addEventListener('load', function() {
				observer.observe(image);
			}, { once: true });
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
		var stopped = false;
		var loaded = false;
		var listening = false;

		window.adsbygoogle = window.adsbygoogle || [];
		window.adsbygoogle.pauseAdRequests = 1;

		/** Gives up the units of the page: their places stay empty */
		function stop() {
			stopped = true;
			window.adsbygoogle.pauseAdRequests = 1;
			render();
		}

		/**
		 * Adds a script of Google to the page. After a failure it is tried once more, unless the browser refuses it.
		 *
		 * @param {string} url
		 * @param {boolean} anonymous Whether it is asked for without cookies
		 * @param {boolean} last Whether it already failed once
		 */
		function addScript(url, anonymous, last) {
			var script = document.createElement('script');
			script.async = true;
			script.src = url;

			if (anonymous) {
				script.crossOrigin = 'anonymous';
			}

			script.addEventListener('error', function() {
				if (last) {
					stop();
					return;
				}

				askAgain(url, function() {
					stop();
					blocks.forEach(hide);
					tellBlocked();
				}, function() {
					addScript(url, anonymous, true);
				});
			});

			document.head.appendChild(script);
		}

		/** Loads the AdSense script, once */
		function load() {
			if (!loaded) {
				loaded = true;
				addScript('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + encodeURIComponent(client), true, false);
			}
		}

		/** Loads the consent message of Google alone, without any advertising script */
		function consentManager() {
			if (typeof window.__tcfapi === 'function' || document.querySelector('script[src*="fundingchoicesmessages.google.com/i/"]')) {
				return;
			}

			addScript('https://fundingchoicesmessages.google.com/i/' + client.replace(/^ca-/, '') + '?ers=1', false, false);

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
				var shown = allowed && !stopped && unit.getAttribute('data-ad-status') !== 'unfilled';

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

			window.adsbygoogle.pauseAdRequests = (allowed && !stopped) ? 0 : 1;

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

	window.addEventListener('pagehide', function() {
		leaving = true;
	});

	countViews();
	watchImages();
	adsense();
})();
