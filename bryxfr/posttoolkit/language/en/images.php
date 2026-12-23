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
	'BRYXFR_POSTTOOLKIT_IMAGES_SEND'			=> 'Upload an image',
	'BRYXFR_POSTTOOLKIT_IMAGES_HELP'			=> 'JPEG, PNG, GIF or WebP, %s at most per image. You can also paste or drop images into the message. Anyone who knows the address of an image can see it.',
	'BRYXFR_POSTTOOLKIT_IMAGES_SENDING'			=> 'Uploading the image…',
	'BRYXFR_POSTTOOLKIT_IMAGES_SENT'			=> 'Image uploaded and inserted.',
	'BRYXFR_POSTTOOLKIT_IMAGES_FAILED'			=> 'The image could not be uploaded.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DENIED'			=> 'You are not allowed to upload images.',
	'BRYXFR_POSTTOOLKIT_IMAGES_INVALID'			=> 'This file is not a readable JPEG, PNG, GIF or WebP image.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_BIG'			=> 'The image is too heavy: %s at most.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_WIDE'		=> 'The image is too large: %d pixels per side and 16 megapixels at most.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ANIMATION_WIDE'	=> 'An animated image cannot be made smaller: %d pixels per side at most.',
	'BRYXFR_POSTTOOLKIT_IMAGES_QUOTA'			=> 'There is no room left for this image. Delete others in “My images”; if that is not enough, contact an administrator.',
	'BRYXFR_POSTTOOLKIT_IMAGES_STORAGE'			=> 'The image could not be saved. Please try again later.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_FAST'		=> 'You tried to upload more than %1$d images in %2$d minutes. Please wait a little.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DAILY'			=> 'You have already uploaded %d images in the last 24 hours. Please try again later.',

	'BRYXFR_POSTTOOLKIT_IMAGES_MINE'			=> 'My images',
	'BRYXFR_POSTTOOLKIT_IMAGES_MINE_EXPLAIN'	=> 'Copy the BBCode of an image to show it in a post. A deleted image disappears from every post that shows it.',
	'BRYXFR_POSTTOOLKIT_IMAGES_USAGE'			=> array(
		1	=> '%1$d image, %2$s used out of %3$s.',
		2	=> '%1$d images, %2$s used out of %3$s.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_NONE'			=> 'You have not uploaded any image yet.',
	'BRYXFR_POSTTOOLKIT_IMAGES_IMAGE_OF'		=> 'Image uploaded on %s',
	'BRYXFR_POSTTOOLKIT_IMAGES_BBCODE'			=> 'BBCode of the image',
	'BRYXFR_POSTTOOLKIT_IMAGES_LOGIN'			=> 'You must be logged in to see your images.',
	'BRYXFR_POSTTOOLKIT_IMAGES_NOT_FOUND'		=> 'This image does not exist.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETE_CONFIRM'	=> 'Are you sure you want to delete this image? It will disappear for good from every post that shows it.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETED'			=> 'The image has been deleted.',
	'BRYXFR_POSTTOOLKIT_IMAGES_BACK'			=> '%sBack to my images%s',

	'BRYXFR_POSTTOOLKIT_IMAGES_PANEL_USAGE'		=> '%1$s used out of %2$s, %3$d out of %4$s images in the last 24 hours.',
	'BRYXFR_POSTTOOLKIT_IMAGES_INSERT'			=> 'Insert',
	'BRYXFR_POSTTOOLKIT_IMAGES_INSERTED'		=> 'Image inserted.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETE_SURE'		=> 'Click again to delete',
	'BRYXFR_POSTTOOLKIT_IMAGES_MORE'			=> 'More images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ALL_MINE'		=> 'Manage all my images',
));
