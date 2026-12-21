<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_POSTMODELS_MANAGE_EXPLAIN'	=> 'Templates are offered above the message editor, in the order of this list, to members allowed to use them. Inserting a template only fills in the message: the member can change it before sending.',
	'ACP_BRYXFR_POSTMODELS_SETTINGS'		=> 'Settings',
	'ACP_BRYXFR_POSTMODELS_ENABLED'			=> 'Offer post templates',
	'ACP_BRYXFR_POSTMODELS_ENABLED_EXPLAIN'	=> 'Who may use them is set by the “Can insert post templates” forum permission and, for private messages, by the user permission of the same name.',
	'ACP_BRYXFR_POSTMODELS_NONE'			=> 'There are no templates yet.',
	'ACP_BRYXFR_POSTMODELS_PM_SHORT'		=> 'Private messages',

	'ACP_BRYXFR_POSTMODELS_ADD'				=> 'Add a template',
	'ACP_BRYXFR_POSTMODELS_EDIT'			=> 'Edit a template',
	'ACP_BRYXFR_POSTMODELS_EDIT_EXPLAIN'	=> 'Write the text as in the message editor, with BBCodes, smilies, variables and fields to fill in.',
	'ACP_BRYXFR_POSTMODELS_TEMPLATE'		=> 'Template',
	'ACP_BRYXFR_POSTMODELS_TITLE'			=> 'Title',
	'ACP_BRYXFR_POSTMODELS_CONTENT'			=> 'Text',
	'ACP_BRYXFR_POSTMODELS_CONTENT_EXPLAIN'	=> '<strong>Variables</strong>, replaced when the template is inserted, or left empty where they do not apply:<br />
		<code>{USERNAME}</code> member writing, <code>{SITE_NAME}</code> and <code>{BOARD_URL}</code> board name and address,<br />
		<code>{FORUM_NAME}</code> and <code>{FORUM_URL}</code> forum, <code>{TOPIC_TITLE}</code> and <code>{TOPIC_URL}</code> topic being replied to,<br />
		<code>{DATE}</code> and <code>{TIME}</code> date and time in the member’s time zone.<br /><br />
		<strong>Fields to fill in</strong>: <code>{{Name}}</code> asks the member for a value before inserting the template (up to 20 names of 60 characters at most). A name used twice gets the same value.',
	'ACP_BRYXFR_POSTMODELS_WHERE'			=> 'Who and where',
	'ACP_BRYXFR_POSTMODELS_LEVEL'			=> 'Kept for',
	'ACP_BRYXFR_POSTMODELS_LEVEL_EXPLAIN'	=> 'Moderators see the templates kept for moderators in the forums they moderate; administrators and founders see all the templates up to their level.',
	'ACP_BRYXFR_POSTMODELS_FORUMS'			=> 'Forums',
	'ACP_BRYXFR_POSTMODELS_FORUMS_EXPLAIN'	=> 'Select none to offer the template in all forums. Hold Ctrl or Shift to select several forums.',
	'ACP_BRYXFR_POSTMODELS_FORUMS_ALL'		=> 'All forums',
	'ACP_BRYXFR_POSTMODELS_FORUMS_GONE'		=> 'Deleted forums only',
	'ACP_BRYXFR_POSTMODELS_PM'				=> 'Offer in private messages',
	'ACP_BRYXFR_POSTMODELS_PM_EXPLAIN'		=> 'Members also need the permission to insert templates in private messages.',

	'ACP_BRYXFR_POSTMODELS_ADDED'			=> 'The template has been added.',
	'ACP_BRYXFR_POSTMODELS_EDITED'			=> 'The template has been updated.',
	'ACP_BRYXFR_POSTMODELS_DELETED'			=> 'The template has been deleted.',
	'ACP_BRYXFR_POSTMODELS_DELETE_CONFIRM'	=> 'Are you sure you want to delete the template “%s”?',
	'ACP_BRYXFR_POSTMODELS_EMPTY'			=> 'Enter a title and a text.',
	'ACP_BRYXFR_POSTMODELS_TITLE_TOO_LONG'	=> 'The title may not be longer than %d characters.',
	'ACP_BRYXFR_POSTMODELS_CONTENT_TOO_LONG'	=> 'The text may not be longer than %d characters.',
	'ACP_BRYXFR_POSTMODELS_TITLE_EXISTS'	=> 'Another template already has this title.',
	'ACP_BRYXFR_POSTMODELS_FOUNDERS_ONLY'	=> 'Only a founder may handle templates kept for founders.',
));
