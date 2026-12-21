/* Reactions: adds, changes or removes a reaction without leaving the page. */
(function() {
	'use strict';

	function showError(data) {
		var title = (data && data.MESSAGE_TITLE) ? data.MESSAGE_TITLE : '';
		var text = (data && data.MESSAGE_TEXT) ? data.MESSAGE_TEXT : '';

		if (window.phpbb && typeof window.phpbb.alert === 'function' && text) {
			window.phpbb.alert(title, text);
		}
	}

	document.addEventListener('click', function(event) {
		var link = event.target.closest ? event.target.closest('.bryxfr-reactions a[data-bryxfr-reaction]') : null;

		if (!link || !window.fetch) {
			return;
		}

		var bar = link.closest('.bryxfr-reactions');

		event.preventDefault();
		bar.classList.add('bryxfr-reactions-busy');

		fetch(link.href, {
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function(response) {
			return response.json().then(function(data) {
				return { ok: response.ok, data: data };
			});
		}).then(function(result) {
			if (!result.ok || typeof result.data.html !== 'string') {
				bar.classList.remove('bryxfr-reactions-busy');
				showError(result.data);
				return;
			}

			var holder = document.createElement('div');
			holder.innerHTML = result.data.html.trim();

			var fresh = holder.firstElementChild;
			if (fresh) {
				bar.parentNode.replaceChild(fresh, bar);
			} else {
				bar.parentNode.removeChild(bar);
			}
		}).catch(function() {
			window.location.href = link.href;
		});
	});

	document.addEventListener('keydown', function(event) {
		if (event.key !== 'Escape') {
			return;
		}

		var open = document.querySelectorAll('.bryxfr-reactions-picker[open]');
		for (var i = 0; i < open.length; i++) {
			open[i].removeAttribute('open');
		}
	});
})();
