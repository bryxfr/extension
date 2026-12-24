/**
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * Asks the board to write the waiting answer, then opens it. The scheduled task of the board does it when this page is
 * closed or has no script.
 */
(function () {
	'use strict';

	/** Time between two requests, in milliseconds */
	var WAIT = 4000;

	/** Requests sent before the page stops waiting */
	var MAX_REQUESTS = 45;

	var panel = document.getElementById('bryxfr-aiassistant-state');

	if (!panel || !panel.getAttribute('data-url') || !window.fetch || !window.FormData) {
		return;
	}

	var text = panel.querySelector('.bryxfr-aiassistant-text');
	var link = panel.querySelector('.bryxfr-aiassistant-link');
	var requests = 0;

	function show(message) {
		panel.classList.remove('is-waiting');
		text.textContent = message;
	}

	/** Whether the member has started another message on the page. */
	function isWriting() {
		return Array.prototype.some.call(document.querySelectorAll('textarea[name="message"]'), function (field) {
			return field.value.trim() !== '' && field.value !== field.defaultValue;
		});
	}

	function open(url) {
		if (!url && panel.hasAttribute('data-reload')) {
			window.location.reload();
			return;
		}

		if (!url) {
			// The assistant read the topic and has nothing to add.
			panel.hidden = true;
			return;
		}

		if (link) {
			// Also there for the member who comes back to this page with the browser.
			show(panel.getAttribute('data-ready'));
			link.href = url;
			link.hidden = false;
		}

		// Only the member who waits for the answer is taken to it.
		if (!link || (panel.hasAttribute('data-own') && !isWriting())) {
			// The page that waits must not come back with the Back button: it would ask, and leave, again.
			window.location.replace(url);
		}
	}

	function wait() {
		if (requests < MAX_REQUESTS) {
			window.setTimeout(ask, WAIT);
		} else {
			show(panel.getAttribute('data-late'));
		}
	}

	function receive(answer) {
		if (answer.state === 'running') {
			wait();
		} else if (answer.state === 'done') {
			open(answer.url);
		} else if (answer.state === 'failed' && panel.hasAttribute('data-reload')) {
			// The page of the administrator says why.
			window.location.reload();
		} else {
			show(answer.message || panel.getAttribute('data-late'));
		}
	}

	function ask() {
		var form = new FormData();

		form.append('hash', panel.getAttribute('data-hash'));
		requests++;

		window.fetch(panel.getAttribute('data-url'), {
			method: 'POST',
			body: form,
			credentials: 'same-origin',
			headers: {'X-Requested-With': 'XMLHttpRequest'}
		}).then(function (response) {
			return response.json();
		}).then(receive).catch(wait);
	}

	ask();
}());
