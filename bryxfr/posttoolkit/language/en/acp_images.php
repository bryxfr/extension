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
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_EXPLAIN'				=> 'Members with the permission upload images from the editor of posts and private messages. Each image is checked, cleaned of its hidden information (place, camera…) without changing its colours, converted to WebP unless it is animated, then stored in files/bryxfr_posttoolkit/. Animated GIF and WebP images keep their animation.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ENABLED'				=> 'Allow image uploads',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ENABLED_EXPLAIN'		=> 'When disabled, nobody can upload images any more, but those already uploaded stay visible.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP'				=> 'Convert to WebP',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP_EXPLAIN'		=> 'Still JPEG, PNG and GIF images are saved as WebP, a lighter format. Animated images are never converted.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_GD_MISSING'			=> 'The GD extension of PHP is not installed on this server: nobody can upload images.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP_MISSING'		=> 'The GD extension of PHP cannot create WebP images on this server: images keep their format.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT'			=> 'Maximum size of an uploaded file',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT_EXPLAIN'	=> 'In MiB, from 1 to 100, before the image is converted.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT'			=> 'Space per member',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT_EXPLAIN'	=> 'In MiB. Members free up space by deleting images in “My images”.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT'			=> 'Total space for the board',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT_EXPLAIN'	=> 'In MiB, for the images of all the members.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE'			=> 'Maximum width or height',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE_EXPLAIN'	=> 'In pixels, from 320 to 8,000. Larger images are scaled down, except animated images, which are refused. Enter 0 to keep the original size.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT'			=> 'Images per member in 24 hours',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT_EXPLAIN'	=> 'From 0 to 10,000. Enter 0 for no limit. In any case, more than 20 attempts in 10 minutes are refused.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT_INVALID'	=> 'The number of images per member in 24 hours must be between %d and %d.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_PHP_LIMIT'			=> 'On this server, PHP accepts files of %s at most (upload_max_filesize and post_max_size): larger images are refused before they reach the board.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT_INVALID'	=> 'The maximum size of a file must be between %d and %d MiB.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT_INVALID'	=> 'The space per member must be between %d and %d MiB.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT_INVALID'	=> 'The total space for the board must be between %d and %d MiB.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE_INVALID'	=> 'The maximum width or height must be 0, or between %d and %d pixels.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_LIMITS_ORDER'		=> 'The maximum size of a file cannot exceed the space per member, which cannot exceed the total space for the board.',

	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS'				=> 'Delete an image from its address',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_LABEL'		=> 'Address of the image',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_EXPLAIN'		=> 'Paste the address of the image, as shown in a post. It ends with /imagehost/….webp, for example.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_UNKNOWN'		=> 'No image of the board matches this address.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MEMBER'				=> 'Images of a member',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MEMBER_EXPLAIN'		=> 'Leave this field empty to show the images of all the members.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILTER'				=> 'Show',

	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_IMAGES'				=> 'Latest images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_TOTAL'				=> array(
		1	=> '%1$d image, %2$s used out of %3$s.',
		2	=> '%1$d images, %2$s used out of %3$s.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_NONE'			=> 'No image to show.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_IMAGE'			=> 'Image',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DETAILS'			=> 'Size',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETE'			=> 'Delete marked images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETE_CONFIRM'	=> array(
		1	=> 'Are you sure you want to delete this image? It will disappear for good from every post that shows it.',
		2	=> 'Are you sure you want to delete these %d images? They will disappear for good from every post that shows them.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETED'	=> array(
		1	=> 'The image has been deleted.',
		2	=> '%d images have been deleted.',
	),
));
