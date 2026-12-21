<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_POSTMODELS'			=> 'Modèles de messages',
	'ACP_BRYXFR_POSTMODELS_MANAGE'	=> 'Modèles de messages',

	'LOG_BRYXFR_POSTMODELS_SETTINGS'	=> '<strong>Réglages des modèles de messages modifiés</strong>',
	'LOG_BRYXFR_POSTMODELS_ADDED'		=> '<strong>Modèle de message ajouté</strong><br />» %s',
	'LOG_BRYXFR_POSTMODELS_EDITED'		=> '<strong>Modèle de message modifié</strong><br />» %s',
	'LOG_BRYXFR_POSTMODELS_DELETED'		=> '<strong>Modèle de message supprimé</strong><br />» %s',
));
