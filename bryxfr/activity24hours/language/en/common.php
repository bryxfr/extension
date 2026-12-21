<?php
/**
 *
 * Activity Overview. An extension for the phpBB Forum Software package.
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
	'BRYXFR_ACTIVITY24HOURS_TITLE_HOURS'	=> array(
		1	=> 'Activity over the last hour',
		2	=> 'Activity over the last %d hours',
	),
	'BRYXFR_ACTIVITY24HOURS_TITLE_DAYS'		=> array(
		1	=> 'Activity over the last day',
		2	=> 'Activity over the last %d days',
	),
	'BRYXFR_ACTIVITY24HOURS_TITLE_WEEKS'	=> array(
		1	=> 'Activity over the last week',
		2	=> 'Activity over the last %d weeks',
	),

	'BRYXFR_ACTIVITY24HOURS_TOTAL'			=> 'In total %1$s%2$s and %3$s',
	'BRYXFR_ACTIVITY24HOURS_MEMBERS'		=> array(
		0	=> 'no member',
		1	=> '%d member',
		2	=> '%d members',
	),
	'BRYXFR_ACTIVITY24HOURS_HIDDEN'			=> array(
		0	=> '',
		1	=> ' (%d hidden)',
		2	=> ' (%d hidden)',
	),
	'BRYXFR_ACTIVITY24HOURS_GUESTS'			=> array(
		0	=> 'no guest',
		1	=> '%d guest',
		2	=> '%d guests',
	),
	'BRYXFR_ACTIVITY24HOURS_NOBODY'			=> 'No member was active over this period.',
	'BRYXFR_ACTIVITY24HOURS_MORE'			=> array(
		1	=> ' and %d other',
		2	=> ' and %d others',
	),

	'BRYXFR_ACTIVITY24HOURS_POSTS'			=> array(
		0	=> 'No new post',
		1	=> '%d new post',
		2	=> '%d new posts',
	),
	'BRYXFR_ACTIVITY24HOURS_TOPICS'			=> array(
		0	=> 'no new topic',
		1	=> '%d new topic',
		2	=> '%d new topics',
	),
	'BRYXFR_ACTIVITY24HOURS_NEW_MEMBERS'	=> array(
		0	=> 'no new member',
		1	=> '%d new member',
		2	=> '%d new members',
	),
	'BRYXFR_ACTIVITY24HOURS_PREVIOUS'		=> '(previous period: %d)',
	'BRYXFR_ACTIVITY24HOURS_RECORD'			=> 'Most users active over such a period: %1$d on %2$s',
));
