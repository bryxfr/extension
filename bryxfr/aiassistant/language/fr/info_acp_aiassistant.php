<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_AIASSISTANT'	=> 'Assistant IA',

	'LOG_BRYXFR_AIASSISTANT_SETTINGS'				=> '<strong>Modification des paramètres de l’assistant IA</strong>',
	'LOG_BRYXFR_AIASSISTANT_PROFILE'				=> '<strong>Modification du profil de l’assistant IA</strong><br />» %s',
	'LOG_BRYXFR_AIASSISTANT_TEXT'					=> '<strong>Modification d’un texte du forum avec l’assistant IA</strong><br />» %s',
	'LOG_BRYXFR_AIASSISTANT_PUBLICATION'			=> '<strong>Modification d’une publication de l’assistant IA</strong><br />» %s',
	'LOG_BRYXFR_AIASSISTANT_PUBLICATION_DELETED'	=> '<strong>Suppression d’une publication de l’assistant IA</strong><br />» %s',
	'LOG_BRYXFR_AIASSISTANT_FAILED'					=> '<strong>Échec d’une demande à l’assistant IA</strong><br />» %s',
));
