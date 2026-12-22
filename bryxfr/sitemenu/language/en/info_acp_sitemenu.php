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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_SITEMENU'			=> 'Site Menu',
	'ACP_BRYXFR_SITEMENU_MANAGE'	=> 'Site Menu',

	'LOG_BRYXFR_SITEMENU_ADDED'		=> '<strong>Added site menu link</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_FULL'		=> '<strong>Added the pages of the board to the site menu</strong>',
	'LOG_BRYXFR_SITEMENU_EDITED'	=> '<strong>Edited site menu link</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_MOVED'		=> '<strong>Moved site menu link</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_DELETED'	=> '<strong>Deleted site menu link</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_SHOWN'		=> '<strong>Showed site menu link</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_HIDDEN'	=> '<strong>Hid site menu link</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_SETTINGS'	=> '<strong>Altered site menu settings</strong>',
));
