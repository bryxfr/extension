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
	'ACP_RECYCLEBIN'			=> 'Recycle bin',
	'LOG_RECYCLEBIN_RESTORED'	=> '<strong>Item restored from the recycle bin</strong><br />» %s',
	'LOG_RECYCLEBIN_DELETED'	=> '<strong>Item permanently erased from the recycle bin</strong><br />» %s',
	'LOG_RECYCLEBIN_FILES_FAILED'	=> '<strong>Deletion cancelled: attached files not saved to the recycle bin</strong><br />» %s',
	'LOG_RECYCLEBIN_FILES_LEFT'		=> '<strong>Recycle bin: kept files could not be erased</strong><br />» %s',
	'LOG_RECYCLEBIN_RESTORE_INCOMPLETE'	=> '<strong>Recycle bin: incomplete restoration</strong><br />» %s',
));
