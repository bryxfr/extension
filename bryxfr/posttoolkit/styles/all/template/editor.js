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

	/** Value between quotes, and opening tag of a BBCode that may have such values */
	var QUOTED_VALUE = /"(?:[^"\\\n]|\\.)*"|'(?:[^'\\\n]|\\.)*'/g;
	var QUOTED_TAG = /\[\w+(?:(?:=|\s+[\w-]+=)(?:"(?:[^"\\\n]|\\.)*"|'(?:[^'\\\n]|\\.)*'|[^\s"'\]][^\s\]]*))+\s*\]/g;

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

	/** Colours that [color] accepts: phpBB would show the tags of the others, such as oklch(), as text */
	var COLOURS = /^(?:#[0-9a-f]{3,8}|rgba?\([\d., ]+\)|[a-z]+)$/i;

	/** A colour whose red, green and blue are closer than this looks grey */
	var GREY = 48;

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
	 * is left as written. Blocks with a label show it through a CSS pseudo element, outside the text. A title is a
	 * paragraph: SCEditor takes out of it the blocks that phpBB would show there as text.
	 */
	var ELEMENTS = {
		highlight:	['mark', 'ptk-mark'],
		bgcolor:	['span', 'ptk-bgcolor'],
		fx:			['span', 'ptk-fx ptk-fx-{a}'],
		icode:		['span', 'ptk-icode', true],
		kbd:		['kbd', 'ptk-kbd', true],
		abbr:		['abbr', 'ptk-abbr'],
		h1:			['p', 'ptk-h ptk-h1'],
		h2:			['p', 'ptk-h ptk-h2'],
		h3:			['p', 'ptk-h ptk-h3'],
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
	 * Files attached to the message.
	 *
	 * @return {Array}
	 */
	function files() {
		return window.phpbb && window.phpbb.plupload && window.phpbb.plupload.data || [];
	}

	/**
	 * Undoing brings back an older text, not the files added or deleted since: their BBCodes take their present number, and
	 * those of the deleted files go.
	 *
	 * @param {Object} editor
	 */
	function renumber(editor) {
		var ids = files().map(function (file) {
			return String(file.attach_id);
		});
		var names = files().map(function (file) {
			return file.real_filename;
		});

		if (editor.sourceMode()) {
			var area = editor.getContentAreaContainer().nextSibling;
			var caret = editor.sourceEditorCaret();

			// Only the name tells a file in the BBCode
			area.value = area.value.replace(/\[attachment=(\d+)\](.*?)\[\/attachment\]/g, function (code, number, name) {
				var index = names[number] === name ? -1 : names.indexOf(name);

				return index === -1 ? code : '[attachment=' + index + ']' + name + '[/attachment]';
			});
			editor.sourceEditorCaret(caret);
			return;
		}

		Array.prototype.forEach.call(editor.getBody().querySelectorAll('[data-ptk-file]'), function (element) {
			var index = ids.indexOf(element.getAttribute('data-ptk-file'));

			if (index === -1) {
				element.parentNode.removeChild(element);
			} else {
				element.setAttribute('data-ptk-attr', JSON.stringify(String(index)));
			}
		});
	}

	function setupUndo() {
		var undo = window.sceditor.plugins.undo;

		// A page kept in the cache since an earlier version does not load it: the undo of the browser then remains
		if (!undo) {
			return;
		}

		window.sceditor.plugins.undo = function () {
			var plugin = this;
			var editor, init, input, ready;

			undo.call(plugin);
			init = plugin.init;
			input = plugin.signalInputEvent;
			ready = plugin.signalReady;
			plugin.init = function () {
				editor = this;
				init.call(editor);
			};

			// This history starts once the page is loaded, and fails at each letter written before
			delete plugin.signalInputEvent;
			plugin.signalReady = function () {
				ready.call(editor);
				plugin.signalInputEvent = input;
			};

			['undo', 'redo'].forEach(function (name) {
				var act = plugin[name];

				plugin[name] = function () {
					act();
					renumber(editor);

					return false;
				};
			});
		};
	}

	/** BBCodes of the titles */
	var TITLE = /^h[1-3]$/;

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
	 * Writes the value of a BBCode in an attribute of its element. SCEditor removes the attributes that hold --> or
	 * </style>, for example: < and > are written with their codes.
	 *
	 * @param {*} value
	 * @return {string}
	 */
	function pack(value) {
		return escape(JSON.stringify(value).replace(/</g, '\\u003c').replace(/>/g, '\\u003e'));
	}

	/**
	 * Reads a value written by pack().
	 *
	 * @param {HTMLElement} element
	 * @param {string} name
	 * @return {*} The value, or null
	 */
	function unpack(element, name) {
		try {
			return JSON.parse(element.getAttribute(name));
		} catch (e) {
			return null;
		}
	}

	/**
	 * Escapes a text shown by an attribute. For the same reason, invisible spaces go around its < and >.
	 *
	 * @param {string} text
	 * @return {string}
	 */
	function visible(text) {
		return escape(String(text).replace(/[<>]/g, '\u200b$&\u200b'));
	}

	/**
	 * Puts aside the brackets in the quoted values of the BBCodes, such as [quote="[Team] Bob"]: SCEditor ends a tag at its
	 * first bracket, even inside quotes. The two characters that take their place cannot be in a message.
	 *
	 * @param {string} text
	 * @return {string}
	 */
	function aside(text) {
		return text.replace(QUOTED_TAG, function (tag) {
			return tag.replace(QUOTED_VALUE, function (value) {
				return value.replace(/\[/g, '\ufffe').replace(/\]/g, '\uffff');
			});
		});
	}

	/**
	 * Puts back the brackets that aside() or attribute() took out.
	 *
	 * @param {string} text
	 * @return {string}
	 */
	function back(text) {
		return text.replace(/\ufffe/g, '[').replace(/\uffff/g, ']');
	}

	/**
	 * Writes the value of a BBCode attribute, in quotes when it holds spaces, quotes, backslashes, brackets or equal signs.
	 * Its brackets are put aside, for SCEditor that reads the message again.
	 *
	 * @param {string} value
	 * @return {string}
	 */
	function attribute(value) {
		value = String(value).replace(/\[/g, '\ufffe').replace(/\]/g, '\uffff');

		return /[\s"'\\=\ufffe\uffff]/.test(value) ? '"' + value.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"' : value;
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
	 * The BBCode of a list or of a code only keeps their items or their text. When one of them holds a hidden block in
	 * another place, [hidden] goes around it whole: what the editor shows as hidden is never published.
	 *
	 * @param {HTMLElement}	element	List or code
	 * @param {string}		text	Its BBCode
	 * @return {string}
	 */
	function keepHidden(element, text) {
		var lost = Array.prototype.some.call(element.querySelectorAll('[data-ptk="hidden"]'), function (block) {
			var holder = (block.closest('code') || block).parentNode;

			return element.nodeName === 'CODE' || holder.closest('li, ul, ol') === element;
		});

		return lost ? '[hidden]' + text + '[/hidden]' : text;
	}

	/**
	 * Gives a list to the items, and a table to the rows, that a block holds without them, such as those of
	 * [list][*]one[hidden][*]two[/hidden][/list]. The browser would take them out of the block, and out of a hidden one.
	 *
	 * @param {string} html
	 * @return {string}
	 */
	function keepItems(html) {
		[[/<(\/?)(?:([uo]l)|li)\b/g, 'ul'], [/<(\/?)(?:(table)|t[rhd])\b/g, 'table']].forEach(function (kind) {
			var depth = 0;
			var first = -1;

			html.replace(kind[0], function (tag, closing, holder, position) {
				if (holder) {
					depth += closing ? -1 : 1;
				} else if (!closing && !depth && first === -1) {
					first = position;
				}
			});

			if (first !== -1) {
				html = html.slice(0, first) + '<' + kind[1] + '>' + html.slice(first).replace(/<br \/><\/li>$/, '</li>') + '</' + kind[1] + '>';
			}
		});

		return html;
	}

	/**
	 * Gives a line of code to each item of a list and to each row of a table.
	 *
	 * @param {string} html
	 * @return {string}
	 */
	function keepLines(html) {
		return html.replace(/<\/?(?:[uo]l|table|tbody)\b[^>]*>/g, '').replace(/<(\/?)(?:li|tr)\b[^>]*>/g, '<$1div>').replace(/<\/t[hd]>/g, ' ');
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
	 * Format of the editor: the BBCode format of SCEditor, which also reads the brackets in the values.
	 */
	function Format() {
		var format = this;

		window.sceditor.formats.bbcode.call(format);

		['toHtml', 'fragmentToHtml', 'toSource', 'fragmentToSource'].forEach(function (name) {
			var convert = format[name];

			format[name] = function (text) {
				return back(convert.apply(format, [aside(text)].concat(Array.prototype.slice.call(arguments, 1))));
			};
		});
	}

	/**
	 * Teaches the BBCode format of SCEditor the BBCodes of phpBB and of the box.
	 *
	 * @param {Object} settings
	 */
	function setupFormat(settings) {
		var bbcode = window.sceditor.formats.bbcode;

		window.sceditor.formats.ptk = Format;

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

		// [quote] of phpBB keeps its author, and its other values: post, time, member, address
		bbcode.set('quote', {
			tags: { blockquote: null },
			isInline: false,
			format: function (element, content) {
				var attrs = unpack(element, 'data-ptk-quote') || {};
				var text = attrs.defaultattr ? '=' + attribute(attrs.defaultattr) : '';

				Object.keys(attrs).forEach(function (key) {
					if (key !== 'defaultattr' && /^[a-z_]+$/.test(key) && attrs[key]) {
						text += ' ' + key + '=' + attribute(attrs[key]);
					}
				});

				return '[quote' + text + ']' + content + '[/quote]';
			},
			html: function (token, attrs, content) {
				var name = !attrs.defaultattr ? settings.labels.quote : settings.labels.wrote.replace('%s', function () {
					return attrs.defaultattr;
				});

				return '<blockquote data-ptk-quote="' + pack(attrs) + '" data-ptk-label="' + visible(name) + '">' +
					content + '</blockquote>';
			}
		});

		// [code] and [code=language]
		bbcode.set('code', {
			tags: { code: null },
			isInline: false,
			allowedChildren: ['#', '#newline'],
			format: function (element, content) {
				var language = unpack(element, 'data-ptk-attr');

				return keepHidden(element, '[code' + (language ? '=' + attribute(language) : '') + ']' + spaces(content) + '[/code]');
			},
			html: function (token, attrs, content) {
				var language = attrs.defaultattr || '';
				var extra = ' data-ptk-label="' + visible(settings.labels.code + (language ? ' – ' + language : '')) + '"';

				if (language) {
					extra += ' data-ptk-attr="' + pack(language) + '"';
				}

				return '<code' + extra + '>' + content + '</code>';
			}
		});

		// SCEditor ignores the alignment of an item, of a cell and of a whole table, and writes the one of a list inside it.
		// Firefox writes it in an attribute
		function aligned(element, content) {
			var align = element.style.textAlign || element.getAttribute('align') || '';

			return settings.known.indexOf('align') !== -1 && /^(?:left|center|right|justify)$/.test(align) && /[^\s\u200b]/.test(content)
				? '[align=' + align + ']' + content + '[/align]' : content;
		}

		// [list], [list=1], [list=a], [list=square] and [*]
		bbcode.set('ul', {
			format: function (element, content) {
				var type = element.style.listStyleType;

				return aligned(element, keepHidden(element, '[list' + (LIST_TYPE.test(type) ? '=' + type : '') + ']' + content + '[/list]'));
			}
		});
		bbcode.set('ol', {
			format: function (element, content) {
				var type = element.getAttribute('type');

				return aligned(element, keepHidden(element, '[list=' + (LIST_NUMBERS.indexOf(type) !== -1 ? type : '1') + ']' + content + '[/list]'));
			}
		});
		bbcode.set('list', {
			html: function (token, attrs, content) {
				var type = attrs.defaultattr || '';
				var number = LIST_NUMBERS[LIST_NAMES.indexOf(type.toLowerCase())] || type;

				// A block before the first item goes in an item, as phpBB does: SCEditor would lose it
				content = content.replace(/^(?:\s|<br \/>)*(?=<(?:div|p|blockquote|code|table)\b)/, '<li>');

				if (LIST_NUMBERS.indexOf(number) !== -1) {
					return '<ol type="' + number + '">' + content + '</ol>';
				}

				return '<ul' + (LIST_TYPE.test(type) ? ' style="list-style-type:' + type + '"' : '') + '>' + content + '</ul>';
			}
		});
		bbcode.set('li', {
			format: function (element, content) {
				return '[*]' + aligned(element, content);
			}
		});
		['td', 'th'].forEach(function (name) {
			bbcode.set(name, {
				format: function (element, content) {
					return '[' + name + ']' + aligned(element, content) + '[/' + name + ']';
				}
			});
		});
		bbcode.set('table', {
			format: function (element, content) {
				return aligned(element, '[table]' + content + '[/table]');
			}
		});

		// An item written without its list, inside a quote or another block, ends with this block
		bbcode.set('*', {
			excludeClosing: true,
			closedBy: bbcode.get('*').closedBy.concat(['quote', 'align', 'th', 'td'].concat(Object.keys(ELEMENTS)).map(function (name) {
				return '/' + name;
			}))
		});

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

		// [email] of phpBB may also give the subject and the text of the message to send
		var emailHtml = bbcode.get('email').html;

		bbcode.set('email', {
			quoteType: attribute,
			html: function (token, attrs, content) {
				var message = pack({ subject: attrs.subject, body: attrs.body });

				return emailHtml.call(this, token, attrs, content).replace(/^<a/, function (tag) {
					return tag + ' data-ptk-email="' + message + '"';
				});
			}
		});

		// SCEditor breaks the addresses that are not of the web, such as steam://: those that the board allows are kept aside
		var linkHtml = bbcode.get('url').html;

		bbcode.set('url', {
			format: function (element, content) {
				var address = element.getAttribute('data-ptk-url') || element.getAttribute('href');

				if (/^mailto:/i.test(address)) {
					var message = unpack(element, 'data-ptk-email') || {};

					return '[email=' + attribute(address.slice(7)) + ['subject', 'body'].map(function (key) {
						return message[key] ? ' ' + key + '=' + attribute(message[key]) : '';
					}).join('') + ']' + content + '[/email]';
				}

				// A bracket would end the tag: phpBB writes them the same way in the address of the link
				return '[url=' + address.replace(/\[/g, '%5B').replace(/\]/g, '%5D') + ']' + content + '[/url]';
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
				// Firefox writes <p align="center">, whose style is -moz-center, and <center> has -webkit-center in Chrome
				styles: { 'text-align': ['left', 'center', 'right', 'justify', '-moz-left', '-moz-center', '-moz-right', '-webkit-left', '-webkit-center', '-webkit-right'] },
				isInline: false,
				format: function (element, content) {
					var align = window.sceditor.dom.getStyle(element, 'text-align').replace(/^-\w+-/, '');

					// phpBB does not read [align] in a title, nor between a list and its items: it goes around them
					return TITLE.test(element.getAttribute('data-ptk')) || /^[OU]L$/.test(element.nodeName) ? content : '[align=' + align + ']' + content + '[/align]';
				},
				html: function (token, attrs, content) {
					var align = /^(left|center|right|justify)$/.test(attrs.defaultattr) ? attrs.defaultattr : 'left';

					return '<div style="text-align:' + align + '">' + keepItems(content) + '</div>';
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
				isInline: !/^(?:div|p)$/.test(element),
				format: function (node, content) {
					var value = unpack(node, 'data-ptk-attr');
					var code = '[' + name + (value ? '=' + attribute(value) : '') + ']' + (ELEMENTS[name][2] ? spaces(content) : content) + '[/' + name + ']';

					return TITLE.test(name) ? aligned(node, code) : code;
				},
				html: function (token, attrs, content) {
					var value = attrs.defaultattr || '';
					var css = ELEMENTS[name][1].replace('{a}', value.replace(/[^a-z]/gi, ''));
					var extra = '';

					if (name === 'bgcolor' && /^#?[0-9a-z]+$/i.test(value)) {
						extra += ' style="background-color:' + value + '"';
					}
					if (name === 'abbr') {
						extra += ' title="' + visible(value) + '"';
					}
					if (name === 'dir' && /^(ltr|rtl)$/.test(value)) {
						extra += ' dir="' + value + '"';
					}
					if (name === 'attachment') {
						var file = files()[value];

						// The number of a file changes with the other files, its identifier does not: see renumber()
						extra += ' contenteditable="false"' + (file ? ' data-ptk-file="' + parseInt(file.attach_id, 10) + '"' : '');
					}
					if (['spoiler', 'hidden', 'offtopic', 'mod'].indexOf(name) !== -1) {
						extra += ' data-ptk-label="' + visible(label(settings.labels, name, value)) + '"';
					}
					if (value) {
						extra += ' data-ptk-attr="' + pack(value) + '"';
					}

					return '<' + element + ' data-ptk="' + name + '" class="' + css + '"' + extra + '>' + keepItems(content) + '</' + element + '>';
				}
			});

			// Content shown as written: no BBCode inside
			if (ELEMENTS[name][2]) {
				bbcode.set(name, { allowedChildren: ['#', '#newline'] });
			}
		});

		// A BBCode of the board that has the name of one of SCEditor stays as it is written, like its other BBCodes, when
		// SCEditor would lose its value or its content. The rows and the cells go with their table.
		var table = ['table', 'tr', 'th', 'td'];
		var written = ['font', 'hr'].concat(settings.valued).filter(function (name) {
			return settings.known.indexOf(name) === -1;
		});

		if (written.some(function (name) { return table.indexOf(name) !== -1; })) {
			written = written.concat(table);
		}
		written.forEach(function (name) {
			bbcode.remove(name);
		});
	}

	/**
	 * Ranges that a BBCode has to go around, one after the other, when the selection goes from an item of a list to another
	 * one or from a cell of a table to another one: taken as it is, it would take their text out of the list or of the table.
	 *
	 * @param {Object}	editor
	 * @param {boolean}	block	A block goes around a whole table or a whole list, another BBCode goes in each cell or item
	 * @return {Range[]} Empty when the selection is right as it is
	 */
	function selectedParts(editor, block) {
		var range = editor.sourceMode() ? null : editor.getRangeHelper().selectedRange();
		var holder = range && !range.collapsed ? range.commonAncestorContainer : null;

		if (!holder || !/^(?:[OU]L|TABLE|TBODY|TR)$/.test(holder.nodeName)) {
			return [];
		}

		var whole = holder.closest('ul, ol, table');
		var parts = [];
		var others = false;

		Array.prototype.forEach.call(whole.nodeName === 'TABLE' ? whole.querySelectorAll('td, th') : whole.children, function (element) {
			var part = range.cloneRange();

			if (element.parentNode.closest('ul, ol, table') !== whole) {
				return;
			}
			if (!range.intersectsNode(element)) {
				others = true;
				return;
			}
			if (!element.contains(range.startContainer)) {
				part.setStart(element, 0);
			}
			if (!element.contains(range.endContainer)) {
				part.setEnd(element, element.childNodes.length);
			}

			// A triple click selects up to the start of the next item: nothing of it is selected
			if (/[^\s\u200b]/.test(part) || part.cloneContents().querySelector('img, hr, [data-ptk]')) {
				parts.push(part);
			} else {
				others = others || !!element.textContent.trim();
			}
		});

		if (block && parts.length > 1) {
			if (others && whole.nodeName !== 'TABLE') {
				return [];
			}
			range.selectNode(whole);
			parts = [range];
		}

		return parts;
	}

	/**
	 * Around some items of a list, a block becomes a child of the list, where SCEditor would lose it: puts it in the item
	 * before it.
	 *
	 * @param {Object} editor
	 */
	function nestBlocks(editor) {
		var helper = editor.getRangeHelper();
		var blocks = editor.getBody().querySelectorAll('ul > div, ol > div, ul > p, ol > p, ul > blockquote, ol > blockquote, ul > code, ol > code, ul > table, ol > table');

		if (blocks.length) {
			helper.saveRange();
			Array.prototype.forEach.call(blocks, function (block) {
				var item = block.previousElementSibling;
				var emptied = block.nextElementSibling;

				if (!item || item.nodeName !== 'LI') {
					item = block.parentNode.insertBefore(block.ownerDocument.createElement('li'), block);
				}
				item.appendChild(block);

				if (emptied && /^(?:<br>)?$/.test(emptied.innerHTML)) {
					emptied.parentNode.removeChild(emptied);
				}
			});
			helper.restoreRange();
		}
	}

	/**
	 * Moves the caret after the link that it ends: Firefox would put what is typed next in the link.
	 *
	 * @param {Object} editor
	 */
	function leaveLink(editor) {
		var helper = editor.getRangeHelper();
		var range = editor.sourceMode() ? null : helper.selectedRange();
		var node = range && range.collapsed ? range.startContainer : null;
		var link = node && (node.nodeType === 1 ? node.childNodes[range.startOffset - 1] || node : node);
		var rest;

		link = link && (link.nodeType === 1 ? link : link.parentNode).closest('a');
		if (!link) {
			return;
		}

		rest = range.cloneRange();
		rest.setEndAfter(link);
		if (rest.toString() === '') {
			range.setStartAfter(link);
			range.collapse(true);
			helper.selectRange(range);
		}
	}

	/**
	 * Whether the selection is already in a BBCode of the text. The button pressed again, as the one of the bold text, then
	 * takes the caret out of it: what is typed next is ordinary text.
	 *
	 * @param {Object} editor
	 * @param {string} name
	 * @return {boolean}
	 */
	function inside(editor, name) {
		var helper = editor.getRangeHelper();
		var range = editor.sourceMode() ? null : helper.selectedRange();
		var node = range ? range.commonAncestorContainer : null;
		var holder = node && (node.nodeType === 1 ? node : node.parentNode).closest('[data-ptk="' + name + '"]');
		var part;

		if (holder && range.collapsed) {
			// The caret needs a text to stand in; the editor drops this empty character
			range.setStart(holder.parentNode.insertBefore(holder.ownerDocument.createTextNode('\u200B'), holder.nextSibling), 1);
			range.collapse(true);
			editor.focus();
			helper.selectRange(range);
		} else if (node && !holder) {
			// Firefox and Safari select around the element, not the text in it
			part = range.cloneContents().querySelector('[data-ptk="' + name + '"]');
			holder = part && part.textContent === range.toString();
		}

		return !!holder;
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
		var name = open.replace(/^\[(\w+).*$/, '$1');

		if (/^(?:highlight|icode|kbd|noparse)$/.test(name) && inside(editor, name)) {
			return;
		}

		var bbcode = window.sceditor.formats.bbcode.get(name);
		var parts = selectedParts(editor, !!bbcode && bbcode.isInline === false && !/^h[1-3]$/.test(name));

		if (parts.length) {
			parts.forEach(function (part) {
				helper.selectRange(part);
				editor.insert(open, close || null);
			});
		} else if (close && placeholder && !editor.sourceMode() && helper.selectedHtml() === '') {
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

		// Without a name, a screen reader says nothing of the colours
		var palette = command.get('color')._dropDown;

		command.set('color', {
			_dropDown: function (editor, caller, choose) {
				palette(editor, caller, choose);
				Array.prototype.forEach.call(caller.closest('.sceditor-container').querySelectorAll('.sceditor-color-option'), function (option) {
					option.title = option.getAttribute('data-color');
				});
			}
		});

		['link', 'email'].forEach(function (name) {
			var box = command.get(name)._dropDown;

			command.set(name, {
				_dropDown: function (editor, caller, insert) {
					box(editor, caller, function (address, text) {
						// phpBB takes an address without https:// for a page of the board
						if (name === 'link' && /^(?:www\.|[\w-]+(?:\.[\w-]+)*\.(?!php|html?)[a-z]{2,}(?:[\/?#:]|$))/i.test(address)) {
							address = 'https://' + address;
						}
						insert(address, text);
						leaveLink(editor);
					});
				}
			});
		});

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
						wrap(editor, '[abbr=' + back(attribute(meaning)) + ']', close, code.label);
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
		var sheets = [base + 'editor_content.css', base + 'posttoolkit.css'];
		var awesome = document.querySelector('link[href*="font-awesome"]');

		if (awesome) {
			sheets.splice(1, 0, awesome.href);
		}

		sheets.forEach(function (href) {
			var link = doc.createElement('link');

			link.rel = 'stylesheet';
			link.href = href + (href.indexOf('?') === -1 && version ? '?assets_version=' + version : '');
			// The frame would wait for a sheet of the screen, and lose what the member types meanwhile
			link.media = 'print';
			link.onload = function () {
				link.media = 'all';
			};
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
	 * @param {HTMLElement}	container
	 * @param {HTMLElement}	textarea
	 */
	function bridge(editor, container, textarea) {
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

		/** Moves the caret after the new line that ends the text just inserted: SCEditor leaves it before the last one */
		function nextLine() {
			var helper = editor.getRangeHelper();
			var range = editor.sourceMode() ? null : helper.selectedRange();
			var line = range && range.collapsed ? range.startContainer.childNodes[range.startOffset] : null;

			if (line && line.nodeName === 'BR' && !line.nextSibling && line.previousSibling && line.previousSibling.nodeName !== 'BR') {
				range.setStart(line.parentNode.appendChild(line.ownerDocument.createTextNode('\u200B')), 1);
				range.collapse(true);
				helper.selectRange(range);
			}
		}

		// Backspace at the start of a block takes its look off: its BBCode goes with it, and the next one joins the lines. A
		// selection that begins with the block, such as the sample text of a button, is only deleted, and a list stays a list
		var clearBlock = editor.clearBlockFormatting;

		editor.clearBlockFormatting = function (block) {
			var range = editor.getRangeHelper().selectedRange();

			if (block && range && (!range.collapsed || /^[OU]L$/.test(block.nodeName))) {
				block.ownerDocument.execCommand('delete');

				return editor;
			}

			['', '-attr', '-label', '-quote'].forEach(function (name) {
				if (block) {
					block.removeAttribute('data-ptk' + name);
				}
			});
			clearBlock.call(editor, block);
			// One step for Ctrl+Z
			editor.getBody().dispatchEvent(new InputEvent('input', { bubbles: true, inputType: 'formatRemove' }));

			return editor;
		};

		var rangeHelper = editor.getRangeHelper();
		var insertHtml = rangeHelper.insertHTML;
		var saveRange = rangeHelper.saveRange;
		var body = editor.getBody();
		var leaving = false;

		// When the message loses the focus just after a key, SCEditor marks the selection, and Firefox then gives the focus back
		// to the message: the first click on another field, on a smiley or in a list would be lost
		body.ownerDocument.addEventListener('blur', function (event) {
			leaving = event.target === body;
		}, true);
		body.addEventListener('blur', function () {
			leaving = false;
		});
		rangeHelper.saveRange = function () {
			if (!leaving) {
				saveRange.call(rangeHelper);
			}
		};

		rangeHelper.insertHTML = function (html, end) {
			var range = rangeHelper.selectedRange();
			var first = editor.getBody().firstChild;

			// SCEditor starts with the caret before the first paragraph: what is inserted there loses the spaces between its elements
			if (range && range.collapsed && range.startContainer === editor.getBody() && range.startOffset === 0 && first && first.nodeName === 'P') {
				range.setStart(first, 0);
				range.collapse(true);
				rangeHelper.selectRange(range);
			}

			// Buttons of SCEditor that put a quote or a code around the selection
			if (end && /^<(?:blockquote|code)>$/.test(html)) {
				selectedParts(editor, true).forEach(rangeHelper.selectRange);
				html += (html === '<code>' ? keepLines : keepItems)(rangeHelper.selectedHtml()) + end;
				end = '';
			}

			insertHtml.call(rangeHelper, html, end);
			nestBlocks(editor);
		};

		// Focus first: the editor puts the caret back where it was before the click outside
		window.insert_text = function (text, spaces) {
			editor.focus();
			// A browser drops an ordinary space at the end of a line: phpBB does not show a smiley stuck to the next word
			editor.insert(spaces ? ' ' + text + (editor.sourceMode() ? ' ' : '\u00a0') : text);
			if (/\[\/(?:quote|attachment)\]\s*$/i.test(text)) {
				leave();
			} else if (/\n$/.test(text)) {
				nextLine();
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
		if (window.phpbb && window.phpbb.plupload && typeof window.phpbb.plupload.update === 'function') {
			var update = window.phpbb.plupload.update;

			window.phpbb.plupload.update = function () {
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

		// Firefox puts the caret in the name of a file that begins or ends a line, where nothing can be typed or deleted
		editor.bind('selectionchanged', function () {
			var helper = editor.getRangeHelper();
			var range = helper.selectedRange();
			var node = range && range.collapsed ? range.startContainer : null;
			var file = node && (node.nodeType === 1 ? node : node.parentNode).closest('[data-ptk="attachment"]');

			if (file) {
				range.setStart(file.parentNode.insertBefore(file.ownerDocument.createTextNode('\u200B'), range.startOffset ? file.nextSibling : file), 1);
				range.collapse(true);
				helper.selectRange(range);
			}
		}, false, true);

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

		// Ctrl+Enter sends the message. phpBB clicks every button of the form for it, those that delete the attached files too
		[editor.getBody().ownerDocument, container].forEach(function (surface) {
			surface.addEventListener('keydown', function (event) {
				var button = textarea.form.querySelector('.default-submit-action') || textarea.form.elements.post;
				var typing = event.target.isContentEditable || event.target.nodeName === 'TEXTAREA';

				if (typing && event.key === 'Enter' && (event.ctrlKey || event.metaKey) && button) {
					event.preventDefault();
					event.stopPropagation();

					if (!event.repeat) {
						button.click();
					}
				}
			}, true);
		});

		// Enter at the end of a title starts a text under it, where SCEditor would add a line to the title
		editor.getBody().addEventListener('keydown', function (event) {
			var plain = event.key === 'Enter' && !event.isComposing && !event.shiftKey && !event.ctrlKey && !event.metaKey && !event.altKey;
			var range = plain ? rangeHelper.selectedRange() : null;
			var node = range && range.collapsed ? range.startContainer : null;
			var title = node && (node.nodeType === 1 ? node : node.parentNode).closest('.ptk-h');

			if (title) {
				var rest = range.cloneRange();

				rest.setEnd(title, title.childNodes.length);

				if (!/[^\s\u200b]/.test(rest) && !rest.cloneContents().querySelector('img, [data-ptk]')) {
					var line = title.nextElementSibling;

					event.preventDefault();

					// There may already be an empty line, which SCEditor adds after the last block of the message
					if (!line || line.nextElementSibling || line.innerHTML !== '<br>') {
						line = title.ownerDocument.createElement('p');
						line.appendChild(title.ownerDocument.createElement('br'));
						title.parentNode.insertBefore(line, title.nextSibling);
					}
					range.setStart(line, 0);
					range.collapse(true);
					rangeHelper.selectRange(range);
				}
			}
		});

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
	 * A text dropped on the message from another place takes the way of a pasted one, which cleans it.
	 *
	 * @param {Object} editor
	 */
	function setupTextDrop(editor) {
		var page = editor.getBody().ownerDocument;
		var inside = false;

		page.addEventListener('dragstart', function () {
			inside = true;
		});
		page.addEventListener('dragend', function () {
			inside = false;
		});
		page.addEventListener('drop', function (event) {
			var data = event.dataTransfer;
			var paste, place, range;

			if (!inside && !event.defaultPrevented && !data.files.length && data.getData('text/html')) {
				event.preventDefault();

				if (page.caretRangeFromPoint) {
					range = page.caretRangeFromPoint(event.clientX, event.clientY);
				} else if (page.caretPositionFromPoint && (place = page.caretPositionFromPoint(event.clientX, event.clientY))) {
					range = page.createRange();
					range.setStart(place.offsetNode, place.offset);
				}
				editor.focus();
				if (range) {
					editor.getRangeHelper().selectRange(range);
				}

				paste = new Event('paste', { bubbles: true, cancelable: true });
				paste.clipboardData = data;
				page.body.dispatchEvent(paste);
			}
			inside = false;
		});
	}

	/**
	 * Whether the colour of a pasted text is worth keeping. Black, white and the greys are only those of its page, unreadable
	 * in a dark or in a light style.
	 *
	 * @param {string} value
	 * @return {boolean}
	 */
	function isColour(value) {
		var parts = /^rgba?\((\d+), (\d+), (\d+)/.exec(value);

		if (parts) {
			parts = parts.slice(1).map(Number);

			return Math.max.apply(null, parts) - Math.min.apply(null, parts) >= GREY;
		}

		return COLOURS.test(value) && !/^(?:black|white|windowtext|silver|(?:dim|dark|light)?gr[ae]y)$/i.test(value);
	}

	/**
	 * Removes from a pasted text what comes from its page or its word processor: the colour of its ordinary text, and the
	 * <b> without bold that Google Docs puts around it. Links and pictures that phpBB would refuse go too.
	 *
	 * @param {string}			html
	 * @param {Object}			settings
	 * @param {DOMStringMap}	flags
	 * @return {string}
	 */
	function cleanPaste(html, settings, flags) {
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
			if (element.hasAttribute('color')) {
				element.style.color = element.getAttribute('color');
				element.removeAttribute('color');
			}
			if (!isColour(element.style.color)) {
				element.style.color = '';
			}
		});

		// phpBB shows the smilies and the emojis of a post with pictures: [img] would make them as wide as the message
		Array.prototype.forEach.call(page.querySelectorAll('img.smilies[alt], img.emoji[alt]'), function (element) {
			element.parentNode.replaceChild(page.createTextNode(element.alt), element);
		});

		// What a post hides stays hidden in the text copied from it, instead of the title of its block
		if (settings.codes.some(function (code) { return code.name === 'hidden'; })) {
			Array.prototype.forEach.call(page.querySelectorAll('.ptk-hidden:not([data-ptk])'), function (element) {
				var title = element.querySelector('.ptk-title');

				if (title) {
					title.parentNode.removeChild(title);
				}
				element.setAttribute('data-ptk', 'hidden');
			});
		}

		// The text of most pages is aligned on the left: a code around each paragraph would say nothing
		Array.prototype.forEach.call(page.querySelectorAll('[style*="text-align"], [align]'), function (element) {
			if (/^(?:left|start)$/i.test(element.style.textAlign || element.getAttribute('align')) && !element.parentNode.closest('[style*="text-align"], [align], center')) {
				element.style.textAlign = '';
				element.removeAttribute('align');
			}
		});

		// The code of a sentence is not a block, which would cut the sentence
		if (settings.codes.some(function (code) { return code.name === 'icode'; })) {
			Array.prototype.forEach.call(page.querySelectorAll('code'), function (element) {
				if (!element.closest('pre') && !/\n/.test(element.textContent) && !element.querySelector('br, div, p')) {
					var inline = page.createElement('span');

					inline.setAttribute('data-ptk', 'icode');
					inline.textContent = element.textContent.replace(/ (?= )/g, '\u00a0');
					element.parentNode.replaceChild(inline, element);
				}
			});
		}

		// [email] only takes an address, without the subject or the text of the message to send
		Array.prototype.forEach.call(page.querySelectorAll('a[href^="mailto:" i]'), function (element) {
			var address = /^mailto:([^\s?,;@]+@[^\s?,;@]+)/i.exec(element.getAttribute('href').replace(/%40/, '@'));

			if (address) {
				element.setAttribute('href', 'mailto:' + address[1]);
			} else {
				element.removeAttribute('href');
			}
		});

		// phpBB refuses the message with a link or a picture where they are not allowed, and shows as text the tags of those
		// whose address it does not accept, such as tel: or cid:
		Array.prototype.forEach.call(page.querySelectorAll('a[href], img[src]'), function (element) {
			var link = element.nodeName === 'A';
			var name = link ? 'href' : 'src';
			var scheme = /^\s*([a-z][a-z0-9+.-]*):/i.exec(element.getAttribute(name));
			var refused = (link ? flags.url : flags.img) !== '1' || (scheme && ['data'].concat(settings.schemes).indexOf(scheme[1].toLowerCase()) === -1);

			if (refused && !(link && scheme && scheme[1].toLowerCase() === 'mailto')) {
				element.removeAttribute(name);
			}
		});

		return page.body.innerHTML;
	}

	/**
	 * Makes the toolbar usable from the keyboard: one stop with Tab, then the arrows, Enter and Space. A screen reader says
	 * the state of the buttons.
	 *
	 * @param {Object}		editor
	 * @param {HTMLElement}	container
	 */
	function setupKeyboard(editor, container) {
		var toolbar = container.querySelector('.sceditor-toolbar');
		var buttons = Array.prototype.slice.call(toolbar.querySelectorAll('.sceditor-button'));

		/** Says the state of a button, which SCEditor only shows */
		function tell(button) {
			button.setAttribute('aria-disabled', button.classList.contains('disabled') ? 'true' : 'false');
			if (!button.hasAttribute('aria-haspopup')) {
				button.setAttribute('aria-pressed', button.classList.contains('active') ? 'true' : 'false');
			}
		}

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
			tell(button);
		});

		new MutationObserver(function (changes) {
			changes.forEach(function (change) {
				if (buttons.indexOf(change.target) !== -1) {
					tell(change.target);
				}
			});
		}).observe(toolbar, { attributes: true, attributeFilter: ['class'], subtree: true });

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

		// Escape closes the list or the form of a button, which takes the focus back. Enter sends this form, not the message.
		container.addEventListener('keydown', function (event) {
			var box = container.querySelector('.sceditor-dropdown');

			if (!box) {
				return;
			}

			if (event.key === 'Escape') {
				event.preventDefault();
				editor.closeDropDown();
				toolbar.querySelector('.sceditor-button[tabindex="0"]').focus();
			} else if (event.key === 'Enter' && !event.isComposing && event.target.matches('.sceditor-dropdown input[type="text"]')) {
				event.preventDefault();
				box.querySelector('.button').click();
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
	 * Keeps a format chosen for the text typed next: SCEditor marks the place of the caret in the text when a key is released
	 * and after a pause, which makes the browser forget this format.
	 *
	 * @param {Object} editor
	 */
	function keepFormat(editor) {
		var helper = editor.getRangeHelper();
		var execCommand = editor.execCommand;
		var hasSelection = helper.hasSelection;
		var waiting = null;

		editor.execCommand = function () {
			execCommand.apply(editor, arguments);
			waiting = helper.cloneSelected();
		};

		// SCEditor does not mark the caret when it finds no selection
		helper.hasSelection = function () {
			return hasSelection() && !(waiting && waiting.collapsed && helper.compare(waiting));
		};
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
		setupUndo();
		window.sceditor.locale.ptk = settings.locale;

		// SCEditor takes the text area again at each "pageshow", which also ends the first load: on a slow network, the member
		// writes already. Only the text that the browser puts back after its "Back" button is then taken
		var before = textarea.value;

		window.addEventListener('pageshow', function (event) {
			if (!event.persisted && (textarea.value === before || editor.val() !== loaded)) {
				event.stopImmediatePropagation();
			}
		});

		var room = textarea.offsetHeight;
		var writing = document.activeElement === textarea;

		window.sceditor.create(textarea, {
			format: 'ptk',
			plugins: 'undo',
			icons: 'ptk',
			locale: 'ptk',
			// Added by styleContent()
			style: '',
			toolbar: toolbar(settings, holder.dataset),
			fonts: FONTS,
			emoticonsEnabled: false,
			width: '100%',
			resizeWidth: false,
			rtl: window.getComputedStyle(textarea).direction === 'rtl',
			autoUpdate: true,
			startInSourceMode: source,
			bbcodeTrim: false,
			parserOptions: { quoteType: attribute },
			allowedAttributes: ['contenteditable']
		});

		var editor = window.sceditor.instance(textarea);
		var loaded = editor.val();
		var container = textarea.parentNode.querySelector('.sceditor-container');

		editor.bind('pasteraw', function (event) {
			if (event.detail.html) {
				event.detail.html = cleanPaste(event.detail.html, settings, holder.dataset);
			}
		});

		// A pasted text loses the BBCodes that the member may not use, but for those that a code shows: phpBB would refuse the message
		var refused = CORE_BUTTONS.filter(function (name) {
			return settings.known.indexOf(name) !== -1 && !settings.codes.some(function (code) {
				return code.name === name;
			});
		}).join('|').replace('table', 't(?:able|[rdh])');
		var tags = refused && new RegExp('(\\[(code|icode|kbd|noparse)\\b[^\\]]*\\][\\s\\S]*?\\[/\\2\\])|\\[/?(?:' + refused + ')(?:=[^\\]]*)?\\]', 'gi');

		editor.bind('paste', function (event) {
			// The new line after the last item of a list that has a font or a colour goes out of this item
			event.detail.val = event.detail.val.replace(/\n((?:\[\/(?:font|color|size|b|i|u)\])+\n\[\/list\])/g, '$1');

			if (tags) {
				event.detail.val = event.detail.val.replace(tags, '$1');
			}

			// SCEditor then removes the styles that the message already has, and Chrome loses the place of the caret
			setTimeout(function () {
				var range = editor.getRangeHelper().selectedRange();

				if (range) {
					editor.getRangeHelper().selectRange(range);
					leaveLink(editor);
				}
			});
		});
		styleContent(editor, container, textarea, base, version);
		bridge(editor, container, textarea);
		setupKeyboard(editor, container);
		keepFormat(editor);
		hideButtons();

		// The toolbar takes several rows on a narrow screen: the text keeps the height that it had
		editor.height(Math.max(320, container.querySelector('.sceditor-toolbar').offsetHeight + room));

		// A screen reader names the two views of the text, which phpBB leaves without a label
		if (holder.dataset.name) {
			container.querySelector('iframe').title = holder.dataset.name;
			container.querySelector('textarea').setAttribute('aria-label', holder.dataset.name);
		}

		if (window.bryxfrPosttoolkit) {
			window.bryxfrPosttoolkit.adopt(container, editor.getBody().ownerDocument);
		}
		setupDrop([editor.getBody().ownerDocument, container.querySelector('textarea')]);
		setupTextDrop(editor);

		// The option of SCEditor waits for the end of the page: the keys pressed until then would go to the hidden text area
		if (writing) {
			if (source) {
				container.querySelector('textarea').setSelectionRange(textarea.selectionStart, textarea.selectionEnd);
			}
			editor.focus();

			// The visual view drops the space at the end of a text
			if (!source && before.slice(-1) === ' ') {
				editor.getBody().ownerDocument.execCommand('insertText', false, ' ');
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
