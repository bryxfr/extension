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
	'BRYXFR_RECYCLEBIN_FILES_FAILED'	=> 'The attached files could not be copied to the recycle bin: the deletion was cancelled and nothing was removed. Please contact an administrator.',
));
