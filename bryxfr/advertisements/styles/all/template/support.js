/**
 * Advertisements: message to the visitors whose browser blocks the advertisements.
 *
 * The test stays in the browser: nothing about its result is sent, and only the closing of the message is kept, for a
 * week. The page stays usable in every case. Two signs show the message:
 *	- a sample named like common advertisements is hidden, while the same sample with a neutral name is not. Only when
 *	  the board uses AdSense: blockers leave the images of the board alone;
 *	- advertisements.js tells that a script of Google or an image was refused.
 */
(function() {
	'use strict';

	var place = document.getElementById('bryxfr-support');
	var message = document.getElementById('bryxfr-support-message');

	if (!place || !message || !message.content) {
		return;
	}

	/** Names found in the common lists of the blockers. The names well known to be samples are not in them */
	var SAMPLE = 'ad-slot ad--banner ad--leaderboard Ads-slot google-ads sponsored-ad';

	/** Milliseconds after which the sample is looked at: blockers need some time to hide it */
	var DELAYS = [100, 400, 1000, 2500];

	/** Time the closed message stays away */
	var WEEK = 7 * 24 * 3600 * 1000;

	/** Entry of the browser storage that holds the time of the closing */
	var CLOSED_KEY = 'bryxfr_ads_notice';

	var preview = place.hasAttribute('data-preview');
	var shown = false;

	/**
	 * Whether the message was closed in the last week. An older closing is deleted.
	 *
	 * @return {boolean}
	 */
	function isClosed() {
		try {
			var time = window.localStorage.getItem(CLOSED_KEY);
			var age = Date.now() - Number(time);

			if (time !== null && age >= 0 && age < WEEK) {
				return true;
			}

			window.localStorage.removeItem(CLOSED_KEY);
		} catch (e) {
			// No storage: the message shows on each page
		}

		return false;
	}

	/**
	 * Closes the message for a week. The keyboard goes on from the place of the message.
	 *
	 * @return {void}
	 */
	function close() {
		place.textContent = '';
		place.focus({ preventScroll: true });

		if (preview) {
			return;
		}

		try {
			window.localStorage.setItem(CLOSED_KEY, String(Date.now()));
		} catch (e) {
			// No storage: the message comes back on the next page
		}
	}

	/**
	 * Shows the message, once per page, unless it was closed in the last week.
	 *
	 * @return {void}
	 */
	function show() {
		if (shown || (!preview && isClosed())) {
			return;
		}

		shown = true;
		place.appendChild(document.importNode(message.content, true));
		place.querySelector('.bryxfr-support-close').addEventListener('click', close);
	}

	/**
	 * Adds a sample to the page, out of sight.
	 *
	 * @param {string} names
	 * @return {Element}
	 */
	function addSample(names) {
		var sample = document.createElement('div');

		sample.className = names;
		sample.textContent = '\u00a0';
		sample.setAttribute('aria-hidden', 'true');
		sample.style.cssText = 'position: absolute; top: -9999px; width: 10px; height: 10px; pointer-events: none;';
		document.body.appendChild(sample);

		return sample;
	}

	/**
	 * Whether a sample takes some room in the page.
	 *
	 * @param {Element} sample
	 * @return {boolean}
	 */
	function isVisible(sample) {
		return sample.isConnected && sample.offsetHeight > 0 && window.getComputedStyle(sample).visibility !== 'hidden';
	}

	/**
	 * Hides the places of the AdSense units that show nothing.
	 *
	 * @return {void}
	 */
	function hidePlaces() {
		Array.prototype.forEach.call(document.querySelectorAll('.bryxfr-ads-adsense'), function(block) {
			if (!block.querySelector('[data-ad-status="filled"]')) {
				(block.closest('.bryxfr-ads-row') || block).classList.add('bryxfr-ads-blocked');
			}
		});
	}

	/**
	 * Compares a sample of advertisement with a neutral one, several times.
	 *
	 * @return {void}
	 */
	function test() {
		var sample = addSample(SAMPLE);
		var neutral = addSample('bryxfr-support-sample');

		function look(turn) {
			var blocked = isVisible(neutral) && !isVisible(sample);

			if (!blocked && turn < DELAYS.length - 1) {
				window.setTimeout(look, DELAYS[turn + 1] - DELAYS[turn], turn + 1);
				return;
			}

			[sample, neutral].forEach(function(element) {
				if (element.parentNode) {
					element.parentNode.removeChild(element);
				}
			});

			if (blocked) {
				hidePlaces();
				show();
			}
		}

		window.setTimeout(look, DELAYS[0], 0);
	}

	if (preview) {
		show();
		return;
	}

	document.addEventListener('bryxfr-support', show);

	if (place.hasAttribute('data-adsense')) {
		test();
	}
})();
