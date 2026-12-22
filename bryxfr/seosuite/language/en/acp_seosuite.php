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
	'ACP_BRYXFR_SEOSUITE'					=> 'SEO meta tags',
	'ACP_BRYXFR_SEOSUITE_OPENGRAPH'			=> 'Share previews',
	'ACP_BRYXFR_SEOSUITE_OPENGRAPH_EXPLAIN'	=> 'Open Graph and Twitter card tags, used by social networks and messaging apps to show a preview of a shared link.',
	'ACP_BRYXFR_SEOSUITE_JSONLD'			=> 'Structured data',
	'ACP_BRYXFR_SEOSUITE_JSONLD_EXPLAIN'	=> 'schema.org data read by search engines: the board on the index, the discussion on the first page of a topic.',
	'ACP_BRYXFR_SEOSUITE_IMAGE'				=> 'Share image',
	'ACP_BRYXFR_SEOSUITE_IMAGE_EXPLAIN'		=> 'Image shown in the share previews, for example a banner of 1200 × 630 pixels. PNG, JPEG, GIF or WebP file of %1$s at most, %2$d pixels per side at most.',
	'ACP_BRYXFR_SEOSUITE_IMAGE_DELETE'		=> 'Delete this image',
	'ACP_BRYXFR_SEOSUITE_IMAGE_UNREADABLE'	=> 'Share image: this file is not a readable image.',
	'ACP_BRYXFR_SEOSUITE_IMAGE_FOLDER'		=> 'The folder %s cannot be created or written: check its permissions on the server.',
	'ACP_BRYXFR_SEOSUITE_IMAGE_SCRIPT'		=> 'Share image: the file was not sent. Turn on JavaScript in your browser, then try again.',
	'ACP_BRYXFR_SEOSUITE_IMAGE_POST_SIZE'	=> 'The form is larger than the server accepts (post_max_size): nothing was saved.',
));
