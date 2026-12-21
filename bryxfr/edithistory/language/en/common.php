<?php
/**
 *
 * Edit History. An extension for the phpBB Forum Software package.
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
	'BRYXFR_EDITHISTORY'					=> 'Edit history',
	'BRYXFR_EDITHISTORY_BUTTON'				=> array(
		1	=> 'Edit history (%d earlier version)',
		2	=> 'Edit history (%d earlier versions)',
	),
	'BRYXFR_EDITHISTORY_TITLE'				=> 'Edit history: %s',
	'BRYXFR_EDITHISTORY_BACK_TO_POST'		=> 'Back to the post',
	'BRYXFR_EDITHISTORY_CURRENT'			=> 'Current version',
	'BRYXFR_EDITHISTORY_VERSION'			=> 'Version of %s',
	'BRYXFR_EDITHISTORY_WRITTEN'			=> 'Written on %1$s by %2$s',
	'BRYXFR_EDITHISTORY_REPLACED'			=> 'Replaced on %1$s by %2$s',
	'BRYXFR_EDITHISTORY_CHANGES'			=> 'Changes made by the next version',
	'BRYXFR_EDITHISTORY_RESTORE'			=> 'Restore this version',
	'BRYXFR_EDITHISTORY_RESTORE_CONFIRM'	=> 'Restore this version? The current version stays in the history.',
	'BRYXFR_EDITHISTORY_RESTORE_REASON'		=> 'Version of %s restored',
	'BRYXFR_EDITHISTORY_RESTORED'			=> 'The version has been restored.',
	'BRYXFR_EDITHISTORY_CONFLICT'			=> 'The post was edited while you were reading its history. Read the history again before restoring a version.',
	'BRYXFR_EDITHISTORY_BACK'				=> '%sBack to the history%s',
	'BRYXFR_EDITHISTORY_BACK_POST'			=> '%sBack to the post%s',
	'BRYXFR_EDITHISTORY_NO_POST'			=> 'This post does not exist.',
	'BRYXFR_EDITHISTORY_NO_VERSION'			=> 'This version does not exist any more.',
	'BRYXFR_EDITHISTORY_LOGIN'				=> 'You must be logged in to read the edit history of this post.',

	'ACP_BRYXFR_EDITHISTORY'				=> 'Edit history',
	'ACP_BRYXFR_EDITHISTORY_AUTHOR'			=> 'Authors can read the history of their posts',
	'ACP_BRYXFR_EDITHISTORY_AUTHOR_EXPLAIN'	=> 'Moderators who can edit posts of a forum can always read and restore the earlier versions.',
	'ACP_BRYXFR_EDITHISTORY_MAX'			=> 'Versions kept per post',
	'ACP_BRYXFR_EDITHISTORY_MAX_EXPLAIN'	=> 'The oldest versions are deleted beyond this number.',
	'ACP_BRYXFR_EDITHISTORY_DAYS'			=> 'Keep versions for',
	'ACP_BRYXFR_EDITHISTORY_DAYS_EXPLAIN'	=> 'Versions replaced longer ago are deleted once a day. 0 keeps them without limit.',
));
