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
));
