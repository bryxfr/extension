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
	'ACP_BRYXFR_THEME_MANAGE'	=> 'Thèmes',

	'ACP_BRYXFR_THEME_THEMES'				=> 'Theme Editor',
	'ACP_BRYXFR_THEME_TAB_THEMES'			=> 'Thèmes',
	'ACP_BRYXFR_THEME_TAB_COLOURS'			=> 'Couleurs',
	'ACP_BRYXFR_THEME_TAB_IMAGES'			=> 'Images',
	'ACP_BRYXFR_THEME_TAB_STYLESHEETS'		=> 'CSS',
	'ACP_BRYXFR_THEME_TAB_SCRIPTS'			=> 'JavaScript',
	'ACP_BRYXFR_THEME_TAB_TEMPLATES'		=> 'Templates',

	'LOG_BRYXFR_THEME_CREATE'		=> '<strong>Thème créé</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAME'		=> '<strong>Thèmes renommés</strong><br />» %s',
	'LOG_BRYXFR_THEME_DUPLICATE'	=> '<strong>Thème dupliqué</strong><br />» %s',
	'LOG_BRYXFR_THEME_USE'			=> '<strong>Thème mis en service</strong><br />» %s',
	'LOG_BRYXFR_THEME_DELETE'		=> '<strong>Thème supprimé</strong><br />» %s',
	'LOG_BRYXFR_THEME_CHANGED'		=> '<strong>Thème modifié</strong><br />» %1$s » %2$s : %3$s',

	// Entrées de la 1.0.1
	'LOG_BRYXFR_THEME_CREATED'		=> '<strong>Thème créé</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAMED'		=> '<strong>Thème renommé</strong><br />» %1$s » %2$s',
	'LOG_BRYXFR_THEME_DELETED'		=> '<strong>Thème supprimé</strong><br />» %s',
	'LOG_BRYXFR_THEME_USED'			=> '<strong>Thème mis en service</strong><br />» %s',
	'LOG_BRYXFR_THEME_PUBLISHED'	=> '<strong>Brouillon de thème publié</strong><br />» %s',
	'LOG_BRYXFR_THEME_DISCARDED'	=> '<strong>Brouillon de thème abandonné</strong><br />» %s',
));
