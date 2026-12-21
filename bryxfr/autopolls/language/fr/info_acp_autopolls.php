<?php
/**
 *
 * Automatic Polls. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_AUTOPOLLS_TITLE'	=> 'Sondages automatiques',
	'ACP_BRYXFR_AUTOPOLLS_MANAGE'	=> 'Sondages automatiques',

	'LOG_BRYXFR_AUTOPOLLS_REFUSED'	=> '<strong>Sondage automatique refusé par phpBB, sujet non publié</strong><br />» Forum : %1$s<br />» %2$s',
	'LOG_BRYXFR_AUTOPOLLS_SAVED'	=> '<strong>Modification des sondages automatiques</strong>',

	// Admin log entries written before 1.0.10
	'LOG_HS_AUTOPOLLS'				=> '<strong>Modification des sondages automatiques</strong>',
));
