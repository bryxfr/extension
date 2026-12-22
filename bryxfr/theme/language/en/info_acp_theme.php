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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_THEME'			=> 'Theme Editor',
	'ACP_BRYXFR_THEME_MANAGE'	=> 'Themes',

	'ACP_BRYXFR_THEME_THEMES'				=> 'Theme Editor',
	'ACP_BRYXFR_THEME_TAB_THEMES'			=> 'Themes',
	'ACP_BRYXFR_THEME_TAB_COLOURS'			=> 'Colours',
	'ACP_BRYXFR_THEME_TAB_IMAGES'			=> 'Images',
	'ACP_BRYXFR_THEME_TAB_STYLESHEETS'		=> 'CSS',
	'ACP_BRYXFR_THEME_TAB_SCRIPTS'			=> 'JavaScript',
	'ACP_BRYXFR_THEME_TAB_TEMPLATES'		=> 'Templates',

	'LOG_BRYXFR_THEME_CREATE'		=> '<strong>Theme created</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAME'		=> '<strong>Themes renamed</strong><br />» %s',
	'LOG_BRYXFR_THEME_DUPLICATE'	=> '<strong>Theme duplicated</strong><br />» %s',
	'LOG_BRYXFR_THEME_USE'			=> '<strong>Theme put in use</strong><br />» %s',
	'LOG_BRYXFR_THEME_DELETE'		=> '<strong>Theme deleted</strong><br />» %s',
	'LOG_BRYXFR_THEME_CHANGED'		=> '<strong>Theme changed</strong><br />» %1$s » %2$s: %3$s',

	// Entries of 1.0.1
	'LOG_BRYXFR_THEME_CREATED'		=> '<strong>Theme created</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAMED'		=> '<strong>Theme renamed</strong><br />» %1$s » %2$s',
	'LOG_BRYXFR_THEME_DELETED'		=> '<strong>Theme deleted</strong><br />» %s',
	'LOG_BRYXFR_THEME_USED'			=> '<strong>Theme put in use</strong><br />» %s',
	'LOG_BRYXFR_THEME_PUBLISHED'	=> '<strong>Theme draft published</strong><br />» %s',
	'LOG_BRYXFR_THEME_DISCARDED'	=> '<strong>Theme draft discarded</strong><br />» %s',
));
