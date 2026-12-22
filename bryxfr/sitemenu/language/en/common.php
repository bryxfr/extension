<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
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
	'BRYXFR_SITEMENU'			=> 'Site menu',
	'BRYXFR_SITEMENU_NEW_TAB'	=> '%s (new tab)',
	'BRYXFR_SITEMENU_SUBMENU'	=> 'Sub-menu of “%s”',
	'BRYXFR_SITEMENU_TOGGLE'	=> 'Menu',
));
