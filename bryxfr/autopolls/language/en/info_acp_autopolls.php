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

	'ACP_BRYXFR_AUTOPOLLS_TITLE'	=> 'Automatic polls',
	'ACP_BRYXFR_AUTOPOLLS_MANAGE'	=> 'Automatic polls',

	'LOG_BRYXFR_AUTOPOLLS_REFUSED'	=> '<strong>Automatic poll refused by phpBB, topic not posted</strong><br />» Forum: %1$s<br />» %2$s',
	'LOG_BRYXFR_AUTOPOLLS_SAVED'	=> '<strong>Altered automatic poll settings</strong>',

	// Names of the pages before 1.0.10, still added then renamed by the migrations of a new installation
	'ACP_AUTOPOLLS_TITLE'	=> 'Automatic polls',
	'ACP_AUTOPOLLS_MANAGE'	=> 'Automatic polls',

	// Admin log entries written before 1.0.10
	'LOG_HS_AUTOPOLLS'				=> '<strong>Altered automatic poll settings</strong>',
));
