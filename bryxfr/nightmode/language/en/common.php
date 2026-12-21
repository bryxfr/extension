<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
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
	'BRYXFR_NIGHTMODE_SWITCH'				=> 'Light or dark appearance',
	'BRYXFR_NIGHTMODE_APPEARANCE'			=> 'Appearance',
	'BRYXFR_NIGHTMODE_APPEARANCE_EXPLAIN'	=> 'Colours of the board. “Follow the device” uses the light or dark setting of your computer or phone.',
	'BRYXFR_NIGHTMODE_LIGHT'				=> 'Light',
	'BRYXFR_NIGHTMODE_DARK'					=> 'Dark',
	'BRYXFR_NIGHTMODE_AUTO'					=> 'Follow the device',

	'ACP_BRYXFR_NIGHTMODE'					=> 'Night mode',
	'ACP_BRYXFR_NIGHTMODE_DEFAULT'			=> 'Default appearance',
	'ACP_BRYXFR_NIGHTMODE_DEFAULT_EXPLAIN'	=> 'Appearance of the board for guests and for members who have not chosen one. Members choose theirs with the switch of the header or in the UCP.',
));
