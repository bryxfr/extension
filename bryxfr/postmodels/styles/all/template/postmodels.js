/**
 * Post Templates: loads the chosen template, asks for its fields, then inserts it in the editor.
 */
(function () {
	'use strict';

	/** Fields to fill in look like {{Name}} */
	var FIELD = /\{\{([^{}\r\n]{1,60})\}\}/g;

	/** Most fields asked for in one template */
	var MAX_FIELDS = 20;

	/**
	 * Inserts text at the caret of the message, with the editor of phpBB when it is there.
	 *
	 * @param {string} text
	 */
	function insert(text) {
		if (typeof window.insert_text === 'function') {
			window.insert_text(text);
			return;
		}

		var textarea = document.getElementById('message');
		if (textarea) {
			textarea.value += text;
			textarea.focus();
		}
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
	 * Replaces each field by its value. Fields left out of the form stay as they are.
	 *
	 * @param {string} content
	 * @param {Object} values
	 * @returns {string}
	 */
	function fill(content, values) {
		return content.replace(FIELD, function (token, name) {
			name = name.trim();
			return Object.prototype.hasOwnProperty.call(values, name) ? values[name] : token;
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
			input.id = 'bryxfr_postmodels_field_' + index;
			input.maxLength = 255;
			label.htmlFor = input.id;
			label.textContent = name;

			fieldset.appendChild(label);
			fieldset.appendChild(input);
			inputs.push(input);
		});

		var actions = document.createElement('div');
		var send = document.createElement('button');
		var cancel = document.createElement('button');

		actions.className = 'bryxfr-postmodels-actions';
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
			insert(fill(model.content, values));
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
		var select = panel.querySelector('.bryxfr-postmodels-select');
		var button = panel.querySelector('.bryxfr-postmodels-load');
		var status = panel.querySelector('.bryxfr-postmodels-status');
		var box = panel.querySelector('.bryxfr-postmodels-fields');

		function inserted() {
			status.textContent = panel.getAttribute('data-inserted');
			select.value = '';
		}

		button.addEventListener('click', function () {
			if (select.value === '') {
				select.focus();
				return;
			}

			status.textContent = '';
			button.disabled = true;

			fetch(select.value, {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok || typeof data.content !== 'string') {
						throw new Error(data.MESSAGE_TEXT || '');
					}
					return data;
				});
			}).then(function (model) {
				var names = fieldNames(model.content);

				if (names.length) {
					askFields(panel, box, model, names, inserted);
				} else {
					insert(model.content);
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
		Array.prototype.forEach.call(document.querySelectorAll('.bryxfr-postmodels'), setup);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
