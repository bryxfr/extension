<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_POSTMODELS'			=> 'Post Templates',
	'ACP_BRYXFR_POSTMODELS_MANAGE'	=> 'Manage templates',

	'LOG_BRYXFR_POSTMODELS_SETTINGS'	=> '<strong>Altered post templates settings</strong>',
	'LOG_BRYXFR_POSTMODELS_ADDED'		=> '<strong>Added post template</strong><br />» %s',
	'LOG_BRYXFR_POSTMODELS_EDITED'		=> '<strong>Edited post template</strong><br />» %s',
	'LOG_BRYXFR_POSTMODELS_DELETED'		=> '<strong>Deleted post template</strong><br />» %s',
));
