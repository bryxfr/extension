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
	'ACP_BRYXFR_POSTTOOLKIT_EXPLAIN'			=> 'BBCodes added to those of phpBB. Their attributes only take values from fixed lists, colours or plain text: no free style, no address, no script. A BBCode that is not offered can no longer be used in new messages, but still shows in existing ones.',
	'ACP_BRYXFR_POSTTOOLKIT_EDITOR'				=> 'Editor',
	'ACP_BRYXFR_POSTTOOLKIT_WYSIWYG'			=> 'Visual editor',
	'ACP_BRYXFR_POSTTOOLKIT_WYSIWYG_EXPLAIN'	=> 'Members write in a visual editor (SCEditor) that shows the formatting, with a button to switch to BBCode. Without JavaScript, the usual text area of phpBB stays.',
	'ACP_BRYXFR_POSTTOOLKIT_PREVIEW'			=> 'Live preview',
	'ACP_BRYXFR_POSTTOOLKIT_PREVIEW_EXPLAIN'	=> 'Members can show, under the message, a preview updated while they write.',
	'ACP_BRYXFR_POSTTOOLKIT_CODES'				=> 'BBCodes',
	'ACP_BRYXFR_POSTTOOLKIT_USAGE'				=> 'Usage',
	'ACP_BRYXFR_POSTTOOLKIT_OFFERED'			=> 'Offered',
	'ACP_BRYXFR_POSTTOOLKIT_GROUPS'				=> 'Kept for these groups',
	'ACP_BRYXFR_POSTTOOLKIT_GROUPS_EXPLAIN'		=> 'Select no group to offer the BBCode to everyone. Hold Ctrl or Shift to select several groups.',
	'ACP_BRYXFR_POSTTOOLKIT_TAKEN'				=> 'The board has its own BBCode with this name: it is used instead.',

	'BRYXFR_POSTTOOLKIT_EXPLAIN_S'			=> 'Strikethrough text.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SUB'		=> 'Subscript, as in H₂O.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SUP'		=> 'Superscript, as in m².',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HIGHLIGHT'	=> 'Highlighted text.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_BGCOLOR'	=> 'Background colour, as a colour name or #code.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FONT'		=> 'Font among Arial, Arial Black, Comic Sans MS, Courier New, Georgia, Impact, Tahoma, Times New Roman, Trebuchet MS and Verdana.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FX'			=> 'Effect made with CSS only: glow, shadow, outline, blur (shown on hover), fade, mirror or upside down.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ICODE'		=> 'Code inside a sentence, shown as written.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_KBD'		=> 'Keyboard key, such as Ctrl.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ABBR'		=> 'Abbreviation with its meaning shown on hover.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H1'			=> 'Large heading inside a message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H2'			=> 'Medium heading inside a message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H3'			=> 'Small heading inside a message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ALIGN'		=> 'Alignment: left, center, right or justify.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FLOAT'		=> 'Block floating on the left or the right, text flowing around it.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_INDENT'		=> 'Indented paragraph.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SCROLL'		=> 'Text scrolling from right to left or upwards, paused on hover, still for visitors who ask for less motion.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_DIR'		=> 'Text written from left to right (ltr) or right to left (rtl).',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HR'			=> 'Horizontal line, without closing tag.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_BOX'		=> 'Coloured box: info, success, warning or error.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SPOILER'	=> 'Content folded until it is opened, with an optional title.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HIDDEN'		=> 'Content shown to registered members only. It is left out of the search index, quotes and texts to edit for guests and bots, and attachments placed inside it are not listed for them.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_OFFTOPIC'	=> 'Off-topic remark, shown in a lighter way.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_MOD'		=> 'Note from the moderation, with an optional name. Kept for administrators and global moderators when installed.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_TABLE'		=> 'Table made of [tr] rows holding [th] header cells and [td] cells.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_NOPARSE'	=> 'Text shown as written, BBCodes, smilies and links included.',
));
