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

	'ACP_BRYXFR_THEME'			=> 'Éditeur de thèmes du forum',
	'ACP_BRYXFR_THEME_MANAGE'	=> 'Thèmes',

	'ACP_BRYXFR_THEME_THEMES'				=> 'Éditeur de thèmes du forum',
	'ACP_BRYXFR_THEME_TAB_THEMES'			=> 'Thèmes',
	'ACP_BRYXFR_THEME_TAB_SCHEDULE'			=> 'Programmation',
	'ACP_BRYXFR_THEME_TAB_COLOURS'			=> 'Atelier',
	'ACP_BRYXFR_THEME_TAB_IMAGES'			=> 'Images',
	'ACP_BRYXFR_THEME_TAB_STYLESHEETS'		=> 'CSS',
	'ACP_BRYXFR_THEME_TAB_SCRIPTS'			=> 'JavaScript',
	'ACP_BRYXFR_THEME_TAB_TEMPLATES'		=> 'Templates',

	'LOG_BRYXFR_THEME_CREATE'		=> '<strong>Création d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAME'		=> '<strong>Modification du nom de thèmes</strong><br />» %s',
	'LOG_BRYXFR_THEME_DUPLICATE'	=> '<strong>Duplication d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_IMPORT'		=> '<strong>Importation d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_REPLACE'		=> '<strong>Remplacement d’un thème par un thème importé</strong><br />» %s',
	'LOG_BRYXFR_THEME_USE'			=> '<strong>Activation d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_SCHEDULE_SAVE'	=> '<strong>Programmation d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_SCHEDULE_DELETE'	=> '<strong>Suppression d’une période d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_PLANNED'		=> '<strong>Publication programmée d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_DELETE'		=> '<strong>Suppression d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_CHANGED'		=> '<strong>Modification d’un thème</strong><br />» %1$s » %2$s : %3$s',

	// Entries of 1.0.1
	'LOG_BRYXFR_THEME_CREATED'		=> '<strong>Création d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_RENAMED'		=> '<strong>Modification du nom d’un thème</strong><br />» %1$s » %2$s',
	'LOG_BRYXFR_THEME_DELETED'		=> '<strong>Suppression d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_USED'			=> '<strong>Activation d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_PUBLISHED'	=> '<strong>Publication du brouillon d’un thème</strong><br />» %s',
	'LOG_BRYXFR_THEME_DISCARDED'	=> '<strong>Abandon du brouillon d’un thème</strong><br />» %s',
));
