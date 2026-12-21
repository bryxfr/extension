<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_THEME'			=> 'Theme Editor',
	'ACP_BRYXFR_THEME_MANAGE'	=> 'Themes',

	'LOG_BRYXFR_THEME_CREATED'		=> '<strong>Theme created</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAMED'		=> '<strong>Theme renamed</strong><br />» %1$s » %2$s',
	'LOG_BRYXFR_THEME_DELETED'		=> '<strong>Theme deleted</strong><br />» %s',
	'LOG_BRYXFR_THEME_USED'			=> '<strong>Theme put in use</strong><br />» %s',
	'LOG_BRYXFR_THEME_PUBLISHED'	=> '<strong>Theme draft published</strong><br />» %s',
	'LOG_BRYXFR_THEME_DISCARDED'	=> '<strong>Theme draft discarded</strong><br />» %s',
));
