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

	'ACP_BRYXFR_AIASSISTANT'	=> 'AI Assistant',

	'LOG_BRYXFR_AIASSISTANT_SETTINGS'				=> '<strong>Altered AI Assistant settings</strong>',
	'LOG_BRYXFR_AIASSISTANT_PROFILE'				=> '<strong>Edited the profile of the AI assistant</strong><br />» %s',
	'LOG_BRYXFR_AIASSISTANT_TEXT'					=> '<strong>Edited a text of the board with the AI assistant</strong><br />» %s',
	'LOG_BRYXFR_AIASSISTANT_PUBLICATION'			=> '<strong>Edited a publication of the AI assistant</strong><br />» %s',
	'LOG_BRYXFR_AIASSISTANT_PUBLICATION_DELETED'	=> '<strong>Deleted a publication of the AI assistant</strong><br />» %s',
	'LOG_BRYXFR_AIASSISTANT_FAILED'					=> '<strong>A request to the AI assistant failed</strong><br />» %s',
));
