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

	'ACP_BRYXFR_SITEMENU'			=> 'Menu du forum',
	'ACP_BRYXFR_SITEMENU_MANAGE'	=> 'Menu du forum',

	'LOG_BRYXFR_SITEMENU_ADDED'		=> '<strong>Ajout d’un lien au menu du forum</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_FULL'		=> '<strong>Ajout des pages du forum au menu du forum</strong>',
	'LOG_BRYXFR_SITEMENU_EDITED'	=> '<strong>Modification d’un lien du menu du forum</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_MOVED'		=> '<strong>Déplacement d’un lien du menu du forum</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_DELETED'	=> '<strong>Suppression d’un lien du menu du forum</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_SHOWN'		=> '<strong>Affichage d’un lien du menu du forum</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_HIDDEN'	=> '<strong>Masquage d’un lien du menu du forum</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_SETTINGS'	=> '<strong>Modification des paramètres du menu du forum</strong>',
));
