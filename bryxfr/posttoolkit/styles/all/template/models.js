/**
 * Post Toolkit: loads the chosen template, asks for its fields, then inserts it in the editor.
 *
 * Replaced by tools_models.js. Only used by the pages the board compiled before version 1.1.14, until its cache is purged:
 * to remove in a next version.
 */
(function () {
	'use strict';

	/** Fields to fill in look like {{Name}} */
	var FIELD = /\{\{([^{}\r\n]{1,60})\}\}/g;

	/** Most fields asked for in one template */
	var MAX_FIELDS = 20;

	/** Longest value of a field */
	var MAX_VALUE = 255;

	/** Texts of the templates already loaded on this page: address => promise of the template */
	var loaded = {};

	/**
	 * Inserts text at the caret of the message of the panel's form: with the editor of phpBB on the posting page,
	 * straight in the text area elsewhere, such as in the quick reply.
	 *
	 * @param {HTMLElement} panel
	 * @param {string} text
	 */
	function insert(panel, text) {
		var form = panel.closest('form');
		var textarea = form ? form.querySelector('textarea[name="message"]') : document.getElementById('message');

		if (typeof window.insert_text === 'function' && form && form.id === 'postform') {
			window.insert_text(text);
			return;
		}

		if (!textarea) {
			return;
		}

		var start = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : textarea.value.length;
		var end = typeof textarea.selectionEnd === 'number' ? textarea.selectionEnd : start;

		textarea.value = textarea.value.slice(0, start) + text + textarea.value.slice(end);
		textarea.selectionStart = textarea.selectionEnd = start + text.length;
		textarea.focus();
	}

	/**
	 * Text of a template, asked once per page and kept; a failed request is asked again next time.
	 *
	 * @param {string} url
	 * @returns {Promise}
	 */
	function load(url) {
		if (!loaded[url]) {
			loaded[url] = fetch(url, {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok || typeof data.content !== 'string') {
						throw new Error(data.MESSAGE_TEXT || '');
					}
					return data;
				});
			});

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
			// A zero width space after the bracket keeps the text from being read as a tag
			return value.replace(/\[(?=\/?[a-z*])/gi, '[\u200B');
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
	 * Builds the form of the fields and inserts the template once it is sent.
	 *
	 * @param {HTMLElement} panel
	 * @param {HTMLElement} box
	 * @param {Object} model
	 * @param {string[]} names
	 * @param {Function} done
	 */
	function askFields(panel, box, model, names, done) {
		var fieldset = document.createElement('fieldset');
		var legend = document.createElement('legend');
		var inputs = [];

		legend.textContent = panel.getAttribute('data-fields') + ' ' + model.title;
		fieldset.appendChild(legend);

		names.forEach(function (name, index) {
			var label = document.createElement('label');
			var input = document.createElement('input');

			input.type = 'text';
			input.className = 'inputbox autowidth';
			input.id = 'bryxfr_posttoolkit_models_field_' + index;
			input.maxLength = MAX_VALUE;
			label.htmlFor = input.id;
			label.textContent = name;

			fieldset.appendChild(label);
			fieldset.appendChild(input);
			inputs.push(input);
		});

		var actions = document.createElement('div');
		var send = document.createElement('button');
		var cancel = document.createElement('button');

		actions.className = 'bryxfr-posttoolkit-models-actions';
		send.type = 'button';
		send.className = 'button';
		send.textContent = panel.getAttribute('data-insert');
		cancel.type = 'button';
		cancel.className = 'button';
		cancel.textContent = panel.getAttribute('data-cancel');
		actions.appendChild(send);
		actions.appendChild(document.createTextNode(' '));
		actions.appendChild(cancel);
		fieldset.appendChild(actions);

		function close() {
			box.hidden = true;
			box.textContent = '';
		}

		function submit() {
			var values = {};
			names.forEach(function (name, index) {
				values[name] = inputs[index].value;
			});

			close();
			insert(panel, fill(model.content, values));
			done();
		}

		send.addEventListener('click', submit);
		cancel.addEventListener('click', close);

		// Enter must not send the post form around the fields
		fieldset.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' && event.target.tagName === 'INPUT') {
				event.preventDefault();
				submit();
			}
		});

		box.textContent = '';
		box.appendChild(fieldset);
		box.hidden = false;
		inputs[0].focus();
	}

	/**
	 * Wires one panel.
	 *
	 * @param {HTMLElement} panel
	 */
	function setup(panel) {
		var select = panel.querySelector('.bryxfr-posttoolkit-models-select');
		var button = panel.querySelector('.bryxfr-posttoolkit-models-load');
		var status = panel.querySelector('.bryxfr-posttoolkit-models-status');
		var box = panel.querySelector('.bryxfr-posttoolkit-models-fields');

		function inserted() {
			status.textContent = panel.getAttribute('data-inserted');
			select.value = '';
		}

		// The text of the chosen template is asked for at once, to be ready when it is inserted
		select.addEventListener('change', function () {
			box.hidden = true;
			box.textContent = '';
			status.textContent = '';

			if (select.value !== '') {
				load(select.value).catch(function () {});
			}
		});

		button.addEventListener('click', function () {
			if (select.value === '') {
				select.focus();
				return;
			}

			status.textContent = '';
			button.disabled = true;

			load(select.value).then(function (model) {
				var names = fieldNames(model.content);

				if (names.length) {
					askFields(panel, box, model, names, inserted);
				} else {
					insert(panel, model.content);
					inserted();
				}
			}).catch(function (error) {
				status.textContent = error.message || panel.getAttribute('data-failed');
			}).then(function () {
				button.disabled = false;
			});
		});
	}

	function start() {
		if (!window.fetch || !Element.prototype.closest) {
			return;
		}

		Array.prototype.forEach.call(document.querySelectorAll('.bryxfr-posttoolkit-models'), setup);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
