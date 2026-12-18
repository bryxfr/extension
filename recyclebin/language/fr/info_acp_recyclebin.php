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
	'ACP_RECYCLEBIN'			=> 'Corbeille',
	'LOG_RECYCLEBIN_RESTORED'	=> '<strong>Élément restauré depuis la corbeille</strong><br />» %s',
	'LOG_RECYCLEBIN_DELETED'	=> '<strong>Élément effacé définitivement de la corbeille</strong><br />» %s',
	'LOG_RECYCLEBIN_FILES_FAILED'	=> '<strong>Suppression annulée : fichiers joints non sauvegardés dans la corbeille</strong><br />» %s',
	'LOG_RECYCLEBIN_FILES_LEFT'		=> '<strong>Corbeille : fichiers gardés non effacés</strong><br />» %s',
	'LOG_RECYCLEBIN_RESTORE_INCOMPLETE'	=> '<strong>Corbeille : restauration incomplète</strong><br />» %s',
));
