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
	'BRYXFR_POSTTOOLKIT_HISTORY'					=> 'Edit history',
	'BRYXFR_POSTTOOLKIT_HISTORY_BUTTON'				=> array(
		1	=> 'Edit history (%d earlier version)',
		2	=> 'Edit history (%d earlier versions)',
	),
	'BRYXFR_POSTTOOLKIT_HISTORY_TITLE'				=> 'Edit history: %s',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK_TO_POST'		=> 'Back to the post',
	'BRYXFR_POSTTOOLKIT_HISTORY_CURRENT'			=> 'Current version',
	'BRYXFR_POSTTOOLKIT_HISTORY_VERSION'			=> 'Version of %s',
	'BRYXFR_POSTTOOLKIT_HISTORY_WRITTEN'			=> 'Written on %1$s by %2$s',
	'BRYXFR_POSTTOOLKIT_HISTORY_REPLACED'			=> 'Replaced on %1$s by %2$s',
	'BRYXFR_POSTTOOLKIT_HISTORY_CHANGES'			=> 'Changes made by the next version',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE'			=> 'Restore this version',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE_CONFIRM'	=> 'Are you sure you want to restore this version? The current version will stay in the history.',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE_REASON'		=> 'Version of %s restored',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORED'			=> 'The version has been restored.',
	'BRYXFR_POSTTOOLKIT_HISTORY_CONFLICT'			=> 'The post was edited while you were reading its history. Read the history again before restoring a version.',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK'				=> '%sBack to the history%s',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK_POST'			=> '%sBack to the post%s',
	'BRYXFR_POSTTOOLKIT_HISTORY_NO_POST'			=> 'This post does not exist.',
	'BRYXFR_POSTTOOLKIT_HISTORY_NO_VERSION'			=> 'This version no longer exists.',
	'BRYXFR_POSTTOOLKIT_HISTORY_LOGIN'				=> 'You must be logged in to read the edit history of this post.',
));
