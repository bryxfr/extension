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
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_MANAGE_EXPLAIN'	=> 'Templates are offered in the toolbar of the editor, and above the quick reply, to the members allowed to use them, in the order of this list. A template only fills in the message: the member can change it before sending it.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_ENABLED'			=> 'Enable post templates',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_ENABLED_EXPLAIN'	=> 'Two permissions say who may use them: “Can insert post templates” in the forum permissions and “Can insert post templates in private messages” in the user permissions.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_NONE'			=> 'There are no templates yet.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_PM_SHORT'		=> 'Private messages',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_DUPLICATE'		=> 'Duplicate',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_COPY_OF'			=> 'Copy of %s',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_PREVIEW_EXPLAIN'	=> 'Variables and fields are filled in with example values.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_SAMPLE'			=> 'Example %d',

	'ACP_BRYXFR_POSTTOOLKIT_MODELS_ADD'				=> 'Add a template',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_EDIT'			=> 'Edit a template',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_EDIT_EXPLAIN'	=> 'Write the text as in the editor of a post, with BBCodes, smilies, variables and fields to fill in.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_TITLE'			=> 'Title',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_CONTENT'			=> 'Text',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_CONTENT_EXPLAIN'	=> '<strong>Variables</strong>, replaced when the template is inserted, or left empty where they do not apply:<br />
		<code>{RECIPIENT_USERNAME}</code> member replied to: author of the quoted post, of the last post of the topic, or recipient of the private message,<br />
		<code>{POSTER_USERNAME}</code> or <code>{USERNAME}</code> member writing,<br />
		<code>{BOARD_NAME}</code> or <code>{SITE_NAME}</code>, and <code>{BOARD_URL}</code> board name and address,<br />
		<code>{FORUM_NAME}</code>, <code>{TOPIC_TITLE}</code> forum and topic,<br />
		<code>{FORUM_URL}</code>, <code>{TOPIC_URL}</code>, <code>{POST_URL}</code> addresses of the forum, topic and post replied to,<br />
		<code>{FORUM_LINK}</code>, <code>{TOPIC_LINK}</code>, <code>{POST_LINK}</code> the same as ready-made BBCode links,<br />
		<code>{CURRENT_DATE}</code> or <code>{DATE}</code>, <code>{CURRENT_TIME}</code> or <code>{TIME}</code> date and time in the member’s time zone.<br /><br />
		<strong>Fields to fill in</strong>: <code>{{Name}}</code> asks the member for a value before inserting the template (up to 20 names of 60 characters at most). A name used twice gets the same value. Values are inserted as text: they cannot open or close a BBCode. In an attribute, such as <code>[url={{Address}}]{{Title}}[/url]</code>, the value is put between quotes when needed.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_WHERE'				=> 'For whom and where',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_LEVEL'				=> 'Reserved for',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_LEVEL_EXPLAIN'		=> 'Moderators see the templates reserved for moderators in the forums they moderate. Administrators and founders see all the templates up to their level.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_PM'					=> 'Offer in private messages',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_PM_EXPLAIN'			=> 'Members also need the permission “Can insert post templates in private messages”.',

	'ACP_BRYXFR_POSTTOOLKIT_MODELS_ADDED'				=> 'The template has been added.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_EDITED'				=> 'The template has been updated.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_DELETED'				=> 'The template has been deleted.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_DELETE_CONFIRM'		=> 'Are you sure you want to delete the template “%s”?',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_EMPTY'				=> 'Enter a title and a text.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_TITLE_TOO_LONG'		=> 'The title must not exceed %d characters. A straight quotation mark, an ampersand or an angle bracket takes 4 to 6 of them, an emoji 9.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_CONTENT_TOO_LONG'	=> 'The text must not exceed %d characters.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_TITLE_EXISTS'		=> 'Another template already has this title.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_FOUNDERS_ONLY'		=> 'Only a founder can manage the templates reserved for founders.',
));
