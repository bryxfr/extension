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
	'BRYXFR_WHOIS_QUERY_EXPLAIN'	=> 'For example example.com, 8.8.8.8 or 2001:4860:4860::8888. The data comes from the registries, through the RDAP protocol.',
	'BRYXFR_WHOIS_SUBMIT'			=> 'Look up',
	'BRYXFR_WHOIS_NOT_ALLOWED'		=> 'You are not allowed to use the Whois lookup.',

	'BRYXFR_WHOIS_EMPTY'			=> 'Enter a domain name or an IP address.',
	'BRYXFR_WHOIS_INVALID'			=> 'This is neither a valid domain name nor a valid IP address.',
	'BRYXFR_WHOIS_PRIVATE'			=> 'Private and reserved addresses are not registered: there is nothing to look up.',
	'BRYXFR_WHOIS_USER_LIMIT'		=> 'You have reached the number of lookups allowed per hour. Try again later.',
	'BRYXFR_WHOIS_BOARD_LIMIT'		=> 'The board has reached the number of lookups allowed per hour. Try again later.',
	'BRYXFR_WHOIS_NO_SERVICE'		=> 'No registry is known for this domain extension or address.',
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
	'BRYXFR_WHOIS_TEXT_NAME'		=> 'Name',
	'BRYXFR_WHOIS_TEXT_QUERY'		=> 'Query',
	'BRYXFR_WHOIS_TEXT_SOURCE'		=> 'Source',
	'BRYXFR_WHOIS_SOURCE'			=> 'Source: %1$s, checked on %2$s.',
));
