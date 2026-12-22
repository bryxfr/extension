<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_ADVERTISEMENTS'				=> 'Publicités',
	'ACP_BRYXFR_ADVERTISEMENTS_SETTINGS'	=> 'Publicités',
	'ACP_BRYXFR_ADVERTISEMENTS_DISPLAY'		=> 'Affichage',
	'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS'	=> 'Bloqueurs de publicité',
	'LOG_BRYXFR_ADVERTISEMENTS_BLOCKERS'	=> '<strong>Modification des paramètres des bloqueurs de publicité</strong>',
	'LOG_BRYXFR_ADVERTISEMENTS_SETTINGS'	=> '<strong>Modification des paramètres des publicités</strong>',
	'LOG_BRYXFR_ADVERTISEMENTS_STATS_RESET'	=> '<strong>Remise à zéro des compteurs des publicités</strong>',
));
