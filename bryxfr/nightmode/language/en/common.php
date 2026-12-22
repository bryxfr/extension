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
	'BRYXFR_NIGHTMODE_TO_DARK'				=> 'Switch to night mode',
	'BRYXFR_NIGHTMODE_TO_LIGHT'				=> 'Switch to day mode',

	'BRYXFR_NIGHTMODE_APPEARANCE'			=> 'Appearance',
	'BRYXFR_NIGHTMODE_APPEARANCE_EXPLAIN'	=> 'Applied on all your devices as soon as you log in. The moon or sun icon at the top of the pages also changes this choice.',
	'BRYXFR_NIGHTMODE_LIGHT'				=> 'Day mode',
	'BRYXFR_NIGHTMODE_DARK'					=> 'Night mode',
	'BRYXFR_NIGHTMODE_AUTO'					=> 'Follow the device',
));
