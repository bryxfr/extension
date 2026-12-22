<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_EXPLAIN'				=> 'Members with the permission send images from the editor of posts and private messages. Each image is checked, cleaned of its metadata (place, camera…) while keeping its colour profile, converted to WebP when it is still and kept in files/bryxfr_posttoolkit/. Animated GIF and WebP images keep their animation.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_SETTINGS'			=> 'Settings',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ENABLED'				=> 'Allow sending images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ENABLED_EXPLAIN'		=> 'Turned off, nobody can send images, but the images already sent stay visible.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP'				=> 'Convert to WebP',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP_EXPLAIN'		=> 'Still JPEG and PNG images are saved as WebP, which is lighter. Animated images are never converted.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_GD_MISSING'			=> 'The GD extension of PHP is missing on this server: nobody can send images.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP_MISSING'		=> 'The GD library of PHP cannot write WebP on this server: images keep their format.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT'			=> 'Largest file sent',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT_EXPLAIN'	=> 'In MiB, from 1 to 100, before it is drawn again.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT'			=> 'Space per member',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT_EXPLAIN'	=> 'In MiB. Members free space by deleting images in “My images”.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT'			=> 'Space for the board',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT_EXPLAIN'	=> 'In MiB, for all the images together.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE'			=> 'Longest side kept',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE_EXPLAIN'	=> 'In pixels, from 320 to 8000: larger images are made smaller. 0 keeps their size.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT'			=> 'Images per member in 24 hours',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT_EXPLAIN'	=> 'From 0 to 10000. 0 removes this limit. Apart from it, more than 20 tries in 10 minutes are always refused.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT_INVALID'	=> 'The images per member in 24 hours must be between %d and %d.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_PHP_LIMIT'			=> 'PHP accepts files of %s at most (upload_max_filesize and post_max_size): larger images are refused before this setting applies.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT_INVALID'	=> 'The largest file must be between %d and %d MiB.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT_INVALID'	=> 'The space per member must be between %d and %d MiB.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT_INVALID'	=> 'The space for the board must be between %d and %d MiB.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE_INVALID'	=> 'The longest side must be 0, or between %d and %d pixels.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_LIMITS_ORDER'		=> 'The largest file may not be over the space per member, nor the space per member over the space for the board.',

	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS'				=> 'Delete an image from its address',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_LABEL'		=> 'Address of the image',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_EXPLAIN'		=> 'Paste the address shown in a post, ending with /imagehost/….webp for example.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_UNKNOWN'		=> 'No image of the board has this address.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MEMBER'				=> 'Images of a member',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MEMBER_EXPLAIN'		=> 'Leave empty to list the images of every member.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILTER'				=> 'Show',

	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_IMAGES'				=> 'Latest images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_TOTAL'				=> array(
		1	=> '%1$d image, %2$s used out of %3$s.',
		2	=> '%1$d images, %2$s used out of %3$s.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_NONE'			=> 'No image has been sent yet.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_IMAGE'			=> 'Image',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DETAILS'			=> 'Size',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETE'			=> 'Delete the marked images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETE_CONFIRM'	=> array(
		1	=> 'Delete this image for good? It will disappear from every post that shows it.',
		2	=> 'Delete these %d images for good? They will disappear from every post that shows them.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETED'	=> array(
		1	=> 'The image has been deleted.',
		2	=> '%d images have been deleted.',
	),
));
