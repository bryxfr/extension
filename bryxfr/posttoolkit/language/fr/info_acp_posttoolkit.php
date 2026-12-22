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

	'LOG_BRYXFR_POSTTOOLKIT_SETTINGS'	=> '<strong>Modification des paramètres de Post Toolkit</strong>',

	'LOG_BRYXFR_POSTTOOLKIT_IMAGES_SETTINGS'	=> '<strong>Modification des paramètres des images de Post Toolkit</strong>',
	'LOG_BRYXFR_POSTTOOLKIT_IMAGES_DELETED'		=> '<strong>Suppression d’images importées avec Post Toolkit</strong><br />» Nombre d’images : %d',

	'LOG_BRYXFR_POSTTOOLKIT_MODELS_SETTINGS'	=> '<strong>Modification des paramètres des modèles de messages</strong>',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_ADDED'		=> '<strong>Ajout d’un modèle de message</strong><br />» %s',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_EDITED'		=> '<strong>Modification d’un modèle de message</strong><br />» %s',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_DELETED'		=> '<strong>Suppression d’un modèle de message</strong><br />» %s',
));
