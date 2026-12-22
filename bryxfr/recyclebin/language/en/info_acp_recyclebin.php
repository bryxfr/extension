<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_RECYCLEBIN'			=> 'Recycle bin',
	'LOG_BRYXFR_RECYCLEBIN_RESTORED'	=> '<strong>Restored item from the recycle bin</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_DELETED'	=> '<strong>Permanently erased item from the recycle bin</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_FILES_FAILED'	=> '<strong>Deletion cancelled: the attachments could not be copied to the recycle bin</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_FILES_LEFT'		=> '<strong>Recycle bin: some kept files could not be erased</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_RESTORE_INCOMPLETE'	=> '<strong>Recycle bin: incomplete restoration</strong><br />» %s',
));
