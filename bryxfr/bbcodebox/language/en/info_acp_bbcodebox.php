<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_BBCB'			=> 'BBCode Box',
	'ACP_BRYXFR_BBCB_MANAGE'	=> 'BBCode Box',

	'LOG_BRYXFR_BBCB_SETTINGS'	=> '<strong>Altered BBCode Box settings</strong>',

	'ACP_BRYXFR_IMAGEHOST_MANAGE'	=> 'Image Hosting',

	'LOG_BRYXFR_IMAGEHOST_SETTINGS'	=> '<strong>Altered image hosting settings</strong>',
	'LOG_BRYXFR_IMAGEHOST_DELETED'	=> '<strong>Deleted hosted images</strong><br />» %d',

	'ACP_BRYXFR_POSTMODELS_MANAGE'	=> 'Post Templates',

	'LOG_BRYXFR_POSTMODELS_SETTINGS'	=> '<strong>Altered post templates settings</strong>',
	'LOG_BRYXFR_POSTMODELS_ADDED'		=> '<strong>Added post template</strong><br />» %s',
	'LOG_BRYXFR_POSTMODELS_EDITED'		=> '<strong>Edited post template</strong><br />» %s',
	'LOG_BRYXFR_POSTMODELS_DELETED'		=> '<strong>Deleted post template</strong><br />» %s',
));
