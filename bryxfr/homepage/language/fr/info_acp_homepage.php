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
	'ACP_BRYXFR_HOMEPAGE'				=> 'Home Panel',
	'ACP_BRYXFR_HOMEPAGE_SETTINGS'		=> 'Réglages',
	'LOG_BRYXFR_HOMEPAGE_SETTINGS'		=> '<strong>Réglages du panneau d’accueil modifiés</strong>',
));
