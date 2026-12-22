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
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SETTINGS_EXPLAIN'		=> 'The board serves its own robots.txt file, built from the settings below, and can deny access to unwanted crawlers. The bots themselves are listed in General › Bots.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SAVED'					=> 'The settings have been saved.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_SUBFOLDER'				=> 'The board is in the folder <strong>%s</strong> of its domain. Crawlers only read the robots.txt file at the root of the domain: copy the content shown below into that file, or have the web server send it from the board.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_NO_REWRITE'				=> 'URL rewriting is disabled: the file is also served at the root of the board when its .htaccess file sends unknown addresses to app.php, as the one of phpBB does. Make sure no robots.txt file is left at the root of the board, or it would be served instead.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_FILE'					=> 'robots.txt file',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_ENABLED'				=> 'Serve robots.txt',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_ENABLED_EXPLAIN'		=> 'When disabled, the address of the file answers “page not found”.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PHPBB_RULES'			=> 'Close the private pages of phpBB',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PHPBB_RULES_EXPLAIN'	=> 'Disallows the system folders, the administration, moderation and user control panels, posting, search, the member list, who is online and attachments (avatars stay allowed), under the path of the board.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM'					=> 'Custom rules',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_EXPLAIN'			=> 'Added after the rules for all crawlers, one per line: User-agent, Allow, Disallow, Crawl-delay, Sitemap, Clean-param, Host or a comment starting with #. Lines placed before any User-agent line apply to all crawlers.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_INVALID'			=> 'Invalid custom rules: %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_TOO_LONG'		=> 'The custom rules must not exceed %d characters.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_CRAWLERS'				=> 'Crawlers',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_DISALLOW'			=> 'Refuse AI crawlers',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_DISALLOW_EXPLAIN'	=> 'Disallows the whole board to the bots of the “AI crawlers” group of phpBB (General › Bots).',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_COUNT'				=> array(
		0	=> 'No bot in the AI crawlers group.',
		1	=> '%d bot in the AI crawlers group.',
		2	=> '%d bots in the AI crawlers group.',
	),
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_NO_GROUP'			=> 'This board has no AI crawlers group (phpBB 3.3.15 or later): the setting has no effect.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED'				=> 'Unwanted crawlers',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_EXPLAIN'		=> 'Name of a crawler as it appears in its browser string, one per line (letters, digits, dot, dash and underscore, %d lines at most). The whole board is disallowed to them.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_INVALID'		=> 'Invalid crawler names: %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_TOO_MANY'		=> 'The list of unwanted crawlers must not exceed %d lines.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_DENY'					=> 'Deny access to refused crawlers',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_DENY_EXPLAIN'			=> 'Answers “403 Forbidden” to the guests whose browser string contains an unwanted crawler name, and to AI crawlers when they are refused, for crawlers that ignore robots.txt. Registered members are never refused and robots.txt stays readable.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TITLE'			=> 'Sitemaps',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS'				=> 'Sitemap addresses',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_EXPLAIN'		=> 'Full addresses starting with http:// or https://, one per line, %d at most.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_INVALID'		=> 'Invalid sitemap addresses: %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TOO_MANY'		=> 'There must not be more than %d sitemap addresses.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAP_EXT'			=> 'Add the sitemap of the board',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAP_EXT_EXPLAIN'	=> 'Only when the sitemap is served (General › Board settings › Sitemap).',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_PREVIEW'				=> 'Preview',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PREVIEW_EXPLAIN'		=> 'The file as saved.',
));
