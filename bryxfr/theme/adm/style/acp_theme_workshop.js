/**
 * Theme Editor: workshop. The settings, the images and the code of a theme beside the board, saved in the draft as
 * they change, and one list of everything that waits to be published.
 */
(function () {
	'use strict';

	var SAVE_DELAY = 700;
	var SAME_CHANGE = 900;
	var UNDO_MAX = 100;
	var AROUND_MAX = 4;
	var KEEPALIVE_MAX = 60000;
	var FROZEN_AFTER = 1500;
	var DOUBLE_PRESS = 600;
	var WIDTHS = { desktop: 1000, tablet: 820, phone: 390 };

	var root = document.getElementById('bryxfr-theme-workshop');
	var live = window.bryxfrThemeLive;

	if (!root || !live) {
		return;
	}

	var catalogue = JSON.parse(root.getAttribute('data-catalogue'));
	var phrases = JSON.parse(root.getAttribute('data-phrases'));

	/** State of the theme on the server, and the settings on the screen: only those that are chosen, images included. */
	var work = JSON.parse(root.getAttribute('data-work'));
	var settings = copy(work.settings);

	/** Address and size of each image known, by the name of its file, and the image of the theme each address is for. */
	var pictures = copy(work.pictures);
	var owners = {};

	/** Settings of the former version shown by the preview, or null for those of the screen. */
	var viewed = null;
	var backup = 'bryxfr-theme-' + root.getAttribute('data-theme');
	var loading = 'bryxfr-theme-loading-' + root.getAttribute('data-theme');

	function copy(data) {
		return JSON.parse(JSON.stringify(data));
	}

	function one(selector, parent) {
		return (parent || root).querySelector(selector);
	}

	function each(selector, callback, parent) {
		Array.prototype.forEach.call((parent || root).querySelectorAll(selector), callback);
	}

	/** Style sheets, scripts and templates; nothing to do without them, until the cache is purged after an update. */
	var code = {
		draw: function () {},
		drop: function () {
			return function () {};
		},
		follow: function () {},
		forget: function () {},
		isOpen: function () {
			return false;
		},
		keep: function () {
			return [];
		},
		leave: function () {},
		refresh: function () {},
		save: function () {
			return Promise.resolve();
		},
		stopped: function () {
			return '';
		},
		waits: function () {
			return false;
		},
		watch: function () {}
	};

	function phrase(name, value) {
		return String(phrases[name]).replace('%s', value);
	}

	/** Assistant: nothing to draw without it, until the cache is purged after an update. */
	var assistant = {
		draw: function () {}
	};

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

	/** Images of the settings: their names in the theme. */
	function images(chosen) {
		return Object.keys(chosen).filter(function (key) {
			return Boolean(catalogue.images[key]);
		});
	}

	function pictureUrl(name, chosen) {
		return chosen[name] ? pictures[chosen[name]].url : catalogue.images[name].original;
	}

	/** Rules of the images, as builder::images_css(). */
	function imageRules(chosen) {
		var css = images(chosen).map(function (name) {
			return catalogue.images[name].rules.split('%url%').join(pictureUrl(name, chosen).replace(/["\\]/g, '\\$&'));
		}).join('');
		var logo = pictures[chosen[catalogue.logo.image]];

		if (logo && logo.width) {
			var height = Math.min(logo.height, catalogue.logo.max_height);
			css += catalogue.logo.rule.replace('%width%', Math.round(logo.width * height / logo.height)).replace('%height%', height);
		}
		return css;
	}

	/** Shows the images in the img tags of the preview, whose addresses are those of the last saved draft. */
	function replaceImages() {
		var doc = live.document();
		var look = viewed || settings;

		[work.settings, work.published, settings, look].forEach(function (chosen) {
			images(chosen).forEach(function (name) {
				owners[new URL(pictureUrl(name, chosen), window.location.href).pathname] = name;
			});
		});

		each('img[src]', function (img) {
			var path = new URL(img.src).pathname;
			var name = owners[path] || Object.keys(catalogue.images).filter(function (name) {
				return catalogue.images[name].original && path.slice(-(name.length + 7)) === '/theme/' + name;
			})[0];

			if (name) {
				var url = new URL(pictureUrl(name, look), window.location.href).href;
				if (img.src !== url) {
					img.src = url;
				}
			}
		}, doc || document.createElement('div'));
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
		var order = Object.keys(catalogue.sources).concat(Object.keys(catalogue.colours), 'font', Object.keys(catalogue.measures), Object.keys(catalogue.images));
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

	/** Takes the values of a design or of an answer of the assistant. A design also puts the other colours back to automatic. */
	function take(values, key) {
		change(key, function (chosen) {
			if (values.main) {
				byHand(chosen).concat('accent').forEach(function (name) {
					delete chosen[name];
				});
			}

			Object.keys(values).forEach(function (name) {
				if (catalogue.measures[name] && values[name] === catalogue.measures[name].original) {
					delete chosen[name];
				} else {
					chosen[name] = values[name];
				}
			});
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
		later(SAVE_DELAY);
		if (viewed) {
			versions.choose(0);
		}
		draw();
	}

	/** Exchanges with the server, one after the other. */
	var saving = { queue: Promise.resolve(), timer: 0, dirty: false, busy: false, done: false, stale: false, failed: false };

	/** Saves after a short time without any other change. */
	function later(delay) {
		saving.done = false;
		window.clearTimeout(saving.timer);
		saving.timer = window.setTimeout(save, delay);
		status();
	}

	/** Resolved with the answer of the server. */
	function send(operation, fields) {
		var body = new FormData();
		var size = 0;

		body.append('operation', operation);
		body.append('hash', root.getAttribute('data-hash'));
		Object.keys(fields).forEach(function (key) {
			body.append(key, fields[key]);
			size += String(fields[key]).length;
		});

		return window.fetch(root.getAttribute('data-action'), {
			method: 'POST',
			body: body,
			credentials: 'same-origin',
			// So that the last changes are saved while the page is left; browsers refuse it for much text
			keepalive: (operation === 'save' || operation === 'write') && size < KEEPALIVE_MAX
		}).then(function (response) {
			return response.text().then(function (text) {
				return readAnswer(text, response.status);
			});
		}, function () {
			throw { message: phrases.offline, lost: true };
		}).then(function (answer) {
			if (answer.error) {
				throw { message: answer.error, stale: Boolean(answer.stale), refused: true };
			}
			if (answer.work) {
				work = answer.work;
				Object.assign(pictures, work.pictures);
				code.draw();
			}
			return answer;
		});
	}

	/** Answer of the workshop. A page instead of it tells what stopped the request. */
	function readAnswer(text, status) {
		try {
			return JSON.parse(text);
		} catch (e) {
			if (status >= 500) {
				throw { message: phrases.offline, lost: true };
			}
			// The firewall of a host can refuse some code; the pages of phpBB are those of an ended session
			if (status >= 400 && text.indexOf('id="phpbb"') === -1) {
				throw { message: phrase('blocked', status) };
			}
			throw { message: phrases.expired, expired: true };
		}
	}

	/** Exchange about the code: the settings on the screen must still be those of the server. */
	function sendCode(operation, fields) {
		var before = work.version;

		return send(operation, fields).then(function (answer) {
			if (answer.work && work.version !== before) {
				failed({ message: phrases.changed, stale: true });
			}
			return answer;
		});
	}

	/** Saves the settings, then the code, in the draft. Resolved with true once nothing waits any more. */
	function save() {
		window.clearTimeout(saving.timer);

		saving.queue = saving.queue.then(function () {
			if (saving.stale || !(saving.dirty || code.waits())) {
				return !saving.stale;
			}

			var saved = (saving.dirty ? saveSettings() : Promise.resolve()).then(code.save).then(function () {
				if (!saving.stale) {
					message('');
				}
				draw();
				return !saving.stale;
			}, function (error) {
				failed(error);
				return false;
			});

			status();
			return saved;
		});

		return saving.queue;
	}

	function saveSettings() {
		var fields = { version: work.version };

		Object.keys(settings).forEach(function (key) {
			fields[(catalogue.images[key] ? 'images[' : 'settings[') + key + ']'] = settings[key];
		});
		saving.dirty = false;
		saving.busy = true;

		return send('save', fields).then(function () {
			saving.busy = false;
		}, function (error) {
			saving.busy = false;
			saving.dirty = true;
			throw error;
		});
	}

	/** Tells that nothing was saved. The changes are kept in the browser, to be saved after a new login. */
	function failed(error) {
		saving.stale = Boolean(error.stale);

		if (error.expired) {
			try {
				window.sessionStorage.setItem(backup, JSON.stringify({ version: work.version, settings: settings, pictures: pictures, files: code.keep() }));
			} catch (e) {
				// Without this storage, only the page keeps the changes
			}
		}

		message(error.message, error.expired ? 'login' : (error.stale ? 'reload' : 'retry'));
		draw();

		// The board does not answer: tried again on its own
		if (error.lost) {
			window.clearTimeout(saving.timer);
			saving.timer = window.setTimeout(again, 10000);
		}
	}

	/** Tries again; nothing waits when only the opening of a file, or an operation on the whole theme, had failed. */
	function again() {
		if (saving.dirty || code.waits()) {
			save();
		} else {
			message('');
			status();
		}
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
			Object.assign(pictures, kept.pictures);
			change('', function () {
				settings = kept.settings;
			});
		}
		if (kept && kept.files && kept.files.length) {
			code.restore(kept.files);
		}
	}

	function message(text, action) {
		var box = one('[data-message]');
		var button = one('button', box);

		saving.failed = text !== '';
		box.hidden = !saving.failed;
		// The same message is not read again by screen readers
		if (one('p', box).textContent !== text) {
			one('p', box).textContent = text;
		}
		if (action && button.textContent !== phrases[action]) {
			button.textContent = phrases[action];
		}
		if (action) {
			button.onclick = function () {
				if (action === 'retry') {
					again();
				} else {
					saving.dirty = false;
					code.forget();
					window.location.reload();
				}
			};
		}
	}

	/** Shows the settings, or a former version, in the preview. */
	function drawPreview() {
		live.css('colours', rules(complete(viewed || settings)));
		live.css('images', imageRules(viewed || settings));
		replaceImages();
	}

	/** Shows the settings of a former version in the preview, without any change to those of the screen. */
	function view(version) {
		if (viewed !== version) {
			viewed = version;
			drawPreview();
			tell('');
		}
	}

	/** Shows the settings in the controls, in the preview and in the list of the changes. */
	function draw() {
		var full = complete(settings);
		var hard = unreadable(full);

		drawPreview();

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

		drawImages();
		drawPresets();
		drawHand();
		status();

		drawSteps();

		if (one('[data-dialog]').open) {
			drawChanges();
		}
	}

	/** The open file has its own steps, which only its editor knows. */
	function drawSteps() {
		one('[data-undo]').disabled = !steps.past.length && !code.isOpen();
		one('[data-redo]').disabled = !steps.future.length && !code.isOpen();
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

	function drawImages() {
		each('[data-image]', function (row) {
			var name = row.getAttribute('data-image');
			var url = pictureUrl(name, settings);
			var picture = one('img', row);

			picture.hidden = !url;
			if (url && picture.getAttribute('src') !== url) {
				picture.src = url;
			}
			row.classList.toggle('is-chosen', Boolean(settings[name]));
			if (one('[data-note]', row)) {
				one('[data-note]', row).textContent = imageNote(name, settings);
			}
		});

		each('[data-originals]', function (button) {
			button.hidden = !iconsOf(button.getAttribute('data-originals')).some(function (name) {
				return settings[name];
			});
		});
	}

	function imageNote(name, chosen) {
		if (chosen[name]) {
			return phrases.image_chosen;
		}
		return catalogue.images[name].original ? phrases.image_original : phrases.image_none;
	}

	/** Images of a group, by their names. */
	function iconsOf(group) {
		return Object.keys(catalogue.images).filter(function (name) {
			return catalogue.images[name].group === group;
		});
	}

	function drawPresets() {
		var hand = byHand(settings).length;
		var original = Object.keys(settings).length === images(settings).length;

		each('[data-preset]', function (button) {
			var preset = catalogue.presets[button.getAttribute('data-preset')];
			var same = preset.main ? !hand && settings.main === preset.main && settings.accent === preset.accent : original;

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
		var state = work.planned ? 'planned' : (count ? 'draft' : (saving.done ? 'done' : 'published'));

		if (saving.failed) {
			state = 'unsaved';
		} else if (saving.dirty || saving.busy || code.waits()) {
			state = 'saving';
		}

		one('[data-status]').textContent = state === 'planned' ? phrase(state, work.planned.date) : phrases[state];
		one('[data-status]').title = one('[data-status]').textContent;
		one('[data-status]').setAttribute('data-state', state);
		button.textContent = count ? phrase('publish_count', count) : phrases.publish;
		button.disabled = !count && !work.planned;
		assistant.draw();
	}

	/** List of the changes, each with its former and new value and a button to cancel it. */
	function drawChanges() {
		var list = one('[data-changes]');
		var keys = changedKeys();
		var count = keys.length + publishable().length;
		var now = complete(settings);
		var before = complete(work.published);
		var hard = keys.length ? unreadable(now) : [];

		// The list is made again: the button that had the focus gives it to the one that takes its place
		var place = Array.prototype.indexOf.call(list.querySelectorAll('button'), document.activeElement);

		list.textContent = '';
		keys.forEach(function (key) {
			list.appendChild(settingChange(key, before, now));
		});
		work.waiting.forEach(function (element) {
			list.appendChild(elementChange(element));
		});
		if (place !== -1) {
			(list.querySelectorAll('button')[place] || one('[data-dialog-close]')).focus();
		}

		one('[data-count]').textContent = count ? phrase(count > 1 ? 'changes_many' : 'changes_one', count) : phrases.changes_none;
		one('[data-publish-note]').hidden = !count;
		one('[data-publish-now]').hidden = !count;
		one('[data-discard]').hidden = !count;
		one('[data-stopped]').hidden = !code.stopped();
		one('[data-stopped]').textContent = code.stopped() ? phrase('stopped', code.stopped()) : '';
		versions.drawPlan(count);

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

	function thumbnail(name, chosen) {
		var url = pictureUrl(name, chosen);
		var element = make(url ? 'img' : 'span', url ? 'bryxfr-workshop-thumb' : '', url ? '' : phrases.image_none);

		if (url) {
			element.src = url;
			element.alt = imageNote(name, chosen);
		}
		return element;
	}

	function changeRow(label, detail, button) {
		var row = make('li', '');
		var text = make('div', '');

		text.appendChild(typeof label === 'string' ? make('strong', '', label) : label);
		text.appendChild(detail);
		row.appendChild(text);
		if (button) {
			row.appendChild(button);
		}
		return row;
	}

	function settingChange(key, before, now) {
		var detail = make('span', 'bryxfr-workshop-values');
		var field = catalogue.sources[key] || catalogue.colours[key] || catalogue.measures[key] || catalogue.images[key];
		var cancel = make('button', 'bryxfr-workshop-link', phrases.cancel);

		if (catalogue.images[key]) {
			detail.appendChild(thumbnail(key, work.published));
			detail.appendChild(document.createTextNode(phrases.becomes));
			detail.appendChild(thumbnail(key, settings));
		} else if (field && !catalogue.measures[key]) {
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

	/** Code: its former version cannot be brought back by "undo", so the cancellation asks twice. */
	function elementChange(element) {
		var opening = make('button', 'bryxfr-workshop-link', element.name);
		var detail = element.kind + phrases['change_' + element.change] + (element.locked ? phrases.locked : '');
		var cancel = null;

		opening.type = 'button';
		opening.addEventListener('click', function () {
			one('[data-dialog]').close();
			code.open(element.resource, element.name);
		});

		if (!element.locked) {
			cancel = make('button', 'bryxfr-workshop-link', phrases.cancel);
			cancel.type = 'button';
			confirmed(cancel, phrases.cancel_confirm, function () {
				var putBack = code.drop(element.resource, element.name);

				act('discard', { resource: element.resource, name: element.name }).then(function (done) {
					if (done) {
						reload();
						code.refresh();
						afterCancel();
					} else {
						putBack();
					}
				});
			});
		}

		return changeRow(opening, make('span', 'bryxfr-workshop-values', detail), cancel);
	}

	/** After a cancellation, the list stays open as long as there is something in it. */
	function afterCancel() {
		if (!changedKeys().length && !work.waiting.length && !work.planned) {
			one('[data-dialog]').close();
		} else {
			one('[data-dialog-close]').focus();
		}
	}

	/** Button that asks for a second press. The one of a double click, or of a key held down, does not answer. */
	function confirmed(button, question, action) {
		var text = button.textContent;
		var pressed = 0;

		button.addEventListener('click', function () {
			var soon = Date.now() - pressed < DOUBLE_PRESS;

			pressed = Date.now();
			if (button.textContent !== question) {
				button.textContent = question;
			} else if (!soon) {
				button.textContent = text;
				action();
			}
		});
		button.addEventListener('blur', function () {
			button.textContent = text;
		});
	}

	/**
	 * Saves what waits, then does an operation on the whole theme. Resolved with true when it is done; a refusal is
	 * told in the given place, or in the list of the changes.
	 */
	function act(operation, fields, place) {
		one('[data-refused]', place || one('[data-dialog]')).hidden = true;

		return save().then(function (saved) {
			if (!saved) {
				one('[data-dialog]').close();
				return false;
			}

			fields.stamp = work.stamp;
			fields.planned = work.planned ? work.planned.id : 0;
			return send(operation, fields).then(function () {
				message('');
				draw();
				return true;
			}, function (error) {
				refused(error, place || one('[data-dialog]'));
				return false;
			});
		});
	}

	/** Tells a refusal in a place of the page, or at its top when nothing more can be done before it is solved. */
	function refused(error, place) {
		if (!error.refused || error.stale) {
			one('[data-dialog]').close();
			failed(error);
		} else {
			one('[data-refused]', place).textContent = error.message;
			one('[data-refused]', place).hidden = false;
		}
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
				// The button that opened the dialog can no longer be used: the focus goes to the result
				one('[data-status]').focus();
				if (others) {
					reload();
					code.refresh();
				}
			}
		});
	}

	function discard() {
		var putBack = code.drop();

		act('discard', {}).then(function (done) {
			if (done) {
				renew();
				one('[data-dialog]').close();
			} else {
				putBack();
			}
		});
	}

	/** Takes the settings that the server gave after a change of the whole theme. */
	function renew() {
		change('', function () {
			settings = copy(work.settings);
		});
		reload();
		code.refresh();
	}

	/** Sends new images, then puts them all in the draft as a single change. */
	function upload(fields) {
		return send('upload', fields).then(function (answer) {
			change('', function (chosen) {
				Object.keys(answer.pictures).forEach(function (name) {
					var picture = answer.pictures[name];
					pictures[picture.reference] = picture;
					chosen[name] = picture.reference;
				});
			});
		});
	}

	function openImage(name) {
		var image = catalogue.images[name];
		var icon = image.group === 'forums' || image.group === 'topics';

		window.bryxfrThemeImages.image({
			name: name,
			label: image.label,
			current: pictureUrl(name, settings),
			width: image.width,
			height: image.height,
			max_side: image.max_side,
			free: !image.original || name === catalogue.logo.image,
			exact: Boolean(image.original) && !icon && name !== catalogue.logo.image,
			bytes: catalogue.image_bytes,
			custom: Boolean(settings[name]),
			use: upload,
			restore: function () {
				set(name, '');
			}
		});
	}

	function recolour(group) {
		window.bryxfrThemeImages.recolour({
			icons: iconsOf(group).map(function (name) {
				return { name: name, original: catalogue.images[name].original };
			}),
			colour: shown('main', complete(settings)),
			bytes: catalogue.image_bytes,
			use: upload
		});
	}

	/** Images of each group, as buttons that open the image. The icons, numerous, only show their picture. */
	function makeImages() {
		each('[data-images]', function (box) {
			var icons = box.hasAttribute('data-icons');

			iconsOf(box.getAttribute('data-images')).forEach(function (name) {
				var button = make('button', '');
				var label = catalogue.images[name].label;
				var frame = make('span', 'bryxfr-workshop-picture');
				var picture = make('img', '');

				picture.alt = '';
				frame.appendChild(picture);
				button.appendChild(frame);
				button.type = 'button';
				button.setAttribute('data-image', name);
				button.title = label;

				if (icons) {
					button.setAttribute('aria-label', label);
				} else {
					var text = make('span', 'bryxfr-workshop-colour-text');
					var note = make('span', 'bryxfr-workshop-note');
					note.setAttribute('data-note', '');
					text.appendChild(make('strong', '', label));
					text.appendChild(note);
					button.appendChild(text);
				}

				button.addEventListener('click', function () {
					openImage(name);
				});
				box.appendChild(button);
			});
		});

		each('[data-recolour]', function (button) {
			button.addEventListener('click', function () {
				recolour(button.getAttribute('data-recolour'));
			});
		});
		each('[data-originals]', function (button) {
			button.addEventListener('click', function () {
				change('', function (chosen) {
					iconsOf(button.getAttribute('data-originals')).forEach(function (name) {
						delete chosen[name];
					});
				});
			});
		});
	}

	/** Preview: real pages of the board, in a frame as wide as the chosen screen. */
	var device = window.matchMedia('(max-width: 800px)').matches ? 'phone' : 'desktop';

	/** Loads the first page. It waits for a click when the last one never ended: a script may have frozen the browser. */
	function load() {
		var frame = one('#bryxfr-theme-live-frame');
		var box = one('[data-paused]');

		function begin() {
			unfinished(true);
			frame.src = frame.getAttribute('data-src');
		}

		// Until the cache is purged after an update, the frame loads by itself
		if (!box || !unfinished()) {
			if (box) {
				begin();
			}
			return;
		}

		box.hidden = false;
		one('button', box).addEventListener('click', function () {
			box.hidden = true;
			begin();
		});
	}

	/** Notes in the browser that a page of the preview is being loaded, or that it is done. */
	function unfinished(now) {
		try {
			if (now) {
				window.localStorage.setItem(loading, '1');
			} else if (now === false) {
				window.localStorage.removeItem(loading);
			}
			return window.localStorage.getItem(loading) !== null;
		} catch (e) {
			return false;
		}
	}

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

	/** Page of the board asked to the frame, until it is there. */
	var coming = '';

	/** Page of the board shown in the frame: index, forum, topic, or an empty string for another one. */
	function page() {
		var doc = live.document();
		var name = doc ? doc.location.pathname.split('/').pop() : '';
		var section = doc && doc.body ? /\bsection-(\w+)/.exec(doc.body.className) : null;

		// The class of the page is needed for the readable addresses of another extension
		return { '': 'index', 'index.php': 'index', 'viewforum.php': 'forum', 'viewtopic.php': 'topic' }[name]
			|| (section && { index: 'index', viewforum: 'forum', viewtopic: 'topic' }[section[1]]) || '';
	}

	function show(name) {
		var button = one('[data-page="' + name + '"]');
		var doc = live.document();

		if (button && doc && (coming || page()) !== name) {
			coming = name;
			doc.location.replace(button.getAttribute('data-url'));
		}
	}

	function drawPages() {
		var name = page();
		each('[data-page]', function (button) {
			button.setAttribute('aria-pressed', button.getAttribute('data-page') === name ? 'true' : 'false');
		});
	}

	/**
	 * Whether a link can be followed in the frame: a page of the board, without any action of the user on it. The workshop is
	 * itself in the folder of the administration, whatever its name.
	 */
	function followed(link) {
		var administration = window.location.pathname.replace(/[^\/]*$/, '');

		return link.origin === window.location.origin
			&& link.pathname.indexOf(administration) !== 0
			// phpBB does these actions without leaving the page: moderation of a topic, friends, cookies
			&& !link.hasAttribute('data-ajax')
			&& !/[?&](hash|token|logout|mode=(logout|delete_cookies))\b/.test(link.search);
	}

	/** A click in the preview opens the settings of the part of the board, or follows the links. */
	var picker = window.bryxfrThemePick(catalogue.parts, function (key) {
		return (catalogue.colours[key] || catalogue.images[key]).label;
	}, picked);
	var picking = true;
	var beforeCode = true;
	var leaving = false;
	var hint = 0;

	function pick(on) {
		picking = on;
		picker.toggle(on);
		each('[data-pick]', function (button) {
			button.setAttribute('aria-pressed', (button.getAttribute('data-pick') === '1') === on ? 'true' : 'false');
		});
		tell('');
	}

	/** Versions of the theme and publication at a date. */
	var versions = window.bryxfrThemeHistory({
		one: one,
		make: make,
		phrase: phrase,
		phrases: phrases,
		send: send,
		act: act,
		view: view,
		renew: renew,
		confirmed: confirmed,
		afterCancel: afterCancel,
		work: function () {
			return work;
		},
		learn: function (found) {
			Object.assign(pictures, found);
		},
		label: function (change) {
			var field = catalogue.sources[change.name] || catalogue.colours[change.name] || catalogue.measures[change.name] || catalogue.images[change.name];
			return change.kind || !field ? (change.name === 'font' ? phrases.font : change.name) : field.label;
		},
		swatches: function (chosen) {
			var full = complete(chosen);
			var box = make('span', 'bryxfr-workshop-swatch');

			['main', 'accent'].forEach(function (key) {
				box.appendChild(make('span', '')).style.backgroundColor = shown(key, full);
			});
			return box;
		}
	});

	if (window.bryxfrThemeSources && one('[data-file]')) {
		code = window.bryxfrThemeSources({
			one: one,
			each: each,
			make: make,
			phrase: phrase,
			phrases: phrases,
			templates: catalogue.templates,
			live: live,
			send: sendCode,
			act: act,
			refused: refused,
			save: save,
			later: later,
			draw: draw,
			open: open,
			page: page,
			reload: reload,
			confirmed: confirmed,
			work: function () {
				return work;
			}
		});
	}

	if (window.bryxfrThemeAssistant && one('[data-assistant]')) {
		assistant = window.bryxfrThemeAssistant({
			one: one,
			each: each,
			open: open,
			show: show,
			take: take,
			linked: function () {
				return linked(settings);
			},
			value: function (key) {
				return catalogue.measures[key] ? (settings[key] === undefined ? catalogue.measures[key].original : settings[key]) : shown(key, complete(settings));
			}
		});
	}

	/** Shows a message for a few seconds in the place of the usual one. */
	function tell(text) {
		var box = one('[data-hint]');

		window.clearTimeout(hint);
		box.textContent = text || phrases[viewed ? 'hint_version' : (picking ? 'hint_pick' : 'hint_browse')];
		if (text) {
			hint = window.setTimeout(tell, 5000, '');
		}
	}

	/** Opens the settings of the part that was clicked, and proposes the parts around it. */
	function picked(found) {
		var box = one('[data-around]');

		showPart(found[0]);
		one('span', box).textContent = '';
		found.slice(0, AROUND_MAX).forEach(function (keys, i) {
			var button = make('button', '', (catalogue.colours[keys[0]] || catalogue.images[keys[0]]).label);

			button.type = 'button';
			button.setAttribute('aria-pressed', i ? 'false' : 'true');
			button.addEventListener('click', function () {
				showPart(keys);
				each('button', function (other) {
					other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
				}, box);
				box.hidden = false;
			});
			one('span', box).appendChild(button);
		});
		box.hidden = found.length < 2;
	}

	/** Opens the section of some settings, without leaving the page of the board, and points them out. */
	function showPart(keys) {
		var rows = keys.map(function (key) {
			return one('[data-colour="' + key + '"], [data-measure="' + key + '"], [data-image="' + key + '"]');
		});

		open(rows[0].closest('[data-zone]').getAttribute('data-zone'), true);
		root.classList.remove('bryxfr-workshop-folded');
		one('[data-handle]').setAttribute('aria-expanded', 'true');

		rows.forEach(function (row) {
			row.classList.add('is-picked');
		});
		(one('input', rows[0]) || rows[0]).focus({ preventScroll: true });
		rows[0].scrollIntoView({ block: 'center' });
	}

	/** Each new page of the frame. */
	function watch() {
		var doc = live.document();

		coming = '';
		drawPages();
		if (!doc) {
			return;
		}

		// The colours of the workshop are those of the day
		doc.documentElement.classList.remove('bryxfr-night');
		doc.documentElement.classList.add('bryxfr-day');

		replaceImages();
		picker.watch(doc);
		code.watch(doc);

		var end = window.setTimeout(unfinished, FROZEN_AFTER, false);
		doc.defaultView.addEventListener('pagehide', function () {
			window.clearTimeout(end);
			unfinished(!leaving);
		});

		// A form that writes on the board would really do it
		doc.addEventListener('submit', function (event) {
			if (event.target.method === 'post') {
				event.preventDefault();
				event.stopPropagation();
				tell(phrases.not_followed);
			}
		}, true);
		doc.addEventListener('click', function (event) {
			var link = event.target.closest ? event.target.closest('a[href]') : null;
			if (link && /^https?:$/.test(link.protocol) && !followed(link)) {
				event.preventDefault();
				event.stopPropagation();
				tell(phrases.not_followed);
			}
		}, true);
	}

	/** Opens a section of the settings, or their list. The preview shows the page that suits it, unless told to stay. */
	function open(zone, stay) {
		if (zone !== 'file') {
			code.leave();
		}
		widen(zone === 'file');
		each('.is-picked', function (row) {
			row.classList.remove('is-picked');
		});
		one('[data-around]').hidden = true;
		if (zone === 'history') {
			versions.load();
		} else if (viewed) {
			versions.choose(0);
		}

		each('[data-zone]', function (section) {
			section.hidden = section.getAttribute('data-zone') !== zone;
			if (!section.hidden && !stay) {
				show(section.getAttribute('data-page-shown'));
				one('[data-close]', section).focus();
			}
		});
		one('[data-zones]').hidden = zone !== '';
		one('.bryxfr-workshop-panel').scrollTop = 0;
	}

	/** The code takes more room than the settings, and a click in the preview then follows the links. */
	function widen(wide) {
		if (wide === root.classList.contains('bryxfr-workshop-coding')) {
			return;
		}

		root.classList.toggle('bryxfr-workshop-coding', wide);
		if (wide) {
			beforeCode = picking;
		}
		pick(!wide && beforeCode);
		drawSteps();
		fit();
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

				if (preset.main) {
					take(preset, '');
					return;
				}

				// "prosilver" also puts back the font, the sizes and the shapes
				change('', function (chosen) {
					Object.keys(chosen).forEach(function (key) {
						if (!catalogue.images[key]) {
							delete chosen[key];
						}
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

				if (zone === 'file') {
					code.back();
					return;
				}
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
		each('[data-pick]', function (button) {
			button.addEventListener('click', function () {
				pick(button.getAttribute('data-pick') === '1');
			});
		});

		one('[data-handle]').addEventListener('click', function (event) {
			var closed = root.classList.toggle('bryxfr-workshop-folded');
			event.currentTarget.setAttribute('aria-expanded', closed ? 'false' : 'true');
		});
		one('[data-undo]').addEventListener('click', function () {
			if (!code.isOpen()) {
				travel(steps.past, steps.future);
			} else {
				code.travel(false);
			}
		});
		one('[data-redo]').addEventListener('click', function () {
			if (!code.isOpen()) {
				travel(steps.future, steps.past);
			} else {
				code.travel(true);
			}
		});
		one('[data-publish]').addEventListener('click', function () {
			one('[data-refused]', dialog).hidden = true;
			dialog.showModal();
			drawChanges();
			// The code just typed is in the list once it is saved
			save();
		});
		one('[data-publish-now]').addEventListener('click', publish);
		confirmed(one('[data-discard]'), one('[data-discard]').getAttribute('data-confirm'), discard);

		document.addEventListener('keydown', function (event) {
			var key = event.key.toLowerCase();

			// The habit of saving: the script is run too
			if ((event.ctrlKey || event.metaKey) && !event.altKey && key === 's' && code.isOpen()) {
				event.preventDefault();
				code.run();
			}

			if (!code.isOpen() && (event.ctrlKey || event.metaKey) && !event.altKey && (key === 'z' || key === 'y') && !document.querySelector('dialog[open]') && !/^(text|search)$/.test(event.target.type || '')) {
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
			if (document.visibilityState === 'hidden') {
				save();
			}
		});
		window.addEventListener('pagehide', function () {
			leaving = true;
			unfinished(false);
		});
		window.addEventListener('pageshow', function () {
			leaving = false;
		});
		window.addEventListener('beforeunload', function (event) {
			if (saving.dirty || saving.busy || code.waits()) {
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
		live.hide('#bryxfr-theme-backgrounds');
		live.css('workshop', '.bryxfr-theme-preview, .bryxfr-nightmode-switch { display: none !important; }');

		one('#bryxfr-theme-live-frame').addEventListener('load', watch);
		makeImages();
		bindControls();
		bindBars();
		bindPage();
		fit();
		pick(true);
		draw();
		code.draw();
		load();
		watch();
		follow();
		code.follow();
		restore();
	}

	/** The page of the themes has links to the assistant, to the versions of a theme and to its planned publication. */
	function follow() {
		var button = {
			'#assistant': one('[data-open="assistant"]'),
			'#history': one('[data-open="history"]'),
			'#publish': one('[data-publish]')
		}[window.location.hash];

		if (button) {
			button.click();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
