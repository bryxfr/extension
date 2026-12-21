<?php
/**
 *
 * SEO Urls. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_SEOURLS'						=> 'SEO Urls',
	'ACP_BRYXFR_SEOURLS_HTACCESS'				=> 'SEO Urls',
	'ACP_BRYXFR_SEOURLS_HTACCESS_EXPLAIN'		=> 'The readable addresses need the rules of the extension in the .htaccess file of the board, between “# BEGIN bryxfr/seourls” and “# END bryxfr/seourls”. A host panel (PHP version, HTTPS redirection, cache) may rewrite this file and take them out. Regenerating only replaces the block of the extension: every other line is kept, and lines added inside the block are moved above it.',
	'ACP_BRYXFR_SEOURLS_STATE_INTACT'			=> 'The rules of SEO Urls are in place in the .htaccess file.',
	'ACP_BRYXFR_SEOURLS_STATE_MISSING'			=> 'The rules of SEO Urls are missing from the .htaccess file: readable links are switched off (phpBB addresses) until the rules are back.',
	'ACP_BRYXFR_SEOURLS_STATE_ALTERED'			=> 'The rules of SEO Urls were changed in the .htaccess file (lines changed or moved, marker alone): some readable addresses may no longer work.',
	'ACP_BRYXFR_SEOURLS_STATE_UNREADABLE'		=> 'The .htaccess file of the board cannot be read: the rules of SEO Urls cannot be checked and readable links are switched off.',
	'ACP_BRYXFR_SEOURLS_LINKS_OFF'				=> 'Readable links are off because the rules could not be written. Regenerate the rules to turn them on.',
	'ACP_BRYXFR_SEOURLS_CHECK'					=> 'Check the rules',
	'ACP_BRYXFR_SEOURLS_RULES'					=> 'Rules of the extension',
	'ACP_BRYXFR_SEOURLS_EXPECTED'				=> 'Expected block',
	'ACP_BRYXFR_SEOURLS_EXPECTED_EXPLAIN'		=> 'If the file cannot be written, paste these lines by hand right after the “RewriteEngine on” line of phpBB, before the rule that sends requests to app.php.',
	'ACP_BRYXFR_SEOURLS_REGENERATE'				=> 'Regenerate the rules',
	'ACP_BRYXFR_SEOURLS_REGENERATED'			=> 'The rules of SEO Urls are in place in the .htaccess file.',
	'ACP_BRYXFR_SEOURLS_REGENERATE_FAILED'		=> 'The .htaccess file could not be written: readable links are off. Paste the expected block by hand, then regenerate the rules again.',

	'LOG_BRYXFR_SEOURLS_LINKS_OFF'				=> '<strong>SEO Urls: the rules are gone from the .htaccess file</strong><br />» Readable links are switched off until the rules are back (ACP › Extensions › SEO Urls).',
	'LOG_BRYXFR_SEOURLS_LINKS_ON'				=> '<strong>SEO Urls: the rules are back in the .htaccess file, readable links switched on again</strong>',
	'LOG_BRYXFR_SEOURLS_HTACCESS_REGENERATED'	=> '<strong>SEO Urls: rules of the .htaccess file regenerated</strong>',
	'LOG_BRYXFR_SEOURLS_HTACCESS_ADD_FAILED'	=> '<strong>SEO Urls: the rules could not be written in the .htaccess file</strong><br />» Readable links stay off. Add the lines of contrib/htaccess.txt by hand, then enable the extension again.',
	'LOG_BRYXFR_SEOURLS_HTACCESS_KEEP_FAILED'	=> '<strong>SEO Urls: the redirections could not be written in the .htaccess file</strong><br />» Readable addresses already shared may no longer work.',
));
