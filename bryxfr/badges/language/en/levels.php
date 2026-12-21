<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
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
	'BRYXFR_BADGES_LEVEL'					=> 'Level',
	'BRYXFR_BADGES_LEVEL_NEWCOMER'			=> 'Newcomer',
	'BRYXFR_BADGES_LEVEL_MEMBER'			=> 'Active member',
	'BRYXFR_BADGES_LEVEL_REGULAR'			=> 'Regular',
	'BRYXFR_BADGES_LEVEL_SEASONED'			=> 'Seasoned',
	'BRYXFR_BADGES_LEVEL_EXPERT'			=> 'Expert',
	'BRYXFR_BADGES_LEVEL_LEGEND'			=> 'Legend',

	'NOTIFICATION_TYPE_BRYXFR_BADGES_LEVEL'	=> 'I reach a new level',
	'BRYXFR_BADGES_NOTIFICATION'			=> '<strong>New level</strong>: you are now “%s”.',
));
