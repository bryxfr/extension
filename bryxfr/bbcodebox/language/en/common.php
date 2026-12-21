<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, array(
	'BRYXFR_BBCB_SPOILER'			=> 'Spoiler',
	'BRYXFR_BBCB_HIDDEN'			=> 'Hidden content',
	'BRYXFR_BBCB_HIDDEN_LOCKED'		=> 'This content is shown to registered members only.',
	'BRYXFR_BBCB_OFFTOPIC'			=> 'Off-topic',
	'BRYXFR_BBCB_MOD'				=> 'Moderator note',

	'BRYXFR_BBCB_GROUP_TEXT'		=> 'Text',
	'BRYXFR_BBCB_GROUP_LAYOUT'		=> 'Layout',
	'BRYXFR_BBCB_GROUP_BLOCKS'		=> 'Blocks',

	'BRYXFR_BBCB_LABEL_S'			=> 'Strikethrough',
	'BRYXFR_BBCB_LABEL_SUB'			=> 'Subscript',
	'BRYXFR_BBCB_LABEL_SUP'			=> 'Superscript',
	'BRYXFR_BBCB_LABEL_HIGHLIGHT'	=> 'Highlight',
	'BRYXFR_BBCB_LABEL_BGCOLOR'		=> 'Background colour',
	'BRYXFR_BBCB_LABEL_FONT'		=> 'Font',
	'BRYXFR_BBCB_LABEL_FX'			=> 'Text effect',
	'BRYXFR_BBCB_LABEL_ICODE'		=> 'Inline code',
	'BRYXFR_BBCB_LABEL_KBD'			=> 'Keyboard key',
	'BRYXFR_BBCB_LABEL_ABBR'		=> 'Abbreviation',
	'BRYXFR_BBCB_LABEL_H1'			=> 'Heading 1',
	'BRYXFR_BBCB_LABEL_H2'			=> 'Heading 2',
	'BRYXFR_BBCB_LABEL_H3'			=> 'Heading 3',
	'BRYXFR_BBCB_LABEL_ALIGN'		=> 'Alignment',
	'BRYXFR_BBCB_LABEL_FLOAT'		=> 'Float',
	'BRYXFR_BBCB_LABEL_INDENT'		=> 'Indent',
	'BRYXFR_BBCB_LABEL_SCROLL'		=> 'Scrolling text',
	'BRYXFR_BBCB_LABEL_DIR'			=> 'Text direction',
	'BRYXFR_BBCB_LABEL_HR'			=> 'Horizontal line',
	'BRYXFR_BBCB_LABEL_BOX'			=> 'Message box',
	'BRYXFR_BBCB_LABEL_SPOILER'		=> 'Spoiler',
	'BRYXFR_BBCB_LABEL_HIDDEN'		=> 'Hidden from guests',
	'BRYXFR_BBCB_LABEL_OFFTOPIC'	=> 'Off-topic',
	'BRYXFR_BBCB_LABEL_MOD'			=> 'Moderator note',
	'BRYXFR_BBCB_LABEL_TABLE'		=> 'Table',
	'BRYXFR_BBCB_LABEL_NOPARSE'		=> 'No BBCode',

	'BRYXFR_BBCB_PREVIEW'			=> 'Live preview',
	'BRYXFR_BBCB_PREVIEW_FAILED'	=> 'The preview could not be shown.',
	'BRYXFR_BBCB_PREVIEW_TOO_FAST'	=> 'Too many previews. Please wait a minute.',
));
