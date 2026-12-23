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
	'ACP_BRYXFR_THEME_TAB_SCHEDULE'			=> 'Schedule',
	'ACP_BRYXFR_THEME_TAB_COLOURS'			=> 'Workshop',
	'ACP_BRYXFR_THEME_TAB_IMAGES'			=> 'Images',
	'ACP_BRYXFR_THEME_TAB_STYLESHEETS'		=> 'CSS',
	'ACP_BRYXFR_THEME_TAB_SCRIPTS'			=> 'JavaScript',
	'ACP_BRYXFR_THEME_TAB_TEMPLATES'		=> 'Templates',

	'LOG_BRYXFR_THEME_CREATE'		=> '<strong>Created theme</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAME'		=> '<strong>Renamed themes</strong><br />» %s',
	'LOG_BRYXFR_THEME_DUPLICATE'	=> '<strong>Duplicated theme</strong><br />» %s',
	'LOG_BRYXFR_THEME_IMPORT'		=> '<strong>Imported theme</strong><br />» %s',
	'LOG_BRYXFR_THEME_REPLACE'		=> '<strong>Replaced theme with an imported one</strong><br />» %s',
	'LOG_BRYXFR_THEME_USE'			=> '<strong>Put theme in use</strong><br />» %s',
	'LOG_BRYXFR_THEME_SCHEDULE_SAVE'	=> '<strong>Scheduled theme</strong><br />» %s',
	'LOG_BRYXFR_THEME_SCHEDULE_DELETE'	=> '<strong>Deleted a scheduled period of a theme</strong><br />» %s',
	'LOG_BRYXFR_THEME_PLANNED'		=> '<strong>Published a theme on its scheduled date</strong><br />» %s',
	'LOG_BRYXFR_THEME_DELETE'		=> '<strong>Deleted theme</strong><br />» %s',
	'LOG_BRYXFR_THEME_CHANGED'		=> '<strong>Edited theme</strong><br />» %1$s » %2$s: %3$s',

	// Entries of 1.0.1
	'LOG_BRYXFR_THEME_CREATED'		=> '<strong>Created theme</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAMED'		=> '<strong>Renamed theme</strong><br />» %1$s » %2$s',
	'LOG_BRYXFR_THEME_DELETED'		=> '<strong>Deleted theme</strong><br />» %s',
	'LOG_BRYXFR_THEME_USED'			=> '<strong>Put theme in use</strong><br />» %s',
	'LOG_BRYXFR_THEME_PUBLISHED'	=> '<strong>Published theme draft</strong><br />» %s',
	'LOG_BRYXFR_THEME_DISCARDED'	=> '<strong>Discarded theme draft</strong><br />» %s',
));
