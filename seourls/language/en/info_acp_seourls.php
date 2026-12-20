<?php
/**
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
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
	'LOG_BRYXFR_SEOURLS_HTACCESS_ADD_FAILED'	=> '<strong>SEO Urls: the rules could not be written in the .htaccess file</strong><br />» Readable links stay off. Add the lines of contrib/htaccess.txt by hand, then enable the extension again.',
	'LOG_BRYXFR_SEOURLS_HTACCESS_KEEP_FAILED'	=> '<strong>SEO Urls: the redirections could not be written in the .htaccess file</strong><br />» Readable addresses already shared may no longer work.',

	// Former keys (1.0.11 and earlier), kept for the critical log entries already recorded.
	'LOG_SEOURLS_HTACCESS_ADD_FAILED'	=> '<strong>SEO Urls: the rules could not be written in the .htaccess file</strong><br />» Readable links stay off. Add the lines of contrib/htaccess.txt by hand, then enable the extension again.',
	'LOG_SEOURLS_HTACCESS_KEEP_FAILED'	=> '<strong>SEO Urls: the redirections could not be written in the .htaccess file</strong><br />» Readable addresses already shared may no longer work.',
));
