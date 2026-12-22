<?php
/**
 *
 * Whois. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_WHOIS_EXPLAIN'				=> 'The Whois page looks up domain names and IP addresses in the registries. It is open to administrators, moderators and the users allowed to use it.',
	'ACP_BRYXFR_WHOIS_LIMITS'				=> 'Limits',
	'ACP_BRYXFR_WHOIS_USER_LIMIT'			=> 'Lookups per user and per hour',
	'ACP_BRYXFR_WHOIS_USER_LIMIT_EXPLAIN'	=> 'Results kept in the cache (six hours) are not counted.',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT'			=> 'Lookups per hour for the whole board',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT_EXPLAIN'	=> 'Prevents the registries from blocking the board.',
));
