/**
 * Theme Editor: published versions of a theme and publication at a date, in the workshop.
 */
(function () {
	'use strict';

	var NAMES_MAX = 4;

	/**
	 * Takes what the workshop shares: its elements, its exchanges with the server and its preview.
	 */
	window.bryxfrThemeHistory = function (workshop) {
		var one = workshop.one;
		var make = workshop.make;
		var phrase = workshop.phrase;
		var versions = [];
		var chosen = 0;

		/** Number of the last request: the list may be opened again before the first answer */
		var asked = 0;

		/** Names of the changes: the first ones, and how many others there are. */
		function names(changes) {
			var list = changes.slice(0, NAMES_MAX).map(workshop.label).join(', ');
			var others = changes.length - NAMES_MAX;

			return others > 0 ? list + phrase(others > 1 ? 'others_many' : 'others_one', others) : list;
		}

		/** Asks for the versions each time the list is opened: another administrator may have published. */
		function load() {
			var list = one('[data-versions]');
			var number = ++asked;

			chosen = 0;
			versions = [];
			list.textContent = '';
			refuse('');

			workshop.send('versions', {}).then(function (answer) {
				if (number !== asked) {
					return;
				}
				workshop.learn(answer.pictures);
				versions = answer.versions;
				versions.forEach(function (version, i) {
					list.appendChild(row(version, i));
				});
			}, function (error) {
				refuse(error.message);
			});
		}

		function refuse(text) {
			var box = one('[data-history] [data-refused]');
			box.textContent = text;
			box.hidden = !text;
		}

		function row(version, i) {
			var element = make('li', '');
			var button = make('button', 'bryxfr-workshop-version');
			var note = make('span', 'bryxfr-workshop-note');
			var changes = version.changes.length ? names(version.changes) : workshop.phrases.version_first;

			button.type = 'button';
			button.setAttribute('aria-pressed', 'false');
			button.setAttribute('data-version', version.id);
			button.appendChild(workshop.swatches(version.settings));
			button.appendChild(make('strong', '', version.date));
			if (!i) {
				note.appendChild(make('span', 'bryxfr-workshop-badge', workshop.phrases.version_now));
				note.appendChild(document.createTextNode(' '));
			}
			note.appendChild(document.createTextNode(version.user ? phrase('version_by', version.user) + changes : changes));
			button.appendChild(note);
			button.addEventListener('click', function () {
				choose(chosen === version.id ? 0 : version.id);
			});

			element.appendChild(button);
			if (i) {
				element.appendChild(actions(version, i));
			}
			return element;
		}

		/** What is offered for a version that is no longer the published one. */
		function actions(version, i) {
			var box = make('div', 'bryxfr-workshop-revert');
			var button = make('button', 'bryxfr-workshop-main', workshop.phrases.revert);
			var code = codeSince(i);

			box.hidden = true;
			if (code.length) {
				box.appendChild(make('p', '', phrase(code[0].locked ? 'revert_locked' : 'revert_code', names(code))));
			}
			button.type = 'button';
			workshop.confirmed(button, workshop.phrases.revert_confirm, function () {
				button.disabled = true;
				revert(version.id).then(function () {
					button.disabled = false;
				});
			});
			box.appendChild(button);
			return box;
		}

		/** Style sheets, scripts and templates that changed after a version: the preview does not show them. */
		function codeSince(position) {
			var found = {};

			versions.slice(0, position).forEach(function (version) {
				version.changes.forEach(function (change) {
					if (change.kind) {
						found[change.resource + ' ' + change.name] = change;
					}
				});
			});
			return Object.keys(found).map(function (key) {
				return found[key];
			});
		}

		/** Shows a version in the preview, or the draft again. */
		function choose(id) {
			var settings = null;

			chosen = id;
			versions.forEach(function (version) {
				var button = one('[data-version="' + version.id + '"]');
				var pressed = version.id === id;

				if (button) {
					button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
					if (button.nextElementSibling) {
						button.nextElementSibling.hidden = !pressed;
					}
				}
				settings = pressed ? version.settings : settings;
			});
			workshop.view(settings);
		}

		function revert(id) {
			refuse('');

			return workshop.act('revert', { id: id }, one('[data-history]')).then(function (done) {
				if (done) {
					choose(0);
					workshop.renew();
					load();
					one('[data-history] [data-close]').focus();
				}
			});
		}

		/** Planned publication, in the dialog of the publication. */
		function drawPlan(count) {
			var planned = workshop.work().planned;
			var box = one('[data-planned]');

			if (!box) {
				return;
			}

			box.hidden = !planned;
			if (planned) {
				one('strong', box).textContent = phrase('planned_for', planned.date);
				one('[data-planned-changes]', box).textContent = names(planned.changes);
				one('[data-planned-note]', box).textContent = [
					planned.user ? phrase('planned_by', planned.user) : '',
					planned.locked ? workshop.phrases.planned_locked : (count ? workshop.phrases.planned_replaced : '')
				].join(' ');
				one('[data-unplan]', box).hidden = planned.locked;
			}

			one('[data-plan-open]').hidden = !count || Boolean(planned && planned.locked);
			fold(!one('[data-plan-open]').hidden && !one('[data-plan]').hidden);
		}

		/** Shows or hides the date, whose button is then the main one of the dialog. */
		function fold(open) {
			one('[data-plan]').hidden = !open;
			one('[data-plan-open]').setAttribute('aria-expanded', open ? 'true' : 'false');
			one('[data-publish-now]').classList.toggle('bryxfr-workshop-main', !open);
			one('[data-publish-note]').hidden = open || one('[data-publish-now]').hidden;
		}

		function plan() {
			var button = one('[data-plan-now]');

			button.disabled = true;
			workshop.act('plan', { date: one('[data-plan-date]').value }).then(function (done) {
				button.disabled = false;
				if (done) {
					fold(false);
					one('[data-dialog]').close();
				}
			});
		}

		function bind() {
			if (!one('[data-planned]')) {
				return;
			}

			one('[data-plan-open]').addEventListener('click', function () {
				var planned = workshop.work().planned;

				fold(one('[data-plan]').hidden);
				if (!one('[data-plan]').hidden) {
					one('[data-plan-date]').value = one('[data-plan-date]').value || (planned ? planned.value : '');
					one('[data-plan-date]').focus();
				}
			});
			one('[data-plan-now]').addEventListener('click', plan);
			workshop.confirmed(one('[data-unplan]'), workshop.phrases.unplan_confirm, function () {
				workshop.act('unplan', {}).then(function (done) {
					if (done) {
						workshop.afterCancel();
					}
				});
			});
		}

		bind();

		return {
			load: load,
			choose: choose,
			drawPlan: drawPlan
		};
	};
})();
