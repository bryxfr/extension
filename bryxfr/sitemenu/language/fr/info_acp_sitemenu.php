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

	'LOG_BRYXFR_SITEMENU_ADDED'		=> '<strong>Lien du menu du site ajouté</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_EDITED'	=> '<strong>Lien du menu du site modifié</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_DELETED'	=> '<strong>Lien du menu du site supprimé</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_SHOWN'		=> '<strong>Lien du menu du site affiché</strong><br />» %s',
	'LOG_BRYXFR_SITEMENU_HIDDEN'	=> '<strong>Lien du menu du site masqué</strong><br />» %s',
));
