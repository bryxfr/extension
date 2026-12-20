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
	'BRYXFR_RECYCLEBIN_FILES_FAILED'	=> 'Les fichiers joints n’ont pas pu être copiés dans la corbeille : la suppression est annulée, rien n’a été effacé. Prévenez un administrateur.',
));
