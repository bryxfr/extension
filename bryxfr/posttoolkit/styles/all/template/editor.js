/**
 * Post Toolkit: WYSIWYG editor (SCEditor) in place of the text area of phpBB.
 *
 * The message stays plain BBCode: SCEditor shows it formatted and writes it back into the text area of phpBB,
 * which is the one sent with the form. The buttons, smilies, attachments and quotes of phpBB write into the
 * editor through the functions of phpBB replaced below.
 */
(function () {
	'use strict';

	/** Key of the browser storage that remembers whether the member prefers BBCode */
	var SOURCE_KEY = 'bryxfr_posttoolkit_source';

	/** Fonts of [font], as accepted by the BBCode */
	var FONTS = 'Arial,Arial Black,Comic Sans MS,Courier New,Georgia,Impact,Tahoma,Times New Roman,Trebuchet MS,Verdana';

	/** Buttons of phpBB that the editor replaces; buttons of the board's own BBCodes stay */
	var REPLACED = '.bbcode-b, .bbcode-i, .bbcode-u, .bbcode-quote, .bbcode-code, .bbcode-list, .bbcode-list-, ' +
		'.bbcode-asterisk, .bbcode-img, .bbcode-url, .bbcode-flash, .bbcode-color, .bbcode-size, .ptk-toolbar';

	/** Font Awesome 4.7 icons (loaded by prosilver) of the toolbar buttons */
	var BUTTON_ICONS = {
		bold: 'bold',
		italic: 'italic',
		underline: 'underline',
		strike: 'strikethrough',
		subscript: 'subscript',
		superscript: 'superscript',
		font: 'font',
		size: 'text-height',
		color: 'tint',
		removeformat: 'eraser',
		left: 'align-left',
		center: 'align-center',
		right: 'align-right',
		justify: 'align-justify',
		bulletlist: 'list-ul',
		orderedlist: 'list-ol',
		table: 'table',
		horizontalrule: 'minus',
		quote: 'quote-left',
		code: 'code',
		image: 'image',
		link: 'link',
		unlink: 'chain-broken',
		email: 'envelope-o',
		source: 'file-code-o',
		maximize: 'arrows-alt'
	};

	/** Font Awesome 4.7 icons of the BBCodes of the box, in their lists */
	var CODE_ICONS = {
		s: 'strikethrough',
		sub: 'subscript',
		sup: 'superscript',
		highlight: 'pencil',
		bgcolor: 'square',
		font: 'font',
		fx: 'magic',
		icode: 'terminal',
		kbd: 'keyboard-o',
		abbr: 'book',
		h1: 'header',
		h2: 'header',
		h3: 'header',
		align: 'align-center',
		float: 'clone',
		indent: 'indent',
		dir: 'exchange',
		scroll: 'arrows-h',
		hr: 'minus',
		box: 'info-circle',
		spoiler: 'eye-slash',
		hidden: 'lock',
		offtopic: 'comment-o',
		mod: 'shield',
		table: 'table',
		noparse: 'ban'
	};

	/** Font Awesome 4.7 icons of the values offered in a list */
	var CHOICE_ICONS = {
		box: { info: 'info-circle', success: 'check-circle', warning: 'exclamation-triangle', error: 'times-circle' },
		float: { left: 'align-left', right: 'align-right' },
		dir: { ltr: 'long-arrow-right', rtl: 'long-arrow-left' },
		scroll: { left: 'arrows-h', up: 'arrows-v' }
	};

	/** BBCodes of the box written by a button of SCEditor itself */
	var CORE_BUTTONS = ['s', 'sub', 'sup', 'font', 'align', 'hr', 'table'];

	/** Text shown in place of an icon */
	var CODE_TEXTS = { h1: 'H1', h2: 'H2', h3: 'H3' };

	/** Numbered types of [list], and their names in CSS */
	var LIST_NUMBERS = ['1', 'a', 'A', 'i', 'I'];
	var LIST_NAMES = ['decimal', 'lower-alpha', 'upper-alpha', 'lower-roman', 'upper-roman'];

	/** Other types of [list], written by their name in CSS */
	var LIST_TYPE = /^[a-z-]{2,}$/i;

	/** Buttons of the board's own BBCodes, by command name: their tag */
	var BOARD_TAGS = {};

	/** Tools of the extension (templates, images), by command name: their button in the toolbar of phpBB */
	var TOOLS = {};

	/**
	 * An icon of Font Awesome.
	 *
	 * @param {string} name
	 * @return {HTMLElement}
	 */
	function icon(name) {
		var element = document.createElement('i');

		element.className = 'icon fa fa-' + name + ' fa-fw';
		element.setAttribute('aria-hidden', 'true');

		return element;
	}

	/**
	 * A short text in place of an icon.
	 *
	 * @param {string} value
	 * @return {HTMLElement}
	 */
	function text(value) {
		var element = document.createElement('span');

		element.className = 'ptk-button-text';
		element.textContent = value;

		return element;
	}

	/**
	 * Icons of the toolbar for SCEditor, taken from Font Awesome like the buttons of phpBB.
	 */
	function setupIcons() {
		window.sceditor.icons.ptk = function () {
			return {
				create: function (command) {
					var name = command.replace(/^ptk_/, '');

					if (BUTTON_ICONS[command]) {
						return icon(BUTTON_ICONS[command]);
					}
					if (command !== name && CODE_TEXTS[name]) {
						return text(CODE_TEXTS[name]);
					}
					if (command !== name && CODE_ICONS[name]) {
						return icon(CODE_ICONS[name]);
					}
					if (BOARD_TAGS[command]) {
						var label = text(BOARD_TAGS[command]);

						label.insertBefore(icon('tag'), label.firstChild);

						return label;
					}
					if (TOOLS[command]) {
						return TOOLS[command].querySelector('.icon').cloneNode(true);
					}

					return null;
				}
			};
		};
	}

	/**
	 * BBCodes of the box shown in the editor: element, CSS class ({a} is the attribute), and whether the content
	 * is left as written. Blocks with a label show it through a CSS pseudo element, outside the text.
	 */
	var ELEMENTS = {
		highlight:	['mark', 'ptk-mark'],
		bgcolor:	['span', 'ptk-bgcolor'],
		fx:			['span', 'ptk-fx ptk-fx-{a}'],
		icode:		['span', 'ptk-icode', true],
		kbd:		['kbd', 'ptk-kbd', true],
		abbr:		['abbr', 'ptk-abbr'],
		h1:			['div', 'ptk-h ptk-h1'],
		h2:			['div', 'ptk-h ptk-h2'],
		h3:			['div', 'ptk-h ptk-h3'],
		float:		['div', 'ptk-float ptk-float-{a}'],
		indent:		['div', 'ptk-indent'],
		dir:		['div', 'ptk-dir'],
		scroll:		['div', 'ptk-scroll-edit'],
		box:		['div', 'ptk-box ptk-box-{a}'],
		spoiler:	['div', 'ptk-wys-block ptk-wys-spoiler'],
		hidden:		['div', 'ptk-hidden'],
		offtopic:	['div', 'ptk-offtopic'],
		mod:		['div', 'ptk-mod'],
		noparse:	['span', 'ptk-wys-noparse', true],
		attachment:	['span', 'ptk-wys-attach', true]
	};

	/**
	 * Escapes a text for HTML.
	 *
	 * @param {string} text
	 * @return {string}
	 */
	function escape(text) {
		return String(text)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	/**
	 * Writes the value of a BBCode attribute, in quotes when it holds spaces, quotes or brackets.
	 *
	 * @param {string} value
	 * @return {string}
	 */
	function attribute(value) {
		value = String(value);

		return /[\s"\]]/.test(value) ? '"' + value.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"' : value;
	}

	/**
	 * Gives back the ordinary spaces that the editor shows as non-breaking ones: code copied from a post must run.
	 *
	 * @param {string} text
	 * @return {string}
	 */
	function spaces(text) {
		return text.replace(/\u00a0/g, ' ');
	}

	/**
	 * Label shown above a block in the editor.
	 *
	 * @param {Object} labels
	 * @param {string} name
	 * @param {string} value
	 * @return {string}
	 */
	function label(labels, name, value) {
		if (name === 'spoiler') {
			return value || labels.spoiler;
		}
		if (name === 'mod' && value) {
			return labels.mod + ' – ' + value;
		}

		return labels[name] || '';
	}

	/**
	 * Teaches the BBCode format of SCEditor the BBCodes of phpBB and of the box.
	 *
	 * @param {Object} settings
	 */
	function setupFormat(settings) {
		var bbcode = window.sceditor.formats.bbcode;

		// BBCodes of SCEditor that phpBB does not have
		['left', 'center', 'right', 'justify', 'youtube', 'rtl', 'ltr', 'size', 'quote', 'code'].forEach(function (name) {
			bbcode.remove(name);
		});

		// [size] of phpBB is a percentage
		bbcode.set('size', {
			styles: { 'font-size': null },
			format: function (element, content) {
				var size = element.style.fontSize;

				return /%$/.test(size) ? '[size=' + parseInt(size, 10) + ']' + content + '[/size]' : content;
			},
			html: function (token, attrs, content) {
				var size = parseInt(attrs.defaultattr, 10);

				return size > 0 ? '<span style="font-size:' + size + '%">' + content + '</span>' : content;
			}
		});

		// [quote] of phpBB keeps its author, post, time and user attributes
		bbcode.set('quote', {
			tags: { blockquote: null },
			isInline: false,
			format: function (element, content) {
				var attrs = {};
				var text = '';

				try {
					attrs = JSON.parse(element.getAttribute('data-ptk-quote') || '{}');
				} catch (e) {
					attrs = {};
				}

				// Authors are always quoted, as phpBB writes them
				if (attrs.defaultattr) {
					text = '="' + String(attrs.defaultattr).replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"';
				}
				Object.keys(attrs).forEach(function (key) {
					if (key !== 'defaultattr' && /^[a-z_]+$/.test(key) && /^[\w.-]+$/.test(attrs[key])) {
						text += ' ' + key + '=' + attrs[key];
					}
				});

				return '[quote' + text + ']' + content + '[/quote]';
			},
			html: function (token, attrs, content) {
				var name = attrs.defaultattr ? settings.labels.wrote.replace('%s', attrs.defaultattr) : settings.labels.quote;

				return '<blockquote data-ptk-quote="' + escape(JSON.stringify(attrs)) + '" data-ptk-label="' + escape(name) + '">' +
					content + '</blockquote>';
			}
		});

		// [code] and [code=language]
		bbcode.set('code', {
			tags: { code: null },
			isInline: false,
			allowedChildren: ['#', '#newline'],
			format: function (element, content) {
				var language = element.getAttribute('data-ptk-attr');

				return '[code' + (language ? '=' + attribute(language) : '') + ']' + spaces(content) + '[/code]';
			},
			html: function (token, attrs, content) {
				var language = attrs.defaultattr || '';
				var extra = ' data-ptk-label="' + escape(settings.labels.code + (language ? ' – ' + language : '')) + '"';

				if (language) {
					extra += ' data-ptk-attr="' + escape(language) + '"';
				}

				return '<code' + extra + '>' + content + '</code>';
			}
		});

		// [list], [list=1], [list=a], [list=square] and [*]
		bbcode.set('ul', {
			format: function (element, content) {
				var type = element.style.listStyleType;

				return '[list' + (LIST_TYPE.test(type) ? '=' + type : '') + ']' + content + '[/list]';
			}
		});
		bbcode.set('ol', {
			format: function (element, content) {
				var type = element.getAttribute('type');

				return '[list=' + (LIST_NUMBERS.indexOf(type) !== -1 ? type : '1') + ']' + content + '[/list]';
			}
		});
		bbcode.set('list', {
			html: function (token, attrs, content) {
				var type = attrs.defaultattr || '';
				var number = LIST_NUMBERS[LIST_NAMES.indexOf(type.toLowerCase())] || type;

				if (LIST_NUMBERS.indexOf(number) !== -1) {
					return '<ol type="' + number + '">' + content + '</ol>';
				}

				return '<ul' + (LIST_TYPE.test(type) ? ' style="list-style-type:' + type + '"' : '') + '>' + content + '</ul>';
			}
		});
		bbcode.set('li', { format: '[*]{0}' });
		bbcode.set('*', { excludeClosing: true });

		// The new lines between the rows and the cells would show above the table
		['table', 'tr'].forEach(function (name) {
			bbcode.set(name, {
				html: function (token, attrs, content) {
					return '<' + name + '>' + content.replace(/(^|<\/t[rdh]>)(?:\s|<br \/>)+/g, '$1') + '</' + name + '>';
				}
			});
		});

		// [font] only takes the fonts of its list: a text pasted from another page keeps the font of the board
		bbcode.set('font', {
			format: function (element, content) {
				var font = (element.getAttribute('face') || element.style.fontFamily).split(',')[0].replace(/["']/g, '').trim().toLowerCase();
				var known = settings.known.indexOf('font') === -1 ? [] : FONTS.split(',').filter(function (name) {
					return name.toLowerCase() === font;
				});

				return known.length ? '[font=' + known[0] + ']' + content + '[/font]' : content;
			}
		});

		// SCEditor breaks the addresses that are not of the web, such as steam://: those that the board allows are kept aside
		var linkFormat = bbcode.get('url').format;
		var linkHtml = bbcode.get('url').html;

		bbcode.set('url', {
			format: function (element, content) {
				var address = element.getAttribute('data-ptk-url');

				return address ? '[url=' + address + ']' + content + '[/url]' : linkFormat.call(this, element, content);
			},
			html: function (token, attrs, content) {
				var address = attrs.defaultattr ? escape(attrs.defaultattr) : content;
				var scheme = /^([a-z][a-z0-9+.-]*):[^<>"]*$/i.exec(address);

				if (scheme && !/^(?:https?|ftp|mailto)$/i.test(scheme[1]) && settings.schemes.indexOf(scheme[1].toLowerCase()) !== -1) {
					return '<a href="#" data-ptk-url="' + address + '">' + content + '</a>';
				}

				return linkHtml.call(this, token, attrs, content);
			}
		});

		// [img] of phpBB has no size
		bbcode.set('img', {
			format: function (element) {
				var src = element.getAttribute('src') || '';

				// A picture pasted with its data has no address: phpBB would show the data as text
				return /^data:/i.test(src) ? '' : '[img]' + src + '[/img]';
			}
		});

		// [align=...] of the box, written by the alignment buttons
		if (settings.known.indexOf('align') !== -1) {
			bbcode.set('align', {
				styles: { 'text-align': ['left', 'center', 'right', 'justify'] },
				tags: { div: { align: ['left', 'center', 'right', 'justify'] } },
				isInline: false,
				format: function (element, content) {
					var align = element.style.textAlign || element.getAttribute('align');

					return '[align=' + align + ']' + content + '[/align]';
				},
				html: function (token, attrs, content) {
					var align = /^(left|center|right|justify)$/.test(attrs.defaultattr) ? attrs.defaultattr : 'left';

					return '<div style="text-align:' + align + '">' + content + '</div>';
				}
			});
		}

		Object.keys(ELEMENTS).forEach(function (name) {
			if (name !== 'attachment' && settings.known.indexOf(name) === -1) {
				return;
			}

			var element = ELEMENTS[name][0];
			var tags = {};

			tags[element] = { 'data-ptk': [name] };

			bbcode.set(name, {
				tags: tags,
				isInline: element !== 'div',
				format: function (node, content) {
					var value = node.getAttribute('data-ptk-attr');

					return '[' + name + (value ? '=' + attribute(value) : '') + ']' + (ELEMENTS[name][2] ? spaces(content) : content) + '[/' + name + ']';
				},
				html: function (token, attrs, content) {
					var value = attrs.defaultattr || '';
					var css = ELEMENTS[name][1].replace('{a}', value.replace(/[^a-z]/gi, ''));
					var extra = '';

					if (name === 'bgcolor' && /^#?[0-9a-z]+$/i.test(value)) {
						extra += ' style="background-color:' + value + '"';
					}
					if (name === 'abbr') {
						extra += ' title="' + escape(value) + '"';
					}
					if (name === 'dir' && /^(ltr|rtl)$/.test(value)) {
						extra += ' dir="' + value + '"';
					}
					if (name === 'attachment') {
						extra += ' contenteditable="false"';
					}
					if (['spoiler', 'hidden', 'offtopic', 'mod'].indexOf(name) !== -1) {
						extra += ' data-ptk-label="' + escape(label(settings.labels, name, value)) + '"';
					}
					if (value) {
						extra += ' data-ptk-attr="' + escape(value) + '"';
					}

					return '<' + element + ' data-ptk="' + name + '" class="' + css + '"' + extra + '>' + content + '</' + element + '>';
				}
			});

			// Content shown as written: no BBCode inside
			if (ELEMENTS[name][2]) {
				bbcode.set(name, { allowedChildren: ['#', '#newline'] });
			}
		});
	}

	/**
	 * Inserts BBCode around the selection. In the visual editor an empty pair of tags shows nothing, so without a
	 * selection a placeholder goes between them, ready to be typed over.
	 *
	 * @param {Object} editor
	 * @param {string} open
	 * @param {string} close
	 * @param {string} placeholder
	 */
	function wrap(editor, open, close, placeholder) {
		var helper = editor.getRangeHelper();

		if (close && placeholder && !editor.sourceMode() && helper.selectedHtml() === '') {
			editor.insert(open + placeholder + close);

			// Select the placeholder, which the caret follows
			var range = helper.selectedRange();
			var node = range ? range.startContainer : null;

			if (node && node.nodeType !== 3) {
				node = node.childNodes[range.startOffset - 1] || null;
			}
			if (node && node.nodeType === 3 && node.textContent.slice(-placeholder.length) === placeholder) {
				range.setStart(node, node.textContent.length - placeholder.length);
				range.setEnd(node, node.textContent.length);
				helper.selectRange(range);
			}
		} else {
			editor.insert(open, close || null);
		}
	}

	/**
	 * Opens a list of choices under a button of the toolbar.
	 *
	 * @param {Object}		editor
	 * @param {HTMLElement}	caller
	 * @param {string}		name		Name of the list, for its CSS class
	 * @param {Array}		choices		Label, callback and optional icon of each choice
	 */
	function dropDown(editor, caller, name, choices) {
		var content = document.createElement('div');

		choices.forEach(function (choice) {
			var link = document.createElement('a');

			link.href = '#';
			link.className = 'sceditor-ptk-option';
			if (choice[2]) {
				link.appendChild(icon(choice[2]));
			}
			link.appendChild(document.createTextNode(choice[0]));
			link.addEventListener('click', function (event) {
				event.preventDefault();
				editor.closeDropDown(true);
				choice[1]();
			});
			content.appendChild(link);
		});

		editor.createDropDown(caller, 'ptk-' + name, content);
	}

	/**
	 * Commands of the toolbar that write the BBCodes of phpBB and of the box.
	 *
	 * @param {Object} settings
	 */
	function setupCommands(settings) {
		var command = window.sceditor.command;

		/**
		 * A command that inserts BBCode around the selection, in both modes.
		 *
		 * @param {Function} run
		 * @return {Object}
		 */
		function both(run) {
			return { exec: run, txtExec: run };
		}

		['left', 'center', 'right', 'justify'].forEach(function (align) {
			command.set(align, { txtExec: ['[align=' + align + ']', '[/align]'] });
		});

		command.set('size', both(function (caller) {
			var editor = this;

			dropDown(editor, caller, 'size', settings.sizes.map(function (size) {
				return [size[1], function () {
					wrap(editor, '[size=' + size[0] + ']', '[/size]', size[1]);
				}];
			}));
		}));

		command.set('bulletlist', { txtExec: ['[list]\n[*]', '\n[/list]'] });
		command.set('orderedlist', { txtExec: ['[list=1]\n[*]', '\n[/list]'] });

		// One button for each BBCode of the box; a list when the BBCode takes a value from a fixed list
		settings.codes.forEach(function (code) {
			if (CORE_BUTTONS.indexOf(code.name) !== -1) {
				return;
			}

			command.set('ptk_' + code.name, both(function (caller) {
				var editor = this;
				var close = '[/' + code.name + ']';

				if (settings.choices[code.name]) {
					dropDown(editor, caller, code.name, settings.choices[code.name].map(function (choice) {
						return [choice[1], function () {
							wrap(editor, '[' + code.name + '=' + choice[0] + ']', close, choice[1]);
						}, (CHOICE_ICONS[code.name] || {})[choice[0]]];
					}));
				} else if (code.name === 'bgcolor') {
					command.get('color')._dropDown(editor, caller, function (color) {
						wrap(editor, '[bgcolor=' + color + ']', close, code.label);
					});
				} else if (code.name === 'abbr') {
					// Without its meaning, phpBB shows the tags as text
					var meaning = window.prompt(settings.labels.meaning, '');

					if (meaning) {
						wrap(editor, '[abbr=' + attribute(meaning) + ']', close, code.label);
					}
				} else {
					wrap(editor, code.open, code.close, code.label);
				}
			}));
			command.get('ptk_' + code.name).tooltip = code.label;
		});

		// Buttons of the board's own BBCodes, which phpBB shows above the text area
		boardButtons().forEach(function (button) {
			BOARD_TAGS['ptkboard' + button.id] = button.tag;

			command.set('ptkboard' + button.id, both(function () {
				window.bbstyle(button.id);
			}));
			command.get('ptkboard' + button.id).tooltip = button.title;
		});

		// Tools of the extension, which act from the button pressed
		Array.prototype.forEach.call(document.querySelectorAll('#format-buttons .ptk-tool'), function (button) {
			var tool = button.getAttribute('data-ptk-tool');

			TOOLS['ptktool_' + tool] = button;

			command.set('ptktool_' + tool, both(function (caller) {
				window.bryxfrPosttoolkit.run(tool, caller);
			}));
			command.get('ptktool_' + tool).tooltip = button.title;
		});
	}

	/**
	 * Buttons of the board's own BBCodes in the buttons of phpBB.
	 *
	 * @return {Array} ID in bbtags, tag and help text of each button
	 */
	function boardButtons() {
		var buttons = document.querySelectorAll('#format-buttons button[name^="addbbcode"]');

		return Array.prototype.filter.call(buttons, function (button) {
			return !button.matches(REPLACED);
		}).map(function (button) {
			return {
				id: parseInt(button.name.replace('addbbcode', ''), 10),
				tag: button.value,
				title: button.title || button.value
			};
		});
	}

	/**
	 * Buttons of the toolbar, following the BBCodes the member may use.
	 *
	 * @param {Object}	settings
	 * @param {DOMStringMap}	flags
	 * @return {string}
	 */
	function toolbar(settings, flags) {
		var offered = settings.codes.map(function (code) {
			return code.name;
		});

		function pick(list) {
			return list.filter(function (item) {
				return item[1];
			}).map(function (item) {
				return item[0];
			}).join(',');
		}

		var groups = [
			pick([['bold', true], ['italic', true], ['underline', true], ['strike', offered.indexOf('s') !== -1],
				['subscript', offered.indexOf('sub') !== -1], ['superscript', offered.indexOf('sup') !== -1]]),
			pick([['font', offered.indexOf('font') !== -1], ['size', true], ['color', true], ['removeformat', true]]),
			pick([['left', true], ['center', true], ['right', true], ['justify', true]].map(function (item) {
				return [item[0], offered.indexOf('align') !== -1];
			})),
			pick([['bulletlist', true], ['orderedlist', true], ['table', offered.indexOf('table') !== -1],
				['horizontalrule', offered.indexOf('hr') !== -1]]),
			pick([['ptktool_models', TOOLS.ptktool_models], ['quote', flags.quote === '1'], ['code', true]]),
			pick([['image', flags.img === '1'], ['ptktool_upload', TOOLS.ptktool_upload], ['ptktool_images', TOOLS.ptktool_images]]),
			pick([['link', flags.url === '1'], ['unlink', flags.url === '1'], ['email', flags.url === '1']])
		];

		// The BBCodes of the box, group by group, then those of the board
		Object.keys(settings.groups).forEach(function (group) {
			groups.push(pick(settings.codes.filter(function (code) {
				return code.group === group && CORE_BUTTONS.indexOf(code.name) === -1;
			}).map(function (code) {
				return ['ptk_' + code.name, true];
			})));
		});

		groups.push(Object.keys(BOARD_TAGS).join(','));
		groups.push('source,maximize');

		return groups.filter(function (group) {
			return group !== '';
		}).join('|');
	}

	/**
	 * Gives the editor and its content the colours of the page.
	 *
	 * @param {Object}		editor
	 * @param {HTMLElement}	container	Frame of the editor
	 * @param {HTMLElement}	textarea
	 */
	function colour(editor, container, textarea) {
		var body = editor.getBody();
		var page = window.getComputedStyle(textarea);

		container.style.setProperty('--ptk-ed-bg', page.backgroundColor);
		container.style.setProperty('--ptk-ed-fg', page.color);
		container.style.setProperty('--ptk-ed-border', page.borderTopColor);

		body.ownerDocument.documentElement.style.colorScheme = window.getComputedStyle(document.documentElement).colorScheme || 'normal';
		body.style.color = page.color;
		body.style.backgroundColor = page.backgroundColor;
	}

	/**
	 * Styles the content of the editor like the posts, in the colours of the page.
	 *
	 * @param {Object}		editor
	 * @param {HTMLElement}	container	Frame of the editor
	 * @param {HTMLElement}	textarea
	 * @param {string}		base		Address of the stylesheets of the extension
	 * @param {string}		version		Version of the assets
	 */
	function styleContent(editor, container, textarea, base, version) {
		var body = editor.getBody();
		var doc = body.ownerDocument;
		var page = window.getComputedStyle(textarea);
		var sheets = [base + 'posttoolkit.css'];
		var awesome = document.querySelector('link[href*="font-awesome"]');

		if (awesome) {
			sheets.unshift(awesome.href);
		}

		sheets.forEach(function (href) {
			var link = doc.createElement('link');

			link.rel = 'stylesheet';
			link.href = href + (href.indexOf('?') === -1 && version ? '?assets_version=' + version : '');
			doc.head.insertBefore(link, doc.head.querySelector('link'));
		});

		body.style.fontFamily = page.fontFamily;
		body.style.fontSize = page.fontSize;
		colour(editor, container, textarea);

		// Night Mode, or a style with a dark mode of its own, changes the colours of an open page by a class
		new MutationObserver(function () {
			colour(editor, container, textarea);
		}).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
	}

	/**
	 * Sends the functions of phpBB that write into the text area to the editor.
	 *
	 * @param {Object}		editor
	 * @param {HTMLElement}	textarea
	 */
	function bridge(editor, textarea) {
		var synced = textarea.value;

		function save() {
			editor.updateOriginal();
			synced = textarea.value;
			textarea.dispatchEvent(new Event('input'));
		}

		function load() {
			editor.val(textarea.value);
			synced = textarea.value;
		}

		/** Moves the caret after the quote or the attachment just inserted: what is typed next is not part of it */
		function leave() {
			var helper = editor.getRangeHelper();
			var range = editor.sourceMode() ? null : helper.selectedRange();
			var node = range ? range.startContainer : null;
			var inside = node && (node.nodeType === 1 ? node : node.parentNode).closest('blockquote, [data-ptk="attachment"]');

			if (inside) {
				// The caret needs a text to stand in; the editor drops this empty character
				var after = inside.ownerDocument.createTextNode('\u200B');

				if (inside.nodeName === 'BLOCKQUOTE' && inside.nextElementSibling && inside.nextElementSibling.nodeName === 'P') {
					inside.nextElementSibling.insertBefore(after, inside.nextElementSibling.firstChild);
				} else {
					inside.parentNode.insertBefore(after, inside.nextSibling);
				}
				range.setStart(after, 1);
				range.collapse(true);
				helper.selectRange(range);
			}
		}

		// Focus first: the editor puts the caret back where it was before the click outside
		window.insert_text = function (text, spaces) {
			editor.focus();
			editor.insert(spaces ? ' ' + text + ' ' : text);
			if (/\[\/(?:quote|attachment)\]\s*$/i.test(text)) {
				leave();
			}
		};

		window.bbfontstyle = function (open, close) {
			editor.focus();
			editor.insert(open, close || null);
		};

		window.bbstyle = function (number) {
			editor.focus();
			if (number === -1) {
				editor.insert('[*]');
			} else if (window.bbtags && window.bbtags[number]) {
				editor.insert(window.bbtags[number], window.bbtags[number + 1] || null);
			}
		};

		// Attachments renumber their BBCodes in the text area
		if (window.phpbb && window.phpbb.plupload && typeof window.phpbb.plupload.updateBbcode === 'function') {
			var update = window.phpbb.plupload.updateBbcode;

			window.phpbb.plupload.updateBbcode = function () {
				editor.updateOriginal();
				var before = textarea.value;

				update.apply(this, arguments);

				// Reloading moves the caret, so only when a BBCode changed, and then to the end
				if (textarea.value !== before) {
					load();

					if (!editor.sourceMode()) {
						var range = editor.getBody().ownerDocument.createRange();

						range.selectNodeContents(editor.getBody());
						range.collapse(false);
						editor.getRangeHelper().selectRange(range);
					}
				}
			};
		}

		editor.bind('valuechanged', save);

		// The smilies window writes into the text area directly
		window.addEventListener('focus', function () {
			if (textarea.value !== synced) {
				load();
			}
		});

		function remember() {
			try {
				window.localStorage.setItem(SOURCE_KEY, editor.sourceMode() ? '1' : '0');
			} catch (e) {
				// Storage turned off: the editor opens in its default mode
			}
		}

		// Ctrl+Enter sends the message, as in the text area of phpBB, which does it
		editor.getBody().ownerDocument.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
				event.preventDefault();
				event.stopPropagation();
				window.jQuery(textarea).trigger(window.jQuery.Event('keydown', { which: 13, ctrlKey: true }));
			}
		}, true);

		textarea.form.addEventListener('submit', function () {
			editor.updateOriginal();
			remember();
		}, true);
		window.addEventListener('pagehide', remember);
	}

	/**
	 * Attaches the files dropped on the message, as phpBB does on its own text area. What is moved inside the message
	 * stays there, and the images that the board hosts are taken before.
	 *
	 * @param {Array} surfaces	Document of the visual editor and text area of the BBCode mode
	 */
	function setupDrop(surfaces) {
		var uploader = window.phpbb && window.phpbb.plupload && window.phpbb.plupload.uploader;
		var inside = false;

		if (!uploader) {
			return;
		}

		surfaces.forEach(function (surface) {
			surface.addEventListener('dragstart', function () {
				inside = true;
			});
			surface.addEventListener('dragend', function () {
				inside = false;
			});
			surface.addEventListener('dragover', function (event) {
				if (!inside && Array.prototype.indexOf.call(event.dataTransfer.types, 'Files') !== -1) {
					event.preventDefault();
				}
			});
			surface.addEventListener('drop', function (event) {
				var files = Array.prototype.slice.call(event.dataTransfer.files);

				if (!inside && files.length) {
					event.preventDefault();
					uploader.addFile(files);
				}
				inside = false;
			});
		});
	}

	/**
	 * Removes from a pasted text what word processors add to it: a black colour, unreadable in a dark style, and the <b>
	 * without bold that Google Docs puts around the text.
	 *
	 * @param {string} html
	 * @return {string}
	 */
	function cleanPaste(html) {
		var page = new DOMParser().parseFromString(html, 'text/html');

		Array.prototype.forEach.call(page.querySelectorAll('b[style], strong[style]'), function (element) {
			if (/^(?:normal|400)$/.test(element.style.fontWeight)) {
				while (element.firstChild) {
					element.parentNode.insertBefore(element.firstChild, element);
				}
				element.parentNode.removeChild(element);
			}
		});
		Array.prototype.forEach.call(page.querySelectorAll('[style], font[color]'), function (element) {
			if (/^(?:black|windowtext|rgb\(0, 0, 0\))$/i.test(element.style.color)) {
				element.style.color = '';
			}
			if (/^(?:black|#0{3}|#0{6})$/i.test(element.getAttribute('color') || '')) {
				element.removeAttribute('color');
			}
		});

		return page.body.innerHTML;
	}

	/**
	 * Makes the toolbar usable from the keyboard: one stop with Tab, then the arrows, Enter and Space.
	 *
	 * @param {HTMLElement} container
	 */
	function setupKeyboard(container) {
		var toolbar = container.querySelector('.sceditor-toolbar');
		var buttons = Array.prototype.slice.call(toolbar.querySelectorAll('.sceditor-button'));

		toolbar.setAttribute('role', 'toolbar');
		buttons.forEach(function (button, index) {
			var tool = TOOLS[button.getAttribute('data-sceditor-command')];

			button.setAttribute('role', 'button');
			button.setAttribute('aria-label', button.title.split('\n')[0]);
			button.tabIndex = index === 0 ? 0 : -1;
			if (tool && tool.hasAttribute('aria-haspopup')) {
				button.setAttribute('aria-haspopup', tool.getAttribute('aria-haspopup'));
				button.setAttribute('aria-expanded', 'false');
			}
		});

		toolbar.addEventListener('keydown', function (event) {
			var index = buttons.indexOf(event.target);
			var last = buttons.length - 1;
			var next = {
				ArrowRight: index === last ? 0 : index + 1,
				ArrowLeft: index === 0 ? last : index - 1,
				Home: 0,
				End: last
			}[event.key];

			if (index === -1) {
				return;
			}

			if (next !== undefined) {
				event.preventDefault();
				buttons[next].focus();
			} else if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				event.target.click();
			}
		});

		// Tab comes back to the last button used
		toolbar.addEventListener('focusin', function (event) {
			if (buttons.indexOf(event.target) !== -1) {
				buttons.forEach(function (button) {
					button.tabIndex = button === event.target ? 0 : -1;
				});
			}
		});
	}

	/**
	 * Hides the buttons of phpBB: the toolbar of the editor has them all, the board's own BBCodes included.
	 */
	function hideButtons() {
		['format-buttons', 'colour_palette'].forEach(function (id) {
			var element = document.getElementById(id);

			// Styles show buttons with their own display: the hidden attribute is not enough
			if (element) {
				element.style.display = 'none';
			}
		});
	}

	function start() {
		var holder = document.getElementById('ptk-editor');
		var form = window.form_name ? document.forms[window.form_name] : null;
		var textarea = form ? form.elements[window.text_name || 'message'] : null;
		var source = false;

		if (!holder || !textarea || !window.sceditor) {
			return;
		}

		var settings = JSON.parse(holder.getAttribute('data-config'));
		var base = holder.getAttribute('data-css');
		var version = holder.getAttribute('data-version');

		try {
			source = window.localStorage.getItem(SOURCE_KEY) === '1';
		} catch (e) {
			source = false;
		}

		setupFormat(settings);
		setupCommands(settings);
		setupIcons();
		window.sceditor.locale.ptk = settings.locale;

		window.sceditor.create(textarea, {
			format: 'bbcode',
			icons: 'ptk',
			locale: 'ptk',
			style: base + 'editor_content.css' + (version ? '?assets_version=' + version : ''),
			toolbar: toolbar(settings, holder.dataset),
			fonts: FONTS,
			emoticonsEnabled: false,
			width: '100%',
			height: Math.max(textarea.offsetHeight, 320),
			resizeWidth: false,
			autoUpdate: true,
			startInSourceMode: source,
			bbcodeTrim: false,
			allowedAttributes: ['contenteditable']
		});

		var editor = window.sceditor.instance(textarea);
		var container = textarea.parentNode.querySelector('.sceditor-container');

		editor.bind('pasteraw', function (event) {
			if (event.detail.html) {
				event.detail.html = cleanPaste(event.detail.html);
			}
		});
		styleContent(editor, container, textarea, base, version);
		bridge(editor, textarea);
		setupKeyboard(container);
		hideButtons();

		if (window.bryxfrPosttoolkit) {
			window.bryxfrPosttoolkit.adopt(container, editor.getBody().ownerDocument);
		}
		setupDrop([editor.getBody().ownerDocument, container.querySelector('textarea')]);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
