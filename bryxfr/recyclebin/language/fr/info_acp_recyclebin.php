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

	'ACP_BRYXFR_RECYCLEBIN'			=> 'Corbeille',
	'LOG_BRYXFR_RECYCLEBIN_RESTORED'	=> '<strong>Élément restauré depuis la corbeille</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_DELETED'	=> '<strong>Élément effacé définitivement de la corbeille</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_FILES_FAILED'	=> '<strong>Suppression annulée : fichiers joints non sauvegardés dans la corbeille</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_FILES_LEFT'		=> '<strong>Corbeille : fichiers gardés non effacés</strong><br />» %s',
	'LOG_BRYXFR_RECYCLEBIN_RESTORE_INCOMPLETE'	=> '<strong>Corbeille : restauration incomplète</strong><br />» %s',
));
