/**
 * Theme Editor: style sheets, scripts and templates, in the workshop. The code is saved in the draft while it is
 * typed, and tried on the board of the preview.
 */
(function () {
	'use strict';

	var SAVE_DELAY = 1200;
	var LANGUAGES = { stylesheets: 'css', scripts: 'javascript', templates: 'html' };
	var PAGES = { index: 'index', forum: 'forums', topic: 'topics' };

	/**
	 * Takes what the workshop shares: its elements, its exchanges with the server and its preview.
	 */
	window.bryxfrThemeSources = function (workshop) {
		var one = workshop.one;
		var each = workshop.each;
		var make = workshop.make;
		var phrases = workshop.phrases;
		var section = one('[data-file]');
		var readOnly = section.hasAttribute('data-read-only');

		/** Files opened since the page was loaded, by resource and name: some may wait to be saved. */
		var files = {};

		/** Number of the last file asked for: another one, or another section, may be opened before the answer. */
		var asked = 0;

		/** File in the editor, the field that holds its code and the editor in its place, once it is loaded. */
		var current = null;
		var field = null;
		var editor = null;
		var script = null;

		/** Templates of the page of the preview, and what stopped this page, if anything. */
		var shown = [];
		var failure = null;

		function kindOf(resource) {
			return LANGUAGES[resource] ? resource : 'templates';
		}

		function listOf(kind) {
			return one('[data-files="' + kind + '"]');
		}

		function keyOf(resource, name) {
			return resource + ' ' + name;
		}

		/** What the server knows of a file. A template that was never replaced is not in its list. */
		function stateOf(resource, name) {
			return workshop.work().code[kindOf(resource)].filter(function (state) {
				return state.resource === resource && state.name === name;
			})[0] || { resource: resource, name: name, published: false, draft: false, removed: false, error: null, missing: [] };
		}

		function refuse(place, text) {
			var box = one('[data-refused]', place);

			box.textContent = text;
			box.hidden = !text;
		}

		/** Opens a file in the editor. What still waits to be saved is not asked again. */
		function open(resource, name) {
			var key = keyOf(resource, name);
			var number = ++asked;

			if (files[key] && (files[key].dirty || files[key].busy)) {
				show(files[key]);
				return Promise.resolve();
			}

			return workshop.send('open', { resource: resource, name: name }).then(function (answer) {
				// A change kept from the last visit may have been taken up meanwhile
				if (!files[key] || !(files[key].dirty || files[key].busy)) {
					files[key] = Object.assign({ resource: resource, name: name, dirty: false, busy: false }, answer.file);
				}
				if (number === asked) {
					show(files[key]);
				}
			}, function (error) {
				if (number === asked) {
					workshop.open(kindOf(resource));
				}
				workshop.refused(error, listOf(kindOf(resource)));
			});
		}

		function show(file) {
			current = file;
			refuse(section, '');
			one('h2', section).textContent = file.name;
			one('[data-run]', section).hidden = file.resource !== 'scripts';
			one('[data-remove]', section).textContent = file.options ? phrases.remove : phrases.restore;
			showOptions();
			edit(file);
			workshop.open('file');
			drawFile();
		}

		/** Puts the code of a file in a plain field, then in the code editor when it is there. */
		function edit(file) {
			var box = one('[data-code]', section);

			release();
			field = document.createElement('textarea');
			field.value = file.code;
			field.readOnly = readOnly;
			field.spellcheck = false;
			field.setAttribute('aria-label', file.name);
			field.setAttribute('aria-describedby', 'bryxfr-code-keys');
			field.addEventListener('input', function () {
				typed(file, field.value);
			});
			box.appendChild(field);

			load().then(function () {
				if (current !== file || editor) {
					return;
				}
				editor = window.bryxfrThemeCode.attach(field, LANGUAGES[kindOf(file.resource)], function (code) {
					typed(file, code);
				}, JSON.parse(section.getAttribute('data-phrases')));
				editor.contentDOM.setAttribute('aria-label', file.name);
				editor.contentDOM.setAttribute('aria-describedby', 'bryxfr-code-keys');
			}, function () {
				// Without the code editor, the plain field does the work
			});
		}

		function release() {
			if (editor) {
				editor.destroy();
			}
			editor = field = null;
			one('[data-code]', section).textContent = '';
		}

		/** Loads the code editor, much larger than the rest of the workshop, when a file is opened. */
		function load() {
			if (!script) {
				script = new Promise(function (resolve, reject) {
					var element = document.createElement('script');

					element.src = section.getAttribute('data-script');
					element.onload = resolve;
					element.onerror = function () {
						script = null;
						reject();
					};
					document.head.appendChild(element);
				});
			}
			return script;
		}

		function typed(file, code) {
			if (!readOnly && code !== file.code) {
				file.code = code;
				changed(file);
			}
		}

		function changed(file) {
			file.dirty = true;
			overlay(file);
			workshop.later(SAVE_DELAY);
		}

		/** Saves the files that wait, one after the other. */
		function save() {
			var refusal = null;

			return Object.keys(files).reduce(function (before, key) {
				return before.then(function () {
					return files[key] && files[key].dirty ? write(files[key]) : null;
				}).catch(function (error) {
					if (!error.refused || error.stale) {
						throw error;
					}
					refusal = refusal || { message: workshop.phrase('refused_file', files[key].name) + error.message, refused: true };
				});
			}, Promise.resolve()).then(function () {
				if (refusal) {
					throw refusal;
				}
			});
		}

		function write(file) {
			var fields = { resource: file.resource, name: file.name, version: file.version, code: file.code };

			if (file.options) {
				fields.title = file.options.title;
				['roles', 'pages'].forEach(function (option) {
					file.options[option].forEach(function (value, i) {
						fields[option + '[' + i + ']'] = value;
					});
				});
				if (file.options.disabled) {
					fields.disabled = 1;
				}
			}
			file.dirty = false;
			file.busy = true;

			return workshop.send('write', fields).then(function (answer) {
				file.busy = false;
				file.version = answer.version;

				// The page is made again with the new template; one with an error waits to be corrected
				if (!file.options && !stateOf(file.resource, file.name).error) {
					workshop.reload();
				}
			}, function (error) {
				file.busy = false;
				file.dirty = true;
				throw error;
			});
		}

		/** Whether something waits to be saved. */
		function waits() {
			return Object.keys(files).some(function (key) {
				return files[key].dirty || files[key].busy;
			});
		}

		/** Whether a style sheet or a script is used in the page of the preview, seen by an administrator. */
		function isUsed(file) {
			var pages = file.options.pages;

			return !file.options.disabled && file.options.roles.indexOf('admins') !== -1
				&& (pages.indexOf('all') !== -1 || pages.indexOf(PAGES[workshop.page()] || 'other') !== -1);
		}

		/** Shows a style sheet as it is typed, in the place of the one that the page was loaded with. */
		function overlay(file) {
			var doc = workshop.live.document();
			var id = 'bryxfr-theme-live-file-' + file.name;

			if (!doc || file.resource !== 'stylesheets') {
				return;
			}

			var link = doc.querySelector('link[data-bryxfr-theme-file="' + file.name + '"]');
			var style = doc.getElementById(id);

			if (!style) {
				style = doc.createElement('style');
				style.id = id;
				if (link) {
					link.parentNode.insertBefore(style, link.nextSibling);
				} else {
					doc.head.appendChild(style);
				}
			}
			if (link) {
				link.media = 'not all';
			}
			style.textContent = isUsed(file) ? placed(file.code) : '';
		}

		/** Code of a style sheet with its short addresses as the board reads them: from the folder that serves it, not from the page. */
		function placed(code) {
			var folder = new URL(section.getAttribute('data-folder'), window.location.href);

			return code.replace(/(\burl\(\s*)(["']?)(?![a-z][a-z0-9+.-]*:|[\/#"'])([^"'()]+)\2(\s*\))/gi, function (all, start, quote, address, end) {
				return start + quote + new URL(address, folder).href + quote + end;
			});
		}

		/** Each new page of the preview. */
		function watch(doc) {
			var list = doc.getElementById('bryxfr-theme-templates');
			var stopped = doc.querySelector('meta[name="bryxfr-theme-failure"]');

			shown = list ? JSON.parse(list.textContent) : [];
			failure = stopped ? JSON.parse(stopped.content) : null;
			if (failure) {
				failure.message = doc.querySelector('p').textContent;
			}

			Object.keys(files).forEach(function (key) {
				if (files[key].resource === 'stylesheets') {
					overlay(files[key]);
				}
			});
			drawTemplates();
			drawFile();
		}

		function stateText(state) {
			var template = kindOf(state.resource) === 'templates';

			if (state.removed) {
				return template ? phrases.state_original_next : phrases.state_removed;
			}
			if (state.error) {
				return phrases.state_error;
			}
			if (state.draft) {
				return state.published || template ? phrases.state_draft : phrases.state_new;
			}
			if (state.published) {
				return template ? phrases.state_replaced : (state.disabled ? phrases.state_disabled : phrases.state_published);
			}
			return phrases.state_original;
		}

		function drawFile() {
			if (!current) {
				return;
			}

			var state = stateOf(current.resource, current.name);
			var error = state.error || (failure && failure.name === current.name ? { text: failure.message, line: failure.line } : null);
			var unused = current.options ? !isUsed(current) : (shown.length > 0 && shown.indexOf(current.name) === -1);

			one('[data-file-state]', section).textContent = stateText(state);
			one('[data-file-error]', section).hidden = !error;
			if (error) {
				one('[data-file-error] p', section).textContent = error.text;
				one('[data-line]', section).textContent = workshop.phrase('go_to_line', error.line);
				one('[data-line]', section).setAttribute('data-line', error.line);
			}

			one('[data-file-missing]', section).hidden = !(state.missing && state.missing.length);
			one('[data-file-missing]', section).textContent = workshop.phrase('missing', (state.missing || []).join(', '));
			one('[data-file-unused]', section).hidden = !unused;
			one('[data-file-unused]', section).textContent = current.options ? phrases.unused_file : phrases.unused_template;

			one('[data-give-up]', section).hidden = readOnly || !state.draft;
			one('[data-remove]', section).hidden = readOnly || state.removed || !(state.published || state.draft);
		}

		/** File of a list, as a button that opens it. */
		function row(resource, name, label) {
			var state = stateOf(resource, name);
			var element = make('li', '');
			var button = make('button', '');
			var untouched = !state.published && !state.draft;

			button.type = 'button';
			button.setAttribute('data-name', name);
			button.appendChild(make('strong', '', name));
			if (label && label !== name) {
				button.appendChild(make('span', 'bryxfr-workshop-note', label));
			}
			if (!untouched) {
				button.appendChild(make('span', 'bryxfr-workshop-file-state' + (state.draft ? ' is-waiting' : ''), stateText(state)));
			}
			button.addEventListener('click', function () {
				open(resource, name);
			});
			element.appendChild(button);
			return element;
		}

		/** The row that has the focus keeps it: the list is made again after each answer and each page of the preview. */
		function fill(list, rows) {
			var name = list.contains(document.activeElement) ? document.activeElement.getAttribute('data-name') : '';

			list.textContent = '';
			rows.forEach(function (element) {
				list.appendChild(element);
				if (name && element.firstChild.getAttribute('data-name') === name) {
					element.firstChild.focus({ preventScroll: true });
				}
			});
		}

		function templateRows(names) {
			return names.map(function (name) {
				return row('template:' + name, name, workshop.templates[name].label);
			});
		}

		function drawTemplates() {
			var own = workshop.work().code.templates.map(function (state) {
				return state.name;
			});

			each('[data-group]', function (box) {
				var group = box.getAttribute('data-group');
				var names = { own: own, shown: shown }[group] || Object.keys(workshop.templates).filter(function (name) {
					return workshop.templates[name].group === group;
				});

				box.hidden = !names.length;
				one('summary span', box).textContent = names.length;
				fill(one('[data-list]', box), templateRows(names));
			});
			search();
		}

		/** Templates whose name or description holds the words typed, accents or not. */
		function search() {
			var place = listOf('templates');
			var words = plain(one('[data-search]', place).value).split(/\s+/).filter(Boolean);
			var found = Object.keys(workshop.templates).filter(function (name) {
				var text = plain(name + ' ' + workshop.templates[name].label);

				return words.every(function (word) {
					return text.indexOf(word) !== -1;
				});
			});

			one('[data-groups]', place).hidden = words.length > 0;
			one('[data-found]', place).hidden = !words.length;
			one('[data-none]', place).hidden = !words.length || found.length > 0;
			fill(one('[data-found]', place), words.length ? templateRows(found) : []);
		}

		function plain(text) {
			return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
		}

		/** Shows the lists and the state of the open file, after each answer of the server. */
		function draw() {
			['stylesheets', 'scripts'].forEach(function (kind) {
				var states = workshop.work().code[kind];

				fill(one('[data-list]', listOf(kind)), states.map(function (state) {
					return row(kind, state.name, state.title);
				}));
				one('[data-none]', listOf(kind)).hidden = states.length > 0;
			});
			drawTemplates();
			drawFile();
		}

		function showOptions() {
			var box = one('[data-options]', section);

			box.hidden = !current.options;
			if (!current.options) {
				return;
			}

			each('[data-option]', function (input) {
				var option = input.getAttribute('data-option');

				input.disabled = readOnly;
				if (option === 'title') {
					input.value = current.options.title;
				} else {
					input.checked = option === 'disabled' ? current.options.disabled : current.options[option].indexOf(input.value) !== -1;
				}
			}, box);
		}

		function readOptions() {
			var box = one('[data-options]', section);

			function chosen(option) {
				return Array.prototype.map.call(box.querySelectorAll('[data-option="' + option + '"]:checked'), function (input) {
					return input.value;
				});
			}

			current.options = {
				title: one('[data-option="title"]', box).value,
				roles: chosen('roles'),
				pages: chosen('pages'),
				disabled: one('[data-option="disabled"]', box).checked
			};
			changed(current);
			drawFile();
		}

		/** Back to the list of the open file, on its row. */
		function back() {
			var kind = kindOf(current.resource);
			var name = current.name;

			workshop.open(kind);
			Array.prototype.some.call(listOf(kind).querySelectorAll('[data-name="' + name + '"]'), function (button) {
				if (button.offsetParent) {
					button.focus();
				}
				return Boolean(button.offsetParent);
			});
		}

		/** Another section takes the place of the editor. */
		function leave() {
			asked++;
			if (current) {
				current = null;
				release();
				workshop.save();
			}
		}

		/**
		 * After a change of the whole theme: the open file gets its new mark, and its new code when it has another
		 * one. The others are read again when they are opened.
		 */
		function refresh() {
			var file = current;
			var key = file && keyOf(file.resource, file.name);

			Object.keys(files).forEach(function (other) {
				if (files[other] !== file) {
					delete files[other];
				}
			});
			if (!file) {
				return;
			}

			workshop.send('open', { resource: file.resource, name: file.name }).then(function (answer) {
				var same = answer.file.code === file.code && JSON.stringify(answer.file.options) === JSON.stringify(file.options);

				if (files[key] !== file || file.dirty) {
					return;
				}
				Object.assign(file, answer.file);
				// The page of the preview may have been shown before this answer, with the code given up
				overlay(file);
				if (current !== file) {
					return;
				}
				if (!same) {
					showOptions();
					edit(file);
				}
				drawFile();
			}, function (error) {
				// Deleted
				if (error.refused && files[key] === file) {
					file.code = '';
					overlay(file);
					delete files[key];
					if (current === file) {
						back();
					}
				}
			});
		}

		/** Deletes the file, or takes the template of prosilver again. */
		function remove() {
			var file = current;
			var putBack = drop(file.resource, file.name);

			workshop.save().then(function () {
				return workshop.send('remove', { resource: file.resource, name: file.name, version: file.version });
			}).then(function () {
				workshop.reload();
				workshop.draw();
				if (file.options) {
					back();
					delete files[keyOf(file.resource, file.name)];
				} else {
					refresh();
				}
			}, function (error) {
				workshop.refused(error, section);
				putBack();
			});
		}

		function giveUp() {
			var file = current;
			var putBack = drop(file.resource, file.name);

			workshop.act('discard', { resource: file.resource, name: file.name }, section).then(function (done) {
				if (done) {
					workshop.reload();
					refresh();
				} else {
					putBack();
				}
			});
		}

		function download() {
			var link = document.createElement('a');

			link.href = URL.createObjectURL(new Blob([current.code], { type: 'text/plain;charset=utf-8' }));
			link.download = current.name.split('/').pop();
			link.click();
			window.setTimeout(URL.revokeObjectURL, 1000, link.href);
		}

		function goTo(line) {
			if (editor) {
				var place = editor.state.doc.line(Math.min(Math.max(line, 1), editor.state.doc.lines));
				editor.dispatch({ selection: { anchor: place.from, head: place.to }, scrollIntoView: true });
				editor.focus();
			} else {
				var before = field.value.split('\n').slice(0, line - 1).join('\n').length;
				field.focus();
				field.setSelectionRange(before + (line > 1 ? 1 : 0), before + (line > 1 ? 1 : 0));
			}
		}

		/** Undoes or redoes in the open file: the code editor has its own history, asked by its keys. */
		function travel(forwards) {
			var mac = /^(Mac|iP)/.test(window.navigator.platform);

			if (current && editor && !readOnly) {
				editor.contentDOM.dispatchEvent(new KeyboardEvent('keydown', {
					key: forwards && !mac ? 'y' : (forwards ? 'Z' : 'z'),
					shiftKey: forwards && mac,
					ctrlKey: !mac,
					metaKey: mac,
					bubbles: true,
					cancelable: true
				}));
			}
			return Boolean(current);
		}

		/** Runs the script that was just typed: the page of the preview is loaded again. */
		function run() {
			workshop.save().then(workshop.reload);
		}

		/** Files that were not saved, to be kept in the browser until a new login. */
		function keep() {
			return Object.keys(files).filter(function (key) {
				return files[key].dirty;
			}).map(function (key) {
				return files[key];
			});
		}

		/**
		 * The draft of a file, or the whole draft, is given up: what still waits to be saved goes with it.
		 * Returns what makes it wait again, when the board could not give the draft up.
		 */
		function drop(resource, name) {
			var dropped = keep().filter(function (file) {
				return !resource || (file.resource === resource && file.name === name);
			});

			dropped.forEach(function (file) {
				file.dirty = false;
			});

			return function () {
				dropped.forEach(changed);
			};
		}

		/** Gives up what could not be saved, to open the page again. */
		function forget() {
			files = {};
		}

		function restore(kept) {
			kept.forEach(function (file) {
				files[keyOf(file.resource, file.name)] = file;
				file.busy = false;
				show(file);
				changed(file);
			});
		}

		/** Opens what the address asks for: a list, or one of its files. */
		function follow() {
			var start = JSON.parse(section.getAttribute('data-start'));

			if (!start.zone) {
				return;
			}
			workshop.open(start.zone);
			if (start.name) {
				open(start.zone === 'templates' ? 'template:' + start.name : start.zone, start.name);
			}
		}

		function bind() {
			each('[data-new]', function (form) {
				form.addEventListener('submit', function (event) {
					var kind = form.closest('[data-files]').getAttribute('data-files');
					var input = one('input', form);

					event.preventDefault();
					refuse(listOf(kind), '');
					workshop.save().then(function () {
						return workshop.send('create', { resource: kind, name: input.value });
					}).then(function (answer) {
						input.value = '';
						workshop.draw();
						open(kind, answer.name);
					}, function (error) {
						workshop.refused(error, listOf(kind));
					});
				});
			});

			one('[data-search]').addEventListener('input', search);
			each('[data-option]', function (input) {
				input.addEventListener(input.type === 'text' ? 'input' : 'change', readOptions);
			}, section);
			one('[data-run]', section).addEventListener('click', run);
			one('[data-line]', section).addEventListener('click', function (event) {
				goTo(parseInt(event.currentTarget.getAttribute('data-line'), 10));
			});
			one('[data-download]', section).addEventListener('click', download);
			workshop.confirmed(one('[data-give-up]', section), phrases.give_up_confirm, giveUp);
			workshop.confirmed(one('[data-remove]', section), phrases.remove_confirm, remove);
		}

		bind();

		return {
			back: back,
			draw: draw,
			drop: drop,
			follow: follow,
			forget: forget,
			isOpen: function () {
				return Boolean(current);
			},
			keep: keep,
			leave: leave,
			open: open,
			refresh: refresh,
			restore: restore,
			run: run,
			save: save,
			stopped: function () {
				return failure ? failure.message : '';
			},
			travel: travel,
			waits: waits,
			watch: watch
		};
	};
})();
