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
	'ACP_BRYXFR_SEOSUITE_TAGS'				=> 'Tags and images',
	'ACP_BRYXFR_SEOSUITE_URLS'				=> 'Readable addresses',
	'ACP_BRYXFR_SEOSUITE_SITEMAP'			=> 'Sitemap',
	'ACP_BRYXFR_SEOSUITE_ROBOTS'			=> 'Robots',
	'ACP_BRYXFR_SEOSUITE_SETTINGS'			=> 'Settings',
	'ACP_BRYXFR_SEOSUITE_IMAGES'			=> 'Images',

	'ACP_BRYXFR_SEOSUITE_TAGS_EXPLAIN'		=> 'What search engines, social networks and messaging apps read about the board, and its icon in the browser.',
	'ACP_BRYXFR_SEOSUITE_OPENGRAPH'			=> 'Share previews',
	'ACP_BRYXFR_SEOSUITE_OPENGRAPH_EXPLAIN'	=> 'Open Graph and Twitter card tags, used by social networks and messaging apps to show a preview of a shared link.',
	'ACP_BRYXFR_SEOSUITE_JSONLD'			=> 'Structured data',
	'ACP_BRYXFR_SEOSUITE_JSONLD_EXPLAIN'	=> 'schema.org data read by search engines: the board on the index, the discussion on the first page of a topic.',
	'ACP_BRYXFR_SEOSUITE_IMAGE'				=> 'Share image',
	'ACP_BRYXFR_SEOSUITE_IMAGE_EXPLAIN'		=> 'Image shown in the share previews, for example a banner of 1200 × 630 pixels. PNG, JPEG, GIF or WebP file of %1$s at most, %2$d pixels per side at most.',
	'ACP_BRYXFR_SEOSUITE_FAVICON'			=> 'Favicon',
	'ACP_BRYXFR_SEOSUITE_FAVICON_EXPLAIN'	=> 'Icon of the board in browser tabs, bookmarks and search results: a square ICO, PNG, JPEG, GIF, WebP or SVG file of %1$s at most, %2$d pixels per side at most. A PNG file of 192 × 192 pixels suits every use: Google ignores WebP and SVG icons, and only a PNG file is given to the home screen of Apple devices. A Theme Editor theme that has its own tab icon keeps it.',

	'ACP_BRYXFR_SEOSUITE_FILE_DELETE'		=> 'Delete this image',
	'ACP_BRYXFR_SEOSUITE_FILE_UNREADABLE'	=> 'This file is not a readable image, or its content does not match its extension.',
	'ACP_BRYXFR_SEOSUITE_FILE_DRAWING'		=> 'This SVG file is damaged, gives no size or holds more than a drawing (script, animation, link, content of another file). Export it again as a plain SVG file.',
	'ACP_BRYXFR_SEOSUITE_FILE_SQUARE'		=> 'The image must be square. The submitted image measures %1$s × %2$s.',
	'ACP_BRYXFR_SEOSUITE_FILE_FOLDER'		=> 'The folder %s cannot be created or written: check its permissions on the server.',
	'ACP_BRYXFR_SEOSUITE_FILE_POST_SIZE'	=> 'The form is larger than the server accepts (post_max_size): nothing was saved.',

	'ACP_BRYXFR_SEOSUITE_SITEMAP_EXPLAIN'				=> 'List of the forums and topics open to guests, for search engines.',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED'				=> 'Serve the sitemap',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED_EXPLAIN'		=> 'When off, the addresses of the sitemap answer “page not found” and the sitemap is no longer listed in robots.txt.',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE'			=> 'URLs per sitemap file',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE_EXPLAIN'	=> 'The board home, the forums and the topics are split into files of this size (100 to 50,000). The sitemap index is <samp>sitemap.xml</samp> at the root of the board (<samp>app.php/sitemap.xml</samp> without URL rewriting).',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME'			=> 'Cache time',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME_EXPLAIN'	=> 'Time before new topics appear in the sitemap. Changes of guest permissions, forums and topic visibility apply at once.',
));
