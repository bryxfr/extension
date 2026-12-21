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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_IMAGEHOST'			=> 'Image Hosting',
	'ACP_BRYXFR_IMAGEHOST_MANAGE'	=> 'Image Hosting',

	'LOG_BRYXFR_IMAGEHOST_SETTINGS'	=> '<strong>Altered image hosting settings</strong>',
	'LOG_BRYXFR_IMAGEHOST_DELETED'	=> '<strong>Deleted hosted images</strong><br />» %d',
));
