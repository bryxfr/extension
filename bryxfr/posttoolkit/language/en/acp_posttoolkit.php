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
	'ACP_BRYXFR_POSTTOOLKIT_IMAGES'				=> 'Images',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS'				=> 'Templates',
	'ACP_BRYXFR_POSTTOOLKIT_SETTINGS'			=> 'Settings',

	'ACP_BRYXFR_POSTTOOLKIT_EXPLAIN'			=> 'These BBCodes are added to those of phpBB. Their attributes only accept set values, colours or plain text, never a free style, an address or a script. A BBCode that is no longer offered cannot be used in new posts, but still shows in existing ones.',
	'ACP_BRYXFR_POSTTOOLKIT_EDITOR'				=> 'Editor',
	'ACP_BRYXFR_POSTTOOLKIT_WYSIWYG'			=> 'Visual editor',
	'ACP_BRYXFR_POSTTOOLKIT_WYSIWYG_EXPLAIN'	=> 'Members see the formatting while they write (SCEditor), with a button to switch to BBCode. Without JavaScript, the usual text area of phpBB is shown.',
	'ACP_BRYXFR_POSTTOOLKIT_PREVIEW'			=> 'Live preview',
	'ACP_BRYXFR_POSTTOOLKIT_PREVIEW_EXPLAIN'	=> 'Members can show, below their message, a preview updated while they write.',
	'ACP_BRYXFR_POSTTOOLKIT_CODES'				=> 'BBCodes',
	'ACP_BRYXFR_POSTTOOLKIT_USAGE'				=> 'Usage',
	'ACP_BRYXFR_POSTTOOLKIT_OFFERED'			=> 'Offered',
	'ACP_BRYXFR_POSTTOOLKIT_GROUPS'				=> 'Reserved for these groups',
	'ACP_BRYXFR_POSTTOOLKIT_GROUPS_EXPLAIN'		=> 'Select no group to offer the BBCode to everyone. Hold Ctrl (Cmd on a Mac) to select several groups.',
	'ACP_BRYXFR_POSTTOOLKIT_EVERYONE'			=> 'Everyone',
	'ACP_BRYXFR_POSTTOOLKIT_TAKEN'				=> 'The board already has its own BBCode with this name: that one is used.',

	'BRYXFR_POSTTOOLKIT_EXPLAIN_S'			=> 'Strikethrough text.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SUB'		=> 'Subscript, as in H₂O.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SUP'		=> 'Superscript, as in m².',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HIGHLIGHT'	=> 'Highlighted text.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_BGCOLOR'	=> 'Background colour, given as an English name or a code such as #ffcc00.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FONT'		=> 'Font among Arial, Arial Black, Comic Sans MS, Courier New, Georgia, Impact, Tahoma, Times New Roman, Trebuchet MS and Verdana.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FX'			=> 'Text effect: glow, shadow, outline, blur (sharp on hover), fade, mirror or upside down.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ICODE'		=> 'Code inside a sentence, shown as written.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_KBD'		=> 'Keyboard key, such as Ctrl.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ABBR'		=> 'Abbreviation with its meaning shown on hover.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H1'			=> 'Large heading inside a message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H2'			=> 'Medium heading inside a message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H3'			=> 'Small heading inside a message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ALIGN'		=> 'Alignment: left, center, right or justify.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FLOAT'		=> 'Block placed on the left or the right, with the text flowing around it.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_INDENT'		=> 'Indented paragraph.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SCROLL'		=> 'Text scrolling to the left or upwards. It pauses on hover and stays still for visitors who asked their device for less motion.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_DIR'		=> 'Text written from left to right (ltr) or right to left (rtl).',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HR'			=> 'Horizontal line, without a closing tag.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_BOX'		=> 'Coloured box: info, success, warning or error.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SPOILER'	=> 'Content hidden until it is opened, with an optional title.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HIDDEN'		=> 'Content shown to registered members only. Guests and bots do not see it in quotes or texts to edit either; when it holds an attachment, none of the attachments of the post are shown to them. The native search index of phpBB leaves it out.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_OFFTOPIC'	=> 'Off-topic remark, shown in a lighter way.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_MOD'		=> 'Note from the moderation team, with an optional name. After installation, it is reserved for administrators and global moderators.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_TABLE'		=> 'Table made of [tr] rows, which hold [th] header cells and [td] cells.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_NOPARSE'	=> 'Text shown as written, BBCodes, smilies and links included.',

	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS'						=> 'Mentions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_EXPLAIN'				=> 'A member named in a post with @name gets a notification, and the name links to their profile.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED'				=> 'Enable mentions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED_EXPLAIN'		=> 'Members with the permission can write @name, or @"name with spaces", to mention a member and send them a notification. When disabled, existing mentions still link to the profiles but no longer send notifications.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS'				=> 'Characters to type before suggestions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS_EXPLAIN'		=> 'Number of characters to type after @ before members are suggested. Raise it on large boards.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS'			=> 'Number of suggestions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS_EXPLAIN'	=> 'Maximum number of members suggested at once.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST'				=> 'Members mentioned per post',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST_EXPLAIN'		=> 'Beyond this number, further names stay plain text and send no notification.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR'				=> 'Members notified per hour',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR_EXPLAIN'		=> 'Maximum number of members one author can notify in an hour. Beyond this number, mentions still link to the profiles but send no notification until the hour is over.',

	'ACP_BRYXFR_POSTTOOLKIT_HISTORY'					=> 'Edit history',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_EXPLAIN'			=> 'Earlier versions of the posts, with the changes from one to the next.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED'			=> 'Keep the edit history',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED_EXPLAIN'	=> 'Each time a post is edited, the version it replaces is kept. Moderators who can edit the posts of a forum can read and restore the earlier versions; guests and bots never see them. When disabled, new edits are no longer kept and nobody can read the history, but the versions already kept stay in the database.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR'				=> 'Let authors read the history of their posts',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR_EXPLAIN'		=> 'Authors can read the earlier versions, but not restore them.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX'				=> 'Versions kept per post',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX_EXPLAIN'		=> 'Beyond this number, the oldest versions are deleted.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS'				=> 'Retention period',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS_EXPLAIN'		=> 'Versions replaced longer ago are deleted once a day. Enter 0 for no limit.',
));
