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
	'ACP_BRYXFR_SEOSUITE_SITEMAP'						=> 'Sitemap',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED'				=> 'Serve the sitemap',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED_EXPLAIN'		=> 'When off, the addresses of the sitemap answer “page not found” and the sitemap is no longer listed in robots.txt.',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE'			=> 'URLs per sitemap file',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE_EXPLAIN'	=> 'The board home, the forums and the topics are split into files of this size (100 to 50,000). The sitemap index is <samp>sitemap.xml</samp> at the root of the board (<samp>app.php/sitemap.xml</samp> without URL rewriting).',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME'			=> 'Cache time',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME_EXPLAIN'	=> 'Time before new topics appear in the sitemap. Changes of guest permissions, forums and topic visibility apply at once.',
));
