<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_POSTTOOLKIT_SPOILER'			=> 'Spoiler',
	'BRYXFR_POSTTOOLKIT_HIDDEN'				=> 'Hidden content',
	'BRYXFR_POSTTOOLKIT_HIDDEN_LOCKED'		=> 'This content is shown to registered members only.',
	'BRYXFR_POSTTOOLKIT_HIDDEN_SHOWN'		=> 'Everybody would read the hidden content of this message: either BBCode is disabled, or [hidden] is not closed properly or is in a place where it does not work, for example between the rows of a table. Enable BBCode or move [hidden].',
	'BRYXFR_POSTTOOLKIT_OFFTOPIC'			=> 'Off-topic',
	'BRYXFR_POSTTOOLKIT_MOD'				=> 'Moderator note',

	'BRYXFR_POSTTOOLKIT_GROUP_TEXT'			=> 'Text',
	'BRYXFR_POSTTOOLKIT_GROUP_LAYOUT'		=> 'Layout',
	'BRYXFR_POSTTOOLKIT_GROUP_BLOCKS'		=> 'Blocks',

	'BRYXFR_POSTTOOLKIT_LABEL_S'			=> 'Strikethrough',
	'BRYXFR_POSTTOOLKIT_LABEL_SUB'			=> 'Subscript',
	'BRYXFR_POSTTOOLKIT_LABEL_SUP'			=> 'Superscript',
	'BRYXFR_POSTTOOLKIT_LABEL_HIGHLIGHT'	=> 'Highlight',
	'BRYXFR_POSTTOOLKIT_LABEL_BGCOLOR'		=> 'Background colour',
	'BRYXFR_POSTTOOLKIT_LABEL_FONT'			=> 'Font',
	'BRYXFR_POSTTOOLKIT_LABEL_FX'			=> 'Text effect',
	'BRYXFR_POSTTOOLKIT_LABEL_ICODE'		=> 'Inline code',
	'BRYXFR_POSTTOOLKIT_LABEL_KBD'			=> 'Keyboard key',
	'BRYXFR_POSTTOOLKIT_LABEL_ABBR'			=> 'Abbreviation',
	'BRYXFR_POSTTOOLKIT_LABEL_H1'			=> 'Heading 1',
	'BRYXFR_POSTTOOLKIT_LABEL_H2'			=> 'Heading 2',
	'BRYXFR_POSTTOOLKIT_LABEL_H3'			=> 'Heading 3',
	'BRYXFR_POSTTOOLKIT_LABEL_ALIGN'		=> 'Alignment',
	'BRYXFR_POSTTOOLKIT_LABEL_FLOAT'		=> 'Floating block',
	'BRYXFR_POSTTOOLKIT_LABEL_INDENT'		=> 'Indent',
	'BRYXFR_POSTTOOLKIT_LABEL_SCROLL'		=> 'Scrolling text',
	'BRYXFR_POSTTOOLKIT_LABEL_DIR'			=> 'Text direction',
	'BRYXFR_POSTTOOLKIT_LABEL_HR'			=> 'Horizontal line',
	'BRYXFR_POSTTOOLKIT_LABEL_BOX'			=> 'Message box',
	'BRYXFR_POSTTOOLKIT_LABEL_SPOILER'		=> 'Spoiler',
	'BRYXFR_POSTTOOLKIT_LABEL_HIDDEN'		=> 'Hidden from guests',
	'BRYXFR_POSTTOOLKIT_LABEL_OFFTOPIC'		=> 'Off-topic',
	'BRYXFR_POSTTOOLKIT_LABEL_MOD'			=> 'Moderator note',
	'BRYXFR_POSTTOOLKIT_LABEL_TABLE'		=> 'Table',
	'BRYXFR_POSTTOOLKIT_LABEL_NOPARSE'		=> 'No BBCode',

	'BRYXFR_POSTTOOLKIT_PREVIEW'			=> 'Live preview',
	'BRYXFR_POSTTOOLKIT_PREVIEW_FAILED'		=> 'The preview could not be shown.',
	'BRYXFR_POSTTOOLKIT_PREVIEW_TOO_FAST'	=> 'Too many previews. Please wait a minute.',
));
