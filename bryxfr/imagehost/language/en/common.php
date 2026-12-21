<?php
/**
 *
 * Image Hosting. An extension for the phpBB Forum Software package.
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
	'BRYXFR_IMAGEHOST_SEND'			=> 'Send an image',
	'BRYXFR_IMAGEHOST_HELP'			=> 'JPEG, PNG, GIF or WebP, up to %s each. You can also paste or drop images in the message. Images are public to anyone with their address.',
	'BRYXFR_IMAGEHOST_SENDING'		=> 'Sending the image…',
	'BRYXFR_IMAGEHOST_SENT'			=> 'Image sent and inserted.',
	'BRYXFR_IMAGEHOST_FAILED'		=> 'The image could not be sent.',
	'BRYXFR_IMAGEHOST_DENIED'		=> 'You are not allowed to send images.',
	'BRYXFR_IMAGEHOST_INVALID'		=> 'This file is not a JPEG, PNG, GIF or WebP image that can be read.',
	'BRYXFR_IMAGEHOST_TOO_BIG'		=> 'The image is over %s.',
	'BRYXFR_IMAGEHOST_TOO_WIDE'		=> 'The image is too large: at most %d pixels per side and 16 megapixels.',
	'BRYXFR_IMAGEHOST_QUOTA'		=> 'There is no room left for this image, for you or for the board.',
	'BRYXFR_IMAGEHOST_STORAGE'		=> 'The image could not be saved. Please try again later.',

	'BRYXFR_IMAGEHOST_MINE'			=> 'My images',
	'BRYXFR_IMAGEHOST_MINE_EXPLAIN'	=> 'Copy the BBCode of an image to show it in a post. A deleted image disappears from every post that shows it.',
	'BRYXFR_IMAGEHOST_USAGE'		=> array(
		1	=> '%1$d image, %2$s used out of %3$s.',
		2	=> '%1$d images, %2$s used out of %3$s.',
	),
	'BRYXFR_IMAGEHOST_NONE'			=> 'You have not sent any image yet.',
	'BRYXFR_IMAGEHOST_IMAGE_OF'		=> 'Image sent on %s',
	'BRYXFR_IMAGEHOST_BBCODE'		=> 'BBCode of the image',
	'BRYXFR_IMAGEHOST_LOGIN'		=> 'You need to be logged in to see your images.',
	'BRYXFR_IMAGEHOST_NOT_FOUND'	=> 'This image does not exist.',
	'BRYXFR_IMAGEHOST_DELETE_CONFIRM'	=> 'Delete this image for good? It will disappear from every post that shows it.',
	'BRYXFR_IMAGEHOST_DELETED'		=> 'The image has been deleted.',
	'BRYXFR_IMAGEHOST_BACK'			=> '%sBack to my images%s',
));
