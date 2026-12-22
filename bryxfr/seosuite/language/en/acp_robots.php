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
	'ACP_BRYXFR_SEOSUITE_ROBOTS_EXPLAIN'				=> 'The board provides its own robots.txt file, built from the settings below, and can block unwanted crawlers. The bots known to the board are listed in General › Spiders/Robots.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_SUBFOLDER'				=> 'The board is in the folder <strong>%s</strong> of its domain, but crawlers only read the robots.txt file at the root of the domain. Copy the content shown below into that file, or set up the web server so that the board provides it at that address.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_NO_REWRITE'				=> 'URL rewriting is disabled in phpBB. The file is still available at the root of the board if its .htaccess file sends unknown addresses to app.php, as the one supplied with phpBB does. Make sure no other robots.txt file is left at the root of the board: it would be used instead of this one.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_FILE'					=> 'robots.txt file',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_ENABLED'				=> 'Enable the robots.txt file',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_ENABLED_EXPLAIN'		=> 'When disabled, the address of the file answers “page not found”.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PHPBB_RULES'			=> 'Disallow the private pages of phpBB',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PHPBB_RULES_EXPLAIN'	=> 'Closes the system folders, the control panels (administration, moderation and user), posting, search, the member list, “Who is online” and attachments to crawlers. Avatars stay allowed. Only the addresses of the board are affected.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM'					=> 'Custom rules',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_EXPLAIN'			=> 'One rule per line, added after the rules for all crawlers: User-agent, Allow, Disallow, Crawl-delay, Sitemap, Clean-param, Host or a comment starting with #. Lines placed before the first User-agent line apply to all crawlers.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_INVALID'			=> 'These custom rules are not valid: %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_TOO_LONG'		=> 'The custom rules must not exceed %d characters.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_CRAWLERS'				=> 'Crawlers',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_DISALLOW'			=> 'Refuse AI crawlers',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_DISALLOW_EXPLAIN'	=> 'Asks the bots of the “AI Crawlers” group of phpBB (General › Spiders/Robots) not to visit any page of the board.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_COUNT'				=> array(
		0	=> 'The “AI Crawlers” group has no bot.',
		1	=> 'The “AI Crawlers” group has %d bot.',
		2	=> 'The “AI Crawlers” group has %d bots.',
	),
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_NO_GROUP'			=> 'This board has no “AI Crawlers” group (phpBB 3.3.15 or later is needed): this setting has no effect.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED'				=> 'Unwanted crawlers',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_EXPLAIN'		=> 'One name per line, as it appears in the user agent of the crawler (letters, digits, dots, dashes and underscores; %d lines at most). These crawlers are asked not to visit any page of the board.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_INVALID'		=> 'These crawler names are not valid: %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_TOO_MANY'		=> 'The list of unwanted crawlers must not exceed %d lines.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_DENY'					=> 'Block refused crawlers',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_DENY_EXPLAIN'			=> 'For crawlers that ignore robots.txt: guests whose user agent contains the name of an unwanted crawler get a “403 Forbidden” error, and so do AI crawlers when they are refused. Registered members are never blocked and robots.txt stays readable.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TITLE'			=> 'Sitemaps',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS'				=> 'Sitemap addresses',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_EXPLAIN'		=> 'One full address per line, starting with http:// or https://, %d at most.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_INVALID'		=> 'These sitemap addresses are not valid: %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TOO_MANY'		=> 'You can enter %d sitemap addresses at most.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAP_EXT'			=> 'Add the sitemap of the board',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAP_EXT_EXPLAIN'	=> 'Only when the sitemap is enabled in the “Sitemap” tab.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_PREVIEW'				=> 'Preview',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PREVIEW_EXPLAIN'		=> 'Current content of the file, from the saved settings.',
));
