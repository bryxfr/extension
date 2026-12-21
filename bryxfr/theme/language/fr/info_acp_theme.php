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
	'ACP_BRYXFR_THEME_MANAGE'	=> 'Thèmes',

	'LOG_BRYXFR_THEME_CREATED'		=> '<strong>Thème créé</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAMED'		=> '<strong>Thème renommé</strong><br />» %1$s » %2$s',
	'LOG_BRYXFR_THEME_DELETED'		=> '<strong>Thème supprimé</strong><br />» %s',
	'LOG_BRYXFR_THEME_USED'			=> '<strong>Thème mis en service</strong><br />» %s',
	'LOG_BRYXFR_THEME_PUBLISHED'	=> '<strong>Brouillon de thème publié</strong><br />» %s',
	'LOG_BRYXFR_THEME_DISCARDED'	=> '<strong>Brouillon de thème abandonné</strong><br />» %s',
));
