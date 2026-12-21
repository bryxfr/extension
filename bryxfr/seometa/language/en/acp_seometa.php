<?php
/**
 *
 * SEO Meta. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_SEOMETA'					=> 'SEO meta tags',
	'ACP_BRYXFR_SEOMETA_OPENGRAPH'			=> 'Share previews',
	'ACP_BRYXFR_SEOMETA_OPENGRAPH_EXPLAIN'	=> 'Open Graph and Twitter card tags, used by social networks and messaging apps to show a preview of a shared link.',
	'ACP_BRYXFR_SEOMETA_JSONLD'				=> 'Structured data',
	'ACP_BRYXFR_SEOMETA_JSONLD_EXPLAIN'		=> 'schema.org data read by search engines: the board on the index, the discussion on the first page of a topic.',
	'ACP_BRYXFR_SEOMETA_IMAGE'				=> 'Share image',
	'ACP_BRYXFR_SEOMETA_IMAGE_EXPLAIN'		=> 'Full URL of the image shown in share previews, for example a 1200 × 630 pixel banner. Leave empty for none.',
));
