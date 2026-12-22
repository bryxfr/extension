<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_SEOSUITE'	=> 'SEO Suite',

	'ACP_BRYXFR_SEOSUITE_URLS_EXPLAIN'				=> 'Readable addresses rely on rules placed in the .htaccess file of the board, between “# BEGIN bryxfr/seosuite” and “# END bryxfr/seosuite”. The panel of your host may rewrite this file and remove them, for example when you change the PHP version, the HTTPS redirection or the cache. Regenerating only replaces the rules of the extension: every other line is kept, and lines added between these two markers are moved above them.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_INTACT'			=> 'The rules of SEO Suite are in place in the .htaccess file.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_MISSING'		=> 'The rules of SEO Suite are gone from the .htaccess file. Until they are back, the board uses the usual phpBB addresses.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_ALTERED'		=> 'The rules of SEO Suite were changed in the .htaccess file (lines changed or moved, or a marker missing): some readable addresses may no longer work.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_UNREADABLE'		=> 'The .htaccess file of the board cannot be read. The rules of SEO Suite cannot be checked and the board uses the usual phpBB addresses.',
	'ACP_BRYXFR_SEOSUITE_URLS_LINKS_OFF'			=> 'Readable addresses are off because the rules could not be written. Regenerate the rules to turn them on.',
	'ACP_BRYXFR_SEOSUITE_URLS_SWITCHED_OFF'			=> 'Readable addresses are off: the board uses the usual phpBB addresses. If you turn them on, the rules below are written to the .htaccess file.',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_ON'				=> 'Turn readable addresses on',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_OFF'				=> 'Turn readable addresses off',
	'ACP_BRYXFR_SEOSUITE_URLS_TURNED_OFF'			=> 'Readable addresses are off. Those already shared are redirected to the phpBB addresses.',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_OFF_FAILED'		=> 'Readable addresses are off, but the .htaccess file could not be changed: those already shared are not redirected.',
	'ACP_BRYXFR_SEOSUITE_URLS_CHECK'				=> 'Check the rules',
	'ACP_BRYXFR_SEOSUITE_URLS_RULES'				=> 'Rules of the extension',
	'ACP_BRYXFR_SEOSUITE_URLS_EXPECTED_EXPLAIN'		=> 'If the file cannot be changed, paste these lines yourself right after the “RewriteEngine on” line of phpBB, before the rule that sends addresses to app.php.',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATE'			=> 'Regenerate the rules',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATED'			=> 'The rules have been regenerated and are in place in the .htaccess file.',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATE_FAILED'	=> 'The .htaccess file could not be changed: readable addresses are off. Paste the rules of the extension into it yourself, then regenerate them.',

	'LOG_BRYXFR_SEOSUITE_SETTINGS'					=> '<strong>Altered SEO Suite settings</strong>',
	'LOG_BRYXFR_SEOSUITE_ROBOTS_SAVED'				=> '<strong>Altered robots settings of SEO Suite</strong>',

	'LOG_BRYXFR_SEOSUITE_URLS_LINKS_OFF'			=> '<strong>Readable addresses suspended: the rules of SEO Suite are gone from the .htaccess file</strong><br />» They will come back as soon as the rules do (Extensions › Bryxfr › SEO Suite › Readable addresses).',
	'LOG_BRYXFR_SEOSUITE_URLS_LINKS_ON'				=> '<strong>Readable addresses restored: the rules of SEO Suite are back in the .htaccess file</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_TURNED_OFF'			=> '<strong>Turned off the readable addresses of SEO Suite</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_REGENERATED'	=> '<strong>Regenerated the rules of SEO Suite in the .htaccess file</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_ADD_FAILED'	=> '<strong>The rules of SEO Suite could not be written to the .htaccess file</strong><br />» Readable addresses stay off. Add the lines of contrib/htaccess.txt yourself, then regenerate the rules (Extensions › Bryxfr › SEO Suite › Readable addresses).',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_KEEP_FAILED'	=> '<strong>The redirections of SEO Suite could not be written to the .htaccess file</strong><br />» Readable addresses already shared may no longer work.',
));
