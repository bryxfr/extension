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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_POSTTOOLKIT'			=> 'Post Toolkit',
	'ACP_BRYXFR_POSTTOOLKIT_MANAGE'		=> 'Post Toolkit',

	'LOG_BRYXFR_POSTTOOLKIT_SETTINGS'	=> '<strong>Altered Post Toolkit settings</strong>',

	'ACP_BRYXFR_POSTTOOLKIT_IMAGES_MANAGE'		=> 'Image Hosting',

	'LOG_BRYXFR_POSTTOOLKIT_IMAGES_SETTINGS'	=> '<strong>Altered image hosting settings</strong>',
	'LOG_BRYXFR_POSTTOOLKIT_IMAGES_DELETED'		=> '<strong>Deleted hosted images</strong><br />» %d',

	'ACP_BRYXFR_POSTTOOLKIT_MODELS_MANAGE'		=> 'Post Templates',

	'LOG_BRYXFR_POSTTOOLKIT_MODELS_SETTINGS'	=> '<strong>Altered post templates settings</strong>',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_ADDED'		=> '<strong>Added post template</strong><br />» %s',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_EDITED'		=> '<strong>Edited post template</strong><br />» %s',
	'LOG_BRYXFR_POSTTOOLKIT_MODELS_DELETED'		=> '<strong>Deleted post template</strong><br />» %s',
));
