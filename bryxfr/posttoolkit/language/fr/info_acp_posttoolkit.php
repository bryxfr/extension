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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_POSTTOOLKIT'			=> 'Post Toolkit',
	'ACP_BRYXFR_POSTTOOLKIT_MANAGE'		=> 'Post Toolkit',

	'LOG_BRYXFR_POSTTOOLKIT_SETTINGS'	=> '<strong>Réglages de Post Toolkit modifiés</strong>',

	'LOG_BRYXFR_POSTTOOLKIT_IMAGES_SETTINGS'	=> '<strong>Réglages de l’hébergement d’images modifiés</strong>',
	'LOG_BRYXFR_POSTTOOLKIT_IMAGES_DELETED'		=> '<strong>Images hébergées supprimées</strong><br />» %d',

	'LOG_BRYXFR_POSTTOOLKIT_MODELS_SETTINGS'	=> '<strong>Réglages des modèles de messages modifiés</strong>',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_ADDED'		=> '<strong>Modèle de message ajouté</strong><br />» %s',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_EDITED'		=> '<strong>Modèle de message modifié</strong><br />» %s',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_DELETED'		=> '<strong>Modèle de message supprimé</strong><br />» %s',
));
