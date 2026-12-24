/**
 * Post Toolkit: list of the templates in the editor. Loads the chosen template, asks for its fields, then inserts it.
 */
(function () {
	'use strict';

	/** Fields to fill in look like {{Name}} */
	var FIELD = /\{\{([^{}\r\n]{1,60})\}\}/g;

	/** Most fields asked for in one template */
	var MAX_FIELDS = 20;

	/** Longest value of a field */
	var MAX_VALUE = 255;

	var tools = window.bryxfrPosttoolkit;

	/** Texts of the templates already loaded on this page: address => promise of the template */
	var loaded = {};

	/**
	 * Text of a template, asked once per page and kept; a failed request is asked again next time.
	 *
	 * @param {string} url
	 * @returns {Promise}
	 */
	function load(url) {
		if (!loaded[url]) {
			loaded[url] = tools.request(url);
			loaded[url].catch(function () {
				delete loaded[url];
			});
		}

		return loaded[url];
	}

	/**
	 * Distinct field names of a template, in their order.
	 *
	 * @param {string} content
	 * @returns {string[]}
	 */
	function fieldNames(content) {
		var names = [];
		var match;

		FIELD.lastIndex = 0;
		while ((match = FIELD.exec(content)) !== null && names.length < MAX_FIELDS) {
			var name = match[1].trim();
			if (name !== '' && names.indexOf(name) === -1) {
				names.push(name);
			}
		}

		return names;
	}

	/**
	 * Where a field stands in the BBCode of the template: in the text, or in the attribute of an opening tag such as
	 * [url={{Address}}] or [quote="{{Name}}"], inside quotes or not.
	 *
	 * @param {string} content
	 * @param {number} start	Start of the field
	 * @param {number} end		End of the field
	 * @returns {Object}
	 */
	function place(content, start, end) {
		var before = content.slice(0, start);
		var open = before.lastIndexOf('[');
		var quote = '';
		var tag;
		var i;

		if (open === -1 || before.lastIndexOf(']') > open) {
			return { attribute: false };
		}

		tag = before.slice(open);
		if (!/^\[[a-z*][a-z0-9_*-]*[=\s]/i.test(tag)) {
			return { attribute: false };
		}

		for (i = 1; i < tag.length; i++) {
			var character = tag.charAt(i);

			if (quote && character === '\\') {
				i++;
			} else if (quote && character === quote) {
				quote = '';
			} else if (!quote && (character === '"' || character === "'")) {
				quote = character;
			}
		}

		return {
			attribute: true,
			quote: quote,
			// The field is the whole value of the attribute: it can be put between quotes
			whole: !quote && /(?:^\[[a-z*][a-z0-9_*-]*|\s[a-z_][a-z0-9_-]*)=\s*$/i.test(tag) && /^(?:\]|\s|$)/.test(content.slice(end))
		};
	}

	/**
	 * Value of a field made safe for the BBCode of the template: plain text cannot open nor close a tag, a value in
	 * an attribute cannot leave it.
	 *
	 * @param {string} value
	 * @param {Object} where	Place of the field
	 * @returns {string}
	 */
	function escape(value, where) {
		value = String(value).slice(0, MAX_VALUE);

		if (!where.attribute) {
			// An invisible word joiner after the bracket keeps the text from being read as a tag; SCEditor drops a zero width space
			return value.replace(/\[(?=\/?[a-z*])/gi, '[\u2060');
		}

		value = value.replace(/[\r\n]+/g, ' ');

		if (where.quote) {
			return value.replace(/\\/g, '\\\\').split(where.quote).join('\\' + where.quote);
		}

		if (where.whole) {
			return '"' + value.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"';
		}

		return value.replace(/[\[\]"']/g, '');
	}

	/**
	 * Replaces each field by its value, made safe for its place. Fields left out of the form stay as they are.
	 *
	 * @param {string} content
	 * @param {Object} values
	 * @returns {string}
	 */
	function fill(content, values) {
		return content.replace(FIELD, function (token, name, offset) {
			name = name.trim();

			if (!Object.prototype.hasOwnProperty.call(values, name)) {
				return token;
			}

			return escape(values[name], place(content, offset, offset + token.length));
		});
	}

	/**
	 * Builds the form of the fields, which inserts the template once it is filled in.
	 *
	 * @param {HTMLElement}	form
	 * @param {Object}		model
	 * @param {string[]}	names
	 * @param {Function}	back	Goes back to the list
	 */
	function askFields(form, model, names, back) {
		var list = form.querySelector('.ptk-fields-list');

		list.textContent = '';
		names.forEach(function (name, index) {
			var label = document.createElement('label');
			var input = document.createElement('input');

			input.type = 'text';
			input.className = 'inputbox';
			input.id = 'ptk-field-' + index;
			input.maxLength = MAX_VALUE;
			label.htmlFor = input.id;
			label.textContent = name;

			list.appendChild(label);
			list.appendChild(input);
		});

		form.querySelector('.ptk-fields-title').textContent = model.title;
		form.querySelector('.ptk-fields-cancel').onclick = back;
		form.querySelector('.ptk-fields-insert').onclick = function () {
			var values = {};

			names.forEach(function (name, index) {
				values[name] = list.querySelectorAll('input')[index].value;
			});

			tools.close();
			tools.insert(fill(model.content, values));
		};

		form.hidden = false;
		list.querySelector('input').focus();
	}

	function start() {
		var panel = document.querySelector('.ptk-models');

		if (!panel) {
			return;
		}

		var list = panel.querySelector('.ptk-options');
		var form = panel.querySelector('.ptk-fields');
		var choice = 0;

		function showList() {
			// The template that was awaited is no longer wanted
			choice++;
			form.hidden = true;
			list.hidden = false;
		}

		function back() {
			showList();
			panel.focus();
		}

		tools.panel('models', panel, showList);

		// The panel comes from the form of the post, which cannot hold another form
		form.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' && event.target.tagName === 'INPUT') {
				event.preventDefault();
				form.querySelector('.ptk-fields-insert').click();
			}
		});

		Array.prototype.forEach.call(list.querySelectorAll('.ptk-option'), function (option) {
			option.addEventListener('click', function () {
				var number = ++choice;

				tools.tell(panel, panel.getAttribute('data-loading'));

				load(option.getAttribute('data-url')).then(function (model) {
					var names = fieldNames(model.content);

					// The panel may have been closed, or another template chosen, while this one was loading
					if (panel.hidden || number !== choice) {
						return;
					}

					tools.tell(panel, '');
					if (names.length) {
						list.hidden = true;
						askFields(form, model, names, back);
					} else {
						tools.close();
						tools.insert(model.content);
					}
				}).catch(function (error) {
					if (number === choice) {
						tools.tell(panel, error.message || panel.getAttribute('data-failed'));
					}
				});
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
