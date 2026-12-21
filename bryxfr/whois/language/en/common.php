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
	'BRYXFR_WHOIS'					=> 'Whois',
	'BRYXFR_WHOIS_QUERY'			=> 'Domain name or IP address',
	'BRYXFR_WHOIS_QUERY_EXPLAIN'	=> 'For example example.com, 192.0.2.1 or 2001:db8::1. Data comes from the registries through RDAP.',
	'BRYXFR_WHOIS_SUBMIT'			=> 'Look up',
	'BRYXFR_WHOIS_NOT_ALLOWED'		=> 'Only administrators and moderators may use the Whois lookup.',

	'BRYXFR_WHOIS_EMPTY'			=> 'Enter a domain name or an IP address.',
	'BRYXFR_WHOIS_INVALID'			=> 'This is neither a valid domain name nor a valid IP address.',
	'BRYXFR_WHOIS_PRIVATE'			=> 'Private and reserved addresses are not registered: there is nothing to look up.',
	'BRYXFR_WHOIS_USER_LIMIT'		=> 'You have reached the number of lookups allowed per hour. Try again later.',
	'BRYXFR_WHOIS_BOARD_LIMIT'		=> 'The board has reached the number of lookups allowed per hour. Try again later.',
	'BRYXFR_WHOIS_NO_SERVICE'		=> 'No RDAP server is known for this domain extension or address.',
	'BRYXFR_WHOIS_UNAVAILABLE'		=> 'The registry could not be reached. Try again later.',
	'BRYXFR_WHOIS_NOT_FOUND'		=> 'The registry has no record for this query.',

	'BRYXFR_WHOIS_FIELD_HANDLE'		=> 'Handle',
	'BRYXFR_WHOIS_FIELD_RANGE'		=> 'Address range',
	'BRYXFR_WHOIS_FIELD_CIDR'		=> 'Networks',
	'BRYXFR_WHOIS_FIELD_TYPE'		=> 'Type',
	'BRYXFR_WHOIS_FIELD_COUNTRY'	=> 'Country',
	'BRYXFR_WHOIS_FIELD_PARENT'		=> 'Parent network',
	'BRYXFR_WHOIS_FIELD_DNSSEC'		=> 'DNSSEC',
	'BRYXFR_WHOIS_FIELD_STATUS'		=> 'Status',
	'BRYXFR_WHOIS_EVENT_REGISTRATION'	=> 'Registered',
	'BRYXFR_WHOIS_EVENT_EXPIRATION'		=> 'Expires',
	'BRYXFR_WHOIS_EVENT_LAST_CHANGED'	=> 'Last changed',
	'BRYXFR_WHOIS_EVENT_TRANSFER'		=> 'Transferred',
	'BRYXFR_WHOIS_NAMESERVERS'		=> 'Name servers',
	'BRYXFR_WHOIS_CONTACTS'			=> 'Contacts',
	'BRYXFR_WHOIS_CONTACT'			=> 'Contact',
	'BRYXFR_WHOIS_COPY'				=> 'Copy',
	'BRYXFR_WHOIS_COPIED'			=> 'Summary copied.',
	'BRYXFR_WHOIS_TEXT'				=> 'Summary to copy',
	'BRYXFR_WHOIS_SOURCE'			=> 'Source: %1$s, checked on %2$s.',

	'ACP_BRYXFR_WHOIS'						=> 'Whois lookups',
	'ACP_BRYXFR_WHOIS_USER_LIMIT'			=> 'Lookups per user and per hour',
	'ACP_BRYXFR_WHOIS_USER_LIMIT_EXPLAIN'	=> 'Results kept in the cache (six hours) are not counted.',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT'			=> 'Lookups per hour for the whole board',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT_EXPLAIN'	=> 'Protects the board from being blocked by the registries.',
));
