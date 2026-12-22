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
	'ACL_A_BRYXFR_AIASSISTANT'	=> 'Can manage the AI assistant',
	'ACL_U_BRYXFR_AIASSISTANT'	=> 'Can talk with the AI assistant (after accepting its conditions)',
));
