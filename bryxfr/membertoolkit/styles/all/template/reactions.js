/*
 * Reactions: sends the reaction forms without leaving the page, keeps the focus on the button that was used,
 * announces the result to screen readers, loads "Who reacted?" when it is opened and keeps one panel open at a time.
 * Without JavaScript, the forms and links work as ordinary pages.
 */
(function() {
	'use strict';

	// Longest time between the two presses of a double click, in milliseconds
	var DOUBLE_CLICK = 500;

	var status = null;
	var lastPress = {};

	// Live region shared by all the bars, written after each change.
	function announce(text) {
		if (!status) {
			status = document.createElement('div');
			status.className = 'sr-only';
			status.setAttribute('role', 'status');
			status.setAttribute('aria-live', 'polite');
			document.body.appendChild(status);
		}

		// Emptied first, so that the same message is read again.
		status.textContent = '';
		window.setTimeout(function() {
			status.textContent = text || '';
		}, 50);
	}

	function showError(data) {
		var title = (data && data.MESSAGE_TITLE) ? data.MESSAGE_TITLE : '';
		var text = (data && data.MESSAGE_TEXT) ? data.MESSAGE_TEXT : '';

		if (window.phpbb && typeof window.phpbb.alert === 'function' && text) {
			window.phpbb.alert(title, text);
		}
	}

	// Closes the open panels, except one.
	function closePanels(except) {
		var open = document.querySelectorAll('.bryxfr-mtk-reactions details[open]');

		for (var i = 0; i < open.length; i++) {
			if (open[i] !== except) {
				open[i].removeAttribute('open');
			}
		}
	}

	// Button of the new bar matching the one that had the focus (same reaction, same place).
	function focusTarget(bar, focused) {
		if (!focused) {
			return null;
		}

		var type = focused.getAttribute('data-type') || (focused.parentNode && focused.parentNode.getAttribute('data-type'));
		var inPicker = !!focused.closest('.bryxfr-mtk-reactions-picker');
		var target = null;

		if (type) {
			target = inPicker ? bar.querySelector('.bryxfr-mtk-reactions-choice[data-type="' + type + '"]') : bar.querySelector('li[data-type="' + type + '"] button');
		}

		return target || bar.querySelector('.bryxfr-mtk-reactions-picker summary') || bar.querySelector('button');
	}

	function replaceBar(bar, html, focused) {
		var holder = document.createElement('div');
		holder.innerHTML = html.trim();

		var fresh = holder.firstElementChild;

		if (!fresh) {
			bar.parentNode.removeChild(bar);
			return;
		}

		bar.parentNode.replaceChild(fresh, bar);

		var target = focusTarget(fresh, focused);
		if (target) {
			// The picker stays open when the change was made from it.
			if (focused && focused.closest('.bryxfr-mtk-reactions-picker')) {
				var picker = fresh.querySelector('.bryxfr-mtk-reactions-picker');
				if (picker) {
					picker.setAttribute('open', '');
				}
			}
			target.focus();
		}
	}

	document.addEventListener('submit', function(event) {
		var form = event.target;

		if (!form.classList || !form.classList.contains('bryxfr-mtk-reactions-form') || !window.fetch || !window.FormData) {
			return;
		}

		var bar = form.closest('.bryxfr-mtk-reactions');
		var submitter = event.submitter || document.activeElement;

		if (bar.classList.contains('bryxfr-mtk-reactions-busy')) {
			// Second press before the answer: neither sent again nor sent as an ordinary page.
			event.preventDefault();
			return;
		}

		if (!submitter || submitter.name !== 'type') {
			return;
		}

		event.preventDefault();

		if (form.action === lastPress.action && Date.now() - lastPress.time < DOUBLE_CLICK) {
			// End of a double click, after a quick answer: it would withdraw the reaction, or press the button that
			// has taken the place of the first one.
			return;
		}
		lastPress = { action: form.action, time: Date.now() };

		var data = new FormData(form);
		data.append('type', submitter.value);
		bar.classList.add('bryxfr-mtk-reactions-busy');

		var answered = false;

		fetch(form.action, {
			method: 'POST',
			body: data,
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function(response) {
			answered = true;

			return response.json().then(function(json) {
				return { ok: response.ok, data: json };
			});
		}).then(function(result) {
			if (!result.ok || typeof result.data.html !== 'string') {
				bar.classList.remove('bryxfr-mtk-reactions-busy');
				showError(result.data);
				return;
			}

			// The member may be writing elsewhere since: the focus then stays where it is.
			var active = document.activeElement;

			replaceBar(bar, result.data.html, (!active || active === document.body || bar.contains(active)) ? submitter : null);
			announce(result.data.message);
		}).catch(function() {
			if (answered) {
				// Unreadable answer: the reaction may be saved, the page is reloaded rather than sent again.
				window.location.reload();
				return;
			}

			// Server not reached: the topic stays on the screen, with the message that phpBB gives for its own requests.
			var words = document.getElementById('darkenwrapper');

			bar.classList.remove('bryxfr-mtk-reactions-busy');
			showError(words && {
				MESSAGE_TITLE: words.getAttribute('data-ajax-error-title'),
				MESSAGE_TEXT: words.getAttribute('data-ajax-error-text')
			});
		});
	});

	// "Who reacted?" is loaded at its first opening (toggle does not bubble: capture).
	document.addEventListener('toggle', function(event) {
		var details = event.target;

		if (!details.classList || !details.open) {
			return;
		}

		if (details.closest('.bryxfr-mtk-reactions')) {
			closePanels(details);
		}

		if (!details.classList.contains('bryxfr-mtk-reactions-who') || details.getAttribute('data-loaded') || !window.fetch) {
			return;
		}

		var panel = details.querySelector('.bryxfr-mtk-reactions-who-panel');
		var link = panel.innerHTML;

		details.setAttribute('data-loaded', '1');
		panel.setAttribute('aria-busy', 'true');
		panel.textContent = details.getAttribute('data-loading') || '';

		fetch(details.getAttribute('data-url'), {
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function(response) {
			if (!response.ok) {
				throw new Error(String(response.status));
			}

			return response.json();
		}).then(function(json) {
			panel.innerHTML = json.html;
			panel.removeAttribute('aria-busy');
		}).catch(function() {
			// The full list stays reachable as a page, and the next opening asks again.
			panel.innerHTML = link;
			panel.removeAttribute('aria-busy');
			details.removeAttribute('data-loaded');
		});
	}, true);

	// A click elsewhere in the page closes the panels.
	document.addEventListener('click', function(event) {
		if (!event.target.closest || !event.target.closest('.bryxfr-mtk-reactions details')) {
			closePanels(null);
		}
	});

	document.addEventListener('keydown', function(event) {
		if (event.key !== 'Escape') {
			return;
		}

		var open = document.querySelector('.bryxfr-mtk-reactions details[open]');
		if (open) {
			open.removeAttribute('open');
			open.querySelector('summary').focus();
		}
	});
})();
