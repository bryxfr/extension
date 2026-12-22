<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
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

	'ACP_BRYXFR_ADVERTISEMENTS'				=> 'Advertisements',
	'ACP_BRYXFR_ADVERTISEMENTS_SETTINGS'	=> 'Advertisements',
	'ACP_BRYXFR_ADVERTISEMENTS_DISPLAY'		=> 'Display',
	'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS'	=> 'Ad blockers',
	'LOG_BRYXFR_ADVERTISEMENTS_BLOCKERS'	=> '<strong>Altered ad blocker settings</strong>',
	'LOG_BRYXFR_ADVERTISEMENTS_SETTINGS'	=> '<strong>Altered advertisement settings</strong>',
	'LOG_BRYXFR_ADVERTISEMENTS_STATS_RESET'	=> '<strong>Reset the advertisement counters</strong>',
));
