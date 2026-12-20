<?php

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, array(
	'ACP_BRYXFR_RECYCLEBIN'			=> 'Recycle bin',
	'LOG_BRYXFR_RECYCLEBIN_RESTORED'	=> '<strong>Item restored from the recycle bin</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_DELETED'	=> '<strong>Item permanently erased from the recycle bin</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_FILES_FAILED'	=> '<strong>Deletion cancelled: attached files not saved to the recycle bin</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_FILES_LEFT'		=> '<strong>Recycle bin: kept files could not be erased</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_RESTORE_INCOMPLETE'	=> '<strong>Recycle bin: incomplete restoration</strong><br />» %s',

	// Former keys (1.0.16 and earlier), kept for the admin log entries already recorded and the ACP category
	// created by migration v100 before v103 renames it.
	'ACP_RECYCLEBIN'	=> 'Recycle bin',
	'LOG_RECYCLEBIN_RESTORED'	=> '<strong>Item restored from the recycle bin</strong><br />» %s',
	'LOG_RECYCLEBIN_DELETED'	=> '<strong>Item permanently erased from the recycle bin</strong><br />» %s',
	'LOG_RECYCLEBIN_FILES_FAILED'	=> '<strong>Deletion cancelled: attached files not saved to the recycle bin</strong><br />» %s',
	'LOG_RECYCLEBIN_FILES_LEFT'	=> '<strong>Recycle bin: kept files could not be erased</strong><br />» %s',
	'LOG_RECYCLEBIN_RESTORE_INCOMPLETE'	=> '<strong>Recycle bin: incomplete restoration</strong><br />» %s',
));
