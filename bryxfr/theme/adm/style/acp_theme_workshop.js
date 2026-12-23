/**
 * Theme Editor: workshop. The settings of a theme beside the board, saved in the draft as they change, and one
 * list of everything that waits to be published.
 */
(function () {
	'use strict';

	var SAVE_DELAY = 700;
	var SAME_CHANGE = 900;
	var UNDO_MAX = 100;
	var WIDTHS = { desktop: 1000, tablet: 820, phone: 390 };

	var root = document.getElementById('bryxfr-theme-workshop');
	var live = window.bryxfrThemeLive;

	if (!root || !live) {
		return;
	}

	var catalogue = JSON.parse(root.getAttribute('data-catalogue'));
	var phrases = JSON.parse(root.getAttribute('data-phrases'));

	/** State of the theme on the server, and the settings on the screen: only those that are chosen. */
	var work = JSON.parse(root.getAttribute('data-work'));
	var settings = copy(work.settings);
	var backup = 'bryxfr-theme-' + root.getAttribute('data-theme');

	function copy(data) {
		return JSON.parse(JSON.stringify(data));
	}

	function one(selector, parent) {
		return (parent || root).querySelector(selector);
	}

	function each(selector, callback, parent) {
		Array.prototype.forEach.call((parent || root).querySelectorAll(selector), callback);
	}

	function phrase(name, value) {
		return String(phrases[name]).replace('%s', value);
	}

	/** Colour arithmetic, as in catalogue.php. */
	var colour = {
		rgb: function (hex) {
			var value = parseInt(hex.slice(1), 16);
			return [value >> 16 & 255, value >> 8 & 255, value & 255];
		},

		mix: function (first, second, weight) {
			var a = colour.rgb(first);
			var b = colour.rgb(second);
			return '#' + a.map(function (channel, i) {
				var value = Math.round(channel + (b[i] - channel) * weight).toString(16);
				return value.length < 2 ? '0' + value : value;
			}).join('');
		},

		luminance: function (hex) {
			var weights = [0.2126, 0.7152, 0.0722];
			return colour.rgb(hex).reduce(function (sum, channel, i) {
				channel /= 255;
				return sum + weights[i] * (channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
			}, 0);
		},

		contrast: function (first, second) {
			var a = colour.luminance(first);
			var b = colour.luminance(second);
			return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
		},

		/** White or very dark grey, whichever reads best on the background. */
		readable: function (background) {
			return colour.contrast('#ffffff', background) >= colour.contrast('#1f2937', background) ? '#ffffff' : '#1f2937';
		},

		/** Background darkened, only as much as needed, when neither white nor dark grey reads on it. */
		readableBackground: function (background) {
			while (colour.contrast(colour.readable(background), background) < catalogue.contrast_min) {
				background = colour.mix(background, '#000000', 0.04);
			}
			return background;
		},

		/** Text made darker or lighter, only as much as needed to read on all the backgrounds. */
		readableOn: function (text, backgrounds) {
			var target = colour.readable(backgrounds[0]) === '#ffffff' ? '#ffffff' : '#000000';

			function reads(background) {
				return colour.contrast(text, background) >= catalogue.contrast_min;
			}

			for (var step = 0; step < 20 && !backgrounds.every(reads); step++) {
				text = colour.mix(text, target, 0.1);
			}
			return text;
		},

		/** Colour made by a recipe of catalogue.php. */
		cook: function (recipe, colours) {
			function value(name) {
				return name.charAt(0) === '#' ? name : colours[name];
			}

			var backgrounds = (recipe.reads_on || []).map(value);
			if (!recipe.from) {
				return colour.readable(backgrounds[0]);
			}

			var made = value(recipe.from);
			if (recipe['with']) {
				made = colour.mix(made, value(recipe['with']), recipe.weight);
			}
			if (recipe.carries_text) {
				made = colour.readableBackground(made);
			}
			return backgrounds.length ? colour.readableOn(made, backgrounds) : made;
		},

		/** Colour typed by hand as #rrggbb, or an empty string. */
		parse: function (text) {
			var value = text.trim().toLowerCase().replace(/^#/, '');
			if (/^[0-9a-f]{3}$/.test(value)) {
				value = value.replace(/./g, '$&$&');
			}
			return /^[0-9a-f]{6}$/.test(value) ? '#' + value : '';
		}
	};

	function linked(chosen) {
		return Boolean(chosen.main || chosen.accent);
	}

	/** Settings with their automatic colours, as catalogue::complete(). */
	function complete(chosen) {
		var full = copy(chosen);

		if (linked(chosen)) {
			full.main = full.main || catalogue.sources.main.original;
			full.accent = full.accent || colour.readableOn(colour.mix(full.main, '#000000', 0.25), ['#ffffff']);
			catalogue.recipes.forEach(function (key) {
				full[key] = full[key] || colour.cook(catalogue.colours[key].recipe, full);
			});
		}

		return full;
	}

	/** Colour shown for a setting: chosen, automatic or the one of prosilver. */
	function shown(key, full) {
		return full[key] || (catalogue.sources[key] || catalogue.colours[key]).original;
	}

	/** Colours chosen by hand. */
	function byHand(chosen) {
		return catalogue.recipes.filter(function (key) {
			return chosen[key];
		});
	}

	/** Rules of the settings, as builder::settings_css(). */
	function rules(full) {
		var variables = '';
		var css = '';

		Object.keys(catalogue.colours).forEach(function (key) {
			if (full[key]) {
				variables += catalogue.colours[key].variable + ': ' + full[key] + ';';
				css += catalogue.colours[key].rules + '\n';
			}
		});

		if (full.font) {
			css += catalogue.font_rules.replace('%s', catalogue.fonts[full.font].stack) + '\n';
		}

		Object.keys(catalogue.measures).forEach(function (key) {
			if (full[key] !== undefined) {
				css += catalogue.measures[key].rules.replace(/%1\$d/g, full[key]).replace(/%%/g, '%') + '\n';
			}
		});

		return (variables ? ':root { ' + variables + ' }\n' : '') + css;
	}

	/** Texts that do not read on their background. */
	function unreadable(full) {
		return Object.keys(catalogue.colours).filter(function (key) {
			var on = catalogue.colours[key].on;
			return on && colour.contrast(shown(key, full), shown(on, full)) < catalogue.contrast_min;
		});
	}

	/** Settings that are not the published ones, in the order of the catalogue. */
	function changedKeys() {
		var order = Object.keys(catalogue.sources).concat(Object.keys(catalogue.colours), 'font', Object.keys(catalogue.measures));
		return order.filter(function (key) {
			return settings[key] !== work.published[key];
		});
	}

	/** What the user may publish. */
	function publishable() {
		return work.waiting.filter(function (element) {
			return !element.locked;
		});
	}

	/** Undo and redo: the settings before each change. A slider or a colour being moved is a single change. */
	var steps = { past: [], future: [], key: '', time: 0 };

	function change(key, edit) {
		var before = JSON.stringify(settings);
		var now = Date.now();

		edit(settings);
		if (JSON.stringify(settings) === before) {
			return;
		}

		if (!key || key !== steps.key || now - steps.time > SAME_CHANGE) {
			steps.past.push(before);
			steps.past = steps.past.slice(-UNDO_MAX);
		}
		steps.future = [];
		steps.key = key;
		steps.time = now;
		changed();
	}

	function set(key, value) {
		change(key, function (chosen) {
			if (value === '' || value === null) {
				delete chosen[key];
			} else {
				chosen[key] = value;
			}
		});
	}

	function travel(from, to) {
		if (from.length) {
			to.push(JSON.stringify(settings));
			settings = JSON.parse(from.pop());
			steps.key = '';
			changed();
		}
	}

	function changed() {
		saving.dirty = true;
		saving.done = false;
		window.clearTimeout(saving.timer);
		saving.timer = window.setTimeout(save, SAVE_DELAY);
		draw();
	}

	/** Exchanges with the server, one after the other. */
	var saving = { queue: Promise.resolve(), timer: 0, dirty: false, busy: false, done: false, stale: false, failed: false };

	function send(operation, fields) {
		var body = new URLSearchParams();

		body.append('operation', operation);
		body.append('hash', root.getAttribute('data-hash'));
		Object.keys(fields).forEach(function (key) {
			body.append(key, fields[key]);
		});

		return window.fetch(root.getAttribute('data-action'), {
			method: 'POST',
			body: body,
			credentials: 'same-origin',
			keepalive: true
		}).then(function (response) {
			return response.json().catch(function () {
				// A page instead of an answer: the login form of the administration
				throw { message: phrases.expired, expired: true };
			});
		}, function () {
			throw { message: phrases.offline };
		}).then(function (answer) {
			if (!answer.work) {
				throw { message: answer.error, stale: Boolean(answer.stale), refused: true };
			}
			work = answer.work;
		});
	}

	/** Saves the settings in the draft. Resolved with true once nothing waits any more. */
	function save() {
		window.clearTimeout(saving.timer);

		saving.queue = saving.queue.then(function () {
			var fields = { version: work.version };

			if (!saving.dirty || saving.stale) {
				return !saving.stale;
			}

			Object.keys(settings).forEach(function (key) {
				fields['settings[' + key + ']'] = settings[key];
			});
			saving.dirty = false;
			saving.busy = true;
			status();

			return send('save', fields).then(function () {
				saving.busy = false;
				message('');
				draw();
				return true;
			}, function (error) {
				saving.busy = false;
				saving.dirty = true;
				failed(error);
				return false;
			});
		});

		return saving.queue;
	}

	/** Tells that nothing was saved. The settings are kept in the browser, to be saved after a new login. */
	function failed(error) {
		saving.stale = Boolean(error.stale);

		if (error.expired) {
			try {
				window.sessionStorage.setItem(backup, JSON.stringify({ version: work.version, settings: settings }));
			} catch (e) {
				// Without this storage, only the page keeps the settings
			}
		}

		message(error.message, error.expired ? 'login' : (error.stale ? 'reload' : 'retry'));
		draw();
	}

	function restore() {
		var kept = null;

		try {
			kept = JSON.parse(window.sessionStorage.getItem(backup));
			window.sessionStorage.removeItem(backup);
		} catch (e) {
			return;
		}

		if (kept && kept.version === work.version) {
			change('', function () {
				settings = kept.settings;
			});
		}
	}

	function message(text, action) {
		var box = one('[data-message]');
		var button = one('button', box);

		saving.failed = text !== '';
		box.hidden = !saving.failed;
		one('p', box).textContent = text;
		if (action) {
			button.textContent = phrases[action];
			button.onclick = function () {
				if (action === 'retry') {
					save();
				} else {
					saving.dirty = false;
					window.location.reload();
				}
			};
		}
	}

	/** Shows the settings in the controls, in the preview and in the list of the changes. */
	function draw() {
		var full = complete(settings);
		var hard = unreadable(full);

		live.css('colours', rules(full));

		each('[data-colour]', function (row) {
			var key = row.getAttribute('data-colour');
			var value = shown(key, full);
			var text = one('input[type="text"]', row);
			var reset = one('[data-reset]', row);
			var warning = one('[data-contrast]', row);

			one('input[type="color"]', row).value = value;
			if (text !== document.activeElement) {
				text.value = value;
			}
			one('[data-note]', row).textContent = note(key);
			reset.hidden = !settings[key];
			reset.textContent = linked(settings) && key !== 'main' ? phrases.automatic : phrases.original;
			warning.hidden = hard.indexOf(key) === -1;
			warning.textContent = warning.hidden ? '' : phrase('unreadable', colour.contrast(value, shown(catalogue.colours[key].on, full)).toFixed(1).replace('.', phrases.decimal));
		});

		each('[data-measure]', function (row) {
			var key = row.getAttribute('data-measure');
			var chosen = settings[key] !== undefined;

			one('input', row).value = chosen ? settings[key] : catalogue.measures[key].original;
			one('output', row).textContent = measure(key, settings[key]);
			one('[data-reset]', row).hidden = !chosen;
		});

		one('#bryxfr-font').value = settings.font || '';

		drawPresets();
		drawHand();
		status();

		one('[data-undo]').disabled = !steps.past.length;
		one('[data-redo]').disabled = !steps.future.length;

		if (one('[data-dialog]').open) {
			drawChanges();
		}
	}

	function note(key) {
		if (settings[key]) {
			return catalogue.sources[key] ? '' : phrases.by_hand;
		}
		if (!linked(settings)) {
			return phrases.from_prosilver;
		}
		if (key === 'accent') {
			return phrases.from_main;
		}

		var from = key === 'main' ? '' : catalogue.colours[key].recipe.from;
		return phrases['from_' + from] || phrases.from_others;
	}

	function measure(key, value) {
		var field = catalogue.measures[key];
		return phrase(field.unit === '%' ? 'percent' : 'pixels', value === undefined ? field.original : value);
	}

	function drawPresets() {
		var hand = byHand(settings).length;

		each('[data-preset]', function (button) {
			var preset = catalogue.presets[button.getAttribute('data-preset')];
			var same = preset.main ? !hand && settings.main === preset.main && settings.accent === preset.accent : !Object.keys(settings).length;

			button.setAttribute('aria-pressed', same ? 'true' : 'false');
		});
	}

	/** Colours chosen by hand, that do not follow the main colour. */
	function drawHand() {
		var box = one('[data-hand]');
		var hand = linked(settings) ? byHand(settings).length : 0;

		box.hidden = !hand;
		one('span', box).textContent = hand ? phrase(hand > 1 ? 'hand_many' : 'hand_one', hand) : '';
	}

	function status() {
		var count = changedKeys().length + publishable().length;
		var button = one('[data-publish]');
		var state = count ? 'draft' : (saving.done ? 'done' : 'published');

		if (saving.failed) {
			state = 'unsaved';
		} else if (saving.dirty || saving.busy) {
			state = 'saving';
		}

		one('[data-status]').textContent = phrases[state];
		one('[data-status]').setAttribute('data-state', state);
		button.textContent = count ? phrase('publish_count', count) : phrases.publish;
		button.disabled = !count;
	}

	/** List of the changes, each with its former and new value and a button to cancel it. */
	function drawChanges() {
		var list = one('[data-changes]');
		var keys = changedKeys();
		var count = keys.length + publishable().length;
		var now = complete(settings);
		var before = complete(work.published);
		var hard = unreadable(now);

		list.textContent = '';
		keys.forEach(function (key) {
			list.appendChild(settingChange(key, before, now));
		});
		work.waiting.forEach(function (element) {
			list.appendChild(elementChange(element));
		});

		one('[data-count]').textContent = phrase(count > 1 ? 'changes_many' : 'changes_one', count);
		one('[data-publish-now]').disabled = !count;
		one('[data-discard]').hidden = !count;

		var warning = one('[data-unreadable]');
		warning.hidden = !hard.length;
		warning.textContent = hard.length ? phrase('unreadable_list', hard.map(function (key) {
			return catalogue.colours[key].label;
		}).join(', ')) : '';
	}

	function make(tag, className, text) {
		var element = document.createElement(tag);
		element.className = className;
		element.textContent = text || '';
		return element;
	}

	function swatch(value) {
		var element = make('span', 'bryxfr-workshop-dot');
		element.style.backgroundColor = value;
		element.title = value;
		return element;
	}

	function changeRow(label, detail, button) {
		var row = make('li', '');
		var text = make('div', '');

		text.appendChild(make('strong', '', label));
		text.appendChild(detail);
		row.appendChild(text);
		if (button) {
			row.appendChild(button);
		}
		return row;
	}

	function settingChange(key, before, now) {
		var detail = make('span', 'bryxfr-workshop-values');
		var field = catalogue.sources[key] || catalogue.colours[key] || catalogue.measures[key];
		var cancel = make('button', 'bryxfr-workshop-link', phrases.cancel);

		if (field && !catalogue.measures[key]) {
			detail.appendChild(swatch(shown(key, before)));
			detail.appendChild(document.createTextNode(phrases.becomes));
			detail.appendChild(swatch(shown(key, now)));
			detail.appendChild(document.createTextNode(settings[key] || note(key)));
		} else if (field) {
			detail.textContent = measure(key, work.published[key]) + phrases.becomes + measure(key, settings[key]);
		} else {
			detail.textContent = fontName(work.published.font) + phrases.becomes + fontName(settings.font);
		}

		cancel.type = 'button';
		cancel.addEventListener('click', function () {
			set(key, work.published[key] === undefined ? null : work.published[key]);
			afterCancel();
		});

		return changeRow(field ? field.label : phrases.font, detail, cancel);
	}

	function fontName(key) {
		return key ? catalogue.fonts[key].label : phrases.font_original;
	}

	/** Image or file: its former version cannot be brought back by "undo", so the cancellation asks twice. */
	function elementChange(element) {
		var cancel = null;

		if (!element.locked) {
			cancel = make('button', 'bryxfr-workshop-link', phrases.cancel);
			cancel.type = 'button';
			confirmed(cancel, phrases.cancel_confirm, function () {
				act('discard', { resource: element.resource, name: element.name }).then(function (done) {
					if (done) {
						reload();
						afterCancel();
					}
				});
			});
		}

		return changeRow(element.label, make('span', 'bryxfr-workshop-values', element.kind + (element.locked ? phrases.locked : '')), cancel);
	}

	/** After a cancellation, the list stays open as long as there is something in it. */
	function afterCancel() {
		if (!changedKeys().length && !work.waiting.length) {
			one('[data-dialog]').close();
		} else {
			one('[data-dialog-close]').focus();
		}
	}

	/** Button that asks for a second press. */
	function confirmed(button, question, action) {
		var text = button.textContent;

		button.addEventListener('click', function () {
			if (button.textContent === question) {
				button.textContent = text;
				action();
			} else {
				button.textContent = question;
			}
		});
		button.addEventListener('blur', function () {
			button.textContent = text;
		});
	}

	/** Saves what waits, then does an operation on the whole theme. Resolved with true when it is done. */
	function act(operation, fields) {
		var refused = one('[data-refused]');

		refused.hidden = true;

		return save().then(function (saved) {
			if (!saved) {
				one('[data-dialog]').close();
				return false;
			}

			fields.stamp = work.stamp;
			return send(operation, fields).then(function () {
				draw();
				return true;
			}, function (error) {
				if (!error.refused || error.stale) {
					one('[data-dialog]').close();
					failed(error);
				} else {
					refused.textContent = error.message;
					refused.hidden = false;
				}
				return false;
			});
		});
	}

	function publish() {
		var button = one('[data-publish-now]');
		var others = work.waiting.length;

		button.disabled = true;
		act('publish', {}).then(function (done) {
			button.disabled = false;
			if (done) {
				saving.done = true;
				one('[data-dialog]').close();
				draw();
				if (others) {
					reload();
				}
			}
		});
	}

	function discard() {
		act('discard', {}).then(function (done) {
			if (done) {
				change('', function () {
					settings = copy(work.settings);
				});
				one('[data-dialog]').close();
				reload();
			}
		});
	}

	/** Preview: real pages of the board, in a frame as wide as the chosen screen. */
	var device = window.matchMedia('(max-width: 800px)').matches ? 'phone' : 'desktop';

	function reload() {
		var doc = live.document();
		if (doc) {
			doc.location.reload();
		}
	}

	function fit() {
		var stage = one('[data-stage]');
		var frame = one('#bryxfr-theme-live-frame');
		var width = device === 'desktop' ? Math.max(stage.clientWidth, WIDTHS.desktop) : WIDTHS[device];
		var scale = Math.min(1, stage.clientWidth / width);

		one('[data-screen]').style.width = Math.floor(width * scale) + 'px';
		frame.style.width = width + 'px';
		frame.style.height = Math.ceil(stage.clientHeight / scale) + 'px';
		frame.style.transform = scale < 1 ? 'scale(' + scale + ')' : '';

		each('[data-device]', function (button) {
			button.setAttribute('aria-pressed', button.getAttribute('data-device') === device ? 'true' : 'false');
		});
	}

	/** Page of the board shown in the frame: index, forum, topic, or an empty string for another one. */
	function page() {
		var doc = live.document();
		var name = doc ? doc.location.pathname.split('/').pop() : '';
		return { '': 'index', 'index.php': 'index', 'viewforum.php': 'forum', 'viewtopic.php': 'topic' }[name] || '';
	}

	function show(name) {
		var button = one('[data-page="' + name + '"]');
		var doc = live.document();

		if (button && doc && page() !== name) {
			doc.location.replace(button.getAttribute('data-url'));
		}
	}

	function drawPages() {
		var name = page();
		each('[data-page]', function (button) {
			button.setAttribute('aria-pressed', button.getAttribute('data-page') === name ? 'true' : 'false');
		});
	}

	/** Whether a link can be followed in the frame: a page of the board, without any action of the user on it. */
	function followed(link) {
		return link.origin === window.location.origin && !/\/adm\//.test(link.pathname) && !/[?&](hash|mode=(logout|delete_cookies))\b/.test(link.search);
	}

	var hint = 0;

	function tell(text) {
		var box = one('[data-hint]');

		box.textContent = text;
		window.clearTimeout(hint);
		hint = window.setTimeout(function () {
			box.textContent = box.getAttribute('data-text');
		}, 5000);
	}

	/** Each new page of the frame. */
	function watch() {
		var doc = live.document();

		drawPages();
		if (!doc) {
			return;
		}

		// The colours of the workshop are those of the day
		doc.documentElement.classList.remove('bryxfr-night');
		doc.documentElement.classList.add('bryxfr-day');

		doc.addEventListener('click', function (event) {
			var link = event.target.closest ? event.target.closest('a[href]') : null;
			if (link && /^https?:$/.test(link.protocol) && !followed(link)) {
				event.preventDefault();
				event.stopPropagation();
				tell(phrases.not_followed);
			}
		}, true);
	}

	/** Sections of the settings. */
	function open(zone, quiet) {
		each('[data-zone]', function (section) {
			section.hidden = section.getAttribute('data-zone') !== zone;
			if (!section.hidden) {
				show(section.getAttribute('data-page-shown'));
				if (!quiet) {
					one('[data-close]', section).focus();
				}
			}
		});
		one('[data-zones]').hidden = zone !== '';
		one('.bryxfr-workshop-panel').scrollTop = 0;
	}

	function bindControls() {
		each('[data-colour]', function (row) {
			var key = row.getAttribute('data-colour');
			var text = one('input[type="text"]', row);

			one('input[type="color"]', row).addEventListener('input', function (event) {
				set(key, event.target.value);
			});
			text.addEventListener('input', function () {
				if (colour.parse(text.value)) {
					set(key, colour.parse(text.value));
				}
			});
			text.addEventListener('blur', function () {
				if (!text.value.trim()) {
					set(key, '');
				}
				draw();
			});
			one('[data-reset]', row).addEventListener('click', function () {
				set(key, '');
				one('input[type="color"]', row).focus();
			});
		});

		each('[data-measure]', function (row) {
			var key = row.getAttribute('data-measure');
			var range = one('input', row);

			range.addEventListener('input', function () {
				var value = parseInt(range.value, 10);
				set(key, value === catalogue.measures[key].original ? '' : value);
			});
			one('[data-reset]', row).addEventListener('click', function () {
				set(key, '');
				range.focus();
			});
		});

		one('#bryxfr-font').addEventListener('change', function (event) {
			set('font', event.target.value);
		});

		each('[data-preset]', function (button) {
			button.addEventListener('click', function () {
				var preset = catalogue.presets[button.getAttribute('data-preset')];

				change('', function (chosen) {
					// "prosilver" also puts back the font, the sizes and the shapes
					(preset.main ? byHand(chosen) : Object.keys(chosen)).forEach(function (key) {
						delete chosen[key];
					});
					Object.keys(preset).forEach(function (key) {
						chosen[key] = preset[key];
					});
				});
			});
		});

		one('[data-hand] button').addEventListener('click', function () {
			change('', function (chosen) {
				byHand(chosen).forEach(function (key) {
					delete chosen[key];
				});
			});
			one('[data-colour="main"] input').focus();
		});

		one('[data-more]').addEventListener('click', function (event) {
			var button = event.target;
			var expanded = button.getAttribute('aria-expanded') !== 'true';
			var text = button.textContent;

			button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
			button.textContent = button.getAttribute('data-less');
			button.setAttribute('data-less', text);
		});
	}

	function bindBars() {
		var dialog = one('[data-dialog]');

		each('[data-open]', function (button) {
			button.addEventListener('click', function () {
				open(button.getAttribute('data-open'));
			});
		});
		each('[data-close]', function (button) {
			button.addEventListener('click', function () {
				var zone = button.closest('[data-zone]').getAttribute('data-zone');
				open('');
				one('[data-open="' + zone + '"]').focus();
			});
		});
		each('[data-device]', function (button) {
			button.addEventListener('click', function () {
				device = button.getAttribute('data-device');
				fit();
			});
		});
		each('[data-page]', function (button) {
			button.addEventListener('click', function () {
				show(button.getAttribute('data-page'));
			});
		});

		one('[data-handle]').addEventListener('click', function (event) {
			var closed = root.classList.toggle('bryxfr-workshop-folded');
			event.currentTarget.setAttribute('aria-expanded', closed ? 'false' : 'true');
		});
		one('[data-undo]').addEventListener('click', function () {
			travel(steps.past, steps.future);
		});
		one('[data-redo]').addEventListener('click', function () {
			travel(steps.future, steps.past);
		});
		one('[data-publish]').addEventListener('click', function () {
			one('[data-refused]').hidden = true;
			dialog.showModal();
			drawChanges();
		});
		one('[data-publish-now]').addEventListener('click', publish);
		confirmed(one('[data-discard]'), one('[data-discard]').getAttribute('data-confirm'), discard);

		document.addEventListener('keydown', function (event) {
			var key = event.key.toLowerCase();

			if ((event.ctrlKey || event.metaKey) && !event.altKey && (key === 'z' || key === 'y') && !dialog.open && !/^(text|search)$/.test(event.target.type || '')) {
				event.preventDefault();
				if (key === 'y' || event.shiftKey) {
					travel(steps.future, steps.past);
				} else {
					travel(steps.past, steps.future);
				}
			}
		});
	}

	/** Nothing is lost when the page is left. */
	function bindPage() {
		document.addEventListener('visibilitychange', function () {
			if (document.visibilityState === 'hidden' && saving.dirty) {
				save();
			}
		});
		window.addEventListener('beforeunload', function (event) {
			if (saving.dirty || saving.busy) {
				save();
				event.preventDefault();
				event.returnValue = '';
			}
		});
		window.addEventListener('resize', fit);
		if (window.ResizeObserver) {
			new window.ResizeObserver(fit).observe(one('[data-stage]'));
		}
	}

	function start() {
		// The saved settings of the page are replaced by those of the workshop
		live.hide('#bryxfr-theme-colours');
		live.css('workshop', '.bryxfr-theme-preview, .bryxfr-nightmode-switch { display: none !important; }');

		one('#bryxfr-theme-live-frame').addEventListener('load', watch);
		bindControls();
		bindBars();
		bindPage();
		fit();
		draw();
		watch();
		restore();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
