<?php
/**
 *
 * Image Hosting. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_IMAGEHOST'			=> 'Hébergement d’images',
	'ACP_BRYXFR_IMAGEHOST_MANAGE'	=> 'Hébergement d’images',

	'LOG_BRYXFR_IMAGEHOST_SETTINGS'	=> '<strong>Réglages de l’hébergement d’images modifiés</strong>',
	'LOG_BRYXFR_IMAGEHOST_DELETED'	=> '<strong>Images hébergées supprimées</strong><br />» %d',
));
