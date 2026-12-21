<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_AVATARRESIZE'						=> 'Avatar resizing',
	'ACP_BRYXFR_AVATARRESIZE_STRIP'					=> 'Remove photo information',
	'ACP_BRYXFR_AVATARRESIZE_STRIP_EXPLAIN'			=> 'Remove the information stored in every uploaded avatar (GPS position, camera, date taken, comments) without encoding it again, so no quality is lost. When disabled, only avatars that are too large or turned sideways are processed.',
	'ACP_BRYXFR_AVATARRESIZE_MAX_UPLOAD'			=> 'Largest photo accepted',
	'ACP_BRYXFR_AVATARRESIZE_MAX_UPLOAD_EXPLAIN'	=> 'Largest file accepted when an avatar is sent, in KiB (0 to 102,400). It is scaled down before the avatar size limit of the board is checked. 0 keeps the board limit for the sent file. The PHP upload limit of the server still applies.',
	'ACP_BRYXFR_AVATARRESIZE_QUALITY'				=> 'Image quality',
	'ACP_BRYXFR_AVATARRESIZE_QUALITY_EXPLAIN'		=> 'Quality of the JPEG and WebP avatars written again (50 to 100). Higher means sharper and heavier.',
	'ACP_BRYXFR_AVATARRESIZE_MAX_MEGAPIXELS'			=> 'Largest image processed',
	'ACP_BRYXFR_AVATARRESIZE_MAX_MEGAPIXELS_EXPLAIN'	=> 'In megapixels (1 to 100). Larger images are left as sent: phpBB refuses them if they exceed the maximum dimensions. Lower this value if the server runs out of memory.',
));
