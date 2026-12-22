<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_HOMEPAGE'				=> 'Panneau d’accueil',
	'ACP_BRYXFR_HOMEPAGE_SETTINGS'		=> 'Panneau d’accueil',
	'LOG_BRYXFR_HOMEPAGE_SETTINGS'		=> '<strong>Modification des paramètres du panneau d’accueil</strong>',
));
