/**
 * Theme Editor: assistant of the workshop. Each answer is a change of the settings like any other: it shows at once
 * in the preview, is saved in the draft and can be undone.
 */
(function () {
	'use strict';

	/**
	 * Takes what the workshop shares: its elements, its settings and its preview.
	 */
	window.bryxfrThemeAssistant = function (workshop) {
		var one = workshop.one;
		var each = workshop.each;
		var section = one('[data-assistant]');
		var questions = Array.prototype.slice.call(section.querySelectorAll('[data-question]'));
		var next = one('[data-next]', section);
		var own = one('[data-own] input', section);
		var current = 0;

		/** Shows a question, or the end after the last one, with the page of the board that suits it. */
		function go(number) {
			current = number;
			section.setAttribute('data-page-shown', questions[current].getAttribute('data-question'));
			questions.forEach(function (question, i) {
				question.hidden = i !== current;
			});
			one('[data-step]', section).textContent = questions[current].getAttribute('data-number');
			one('[data-previous]', section).disabled = !current;
			next.hidden = current === questions.length - 1;
			next.textContent = next.getAttribute(current === questions.length - 2 ? 'data-last' : 'data-next');
			draw();
		}

		/** Goes to another question, and tells it to the screen readers. */
		function move(step) {
			go(current + step);
			workshop.show(section.getAttribute('data-page-shown'));
			one('h3', questions[current]).focus({ preventScroll: true });
			section.parentNode.scrollTop = 0;
		}

		/** Points out the answers that are those of the theme. */
		function draw() {
			var preset = false;

			each('[data-choice]', function (button) {
				var values = JSON.parse(button.getAttribute('data-choice'));
				var same = Object.keys(values).every(function (key) {
					return workshop.value(key) === values[key];
				});

				button.setAttribute('aria-pressed', same ? 'true' : 'false');
				preset = preset || (same && Boolean(values.main));
			}, section);

			own.value = workshop.value('main');
			own.parentNode.classList.toggle('is-chosen', !preset && workshop.linked());
			one('[data-end-publish]', section).disabled = one('[data-publish]').disabled;
		}

		each('[data-choice]', function (button) {
			button.addEventListener('click', function () {
				workshop.take(JSON.parse(button.getAttribute('data-choice')), '');
			});
		}, section);
		own.addEventListener('input', function () {
			workshop.take({ main: own.value }, 'assistant');
		});
		one('[data-previous]', section).addEventListener('click', move.bind(null, -1));
		next.addEventListener('click', move.bind(null, 1));
		one('[data-end-publish]', section).addEventListener('click', function () {
			one('[data-publish]').click();
		});
		one('[data-end-details]', section).addEventListener('click', function () {
			go(0);
			workshop.open('');
			one('[data-zones] button:not([data-open="assistant"])').focus();
		});
		go(0);

		return {
			draw: draw
		};
	};
})();
