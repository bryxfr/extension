<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_CONTACTADMIN'					=> 'Contact Admin',
	'ACP_BRYXFR_CONTACTADMIN_SETTINGS'			=> 'Contact Admin',
	'ACP_BRYXFR_CONTACTADMIN_REQUESTS'			=> 'Contact requests',
	'LOG_BRYXFR_CONTACTADMIN_SETTINGS'			=> '<strong>Contact Admin settings changed</strong>',
	'LOG_BRYXFR_CONTACTADMIN_MISCONFIGURED'		=> '<strong>Contact Admin: a request was sent by email instead of “%1$s”</strong><br />» %2$s',
	'LOG_BRYXFR_CONTACTADMIN_REQUEST_UPDATED'	=> '<strong>Contact Admin: request followed up</strong><br />» %1$s (%2$s)',
	'LOG_BRYXFR_CONTACTADMIN_REQUESTS_DELETED'	=> '<strong>Contact Admin: requests deleted</strong><br />» %d',
));
