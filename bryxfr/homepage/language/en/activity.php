<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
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
	'BRYXFR_HOMEPAGE_ACTIVITY_DURING_HOURS'	=> array(
		1	=> 'over the last hour',
		2	=> 'over the last %d hours',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_DURING_DAYS'	=> array(
		1	=> 'over the last day',
		2	=> 'over the last %d days',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_DURING_WEEKS'	=> array(
		1	=> 'over the last week',
		2	=> 'over the last %d weeks',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_TITLE'		=> 'Activity %s',

	'BRYXFR_HOMEPAGE_ACTIVITY_TOTAL'		=> array(
		1	=> 'In total there was <strong>%1$d</strong> user online: %2$s, %3$s, %4$s and %5$s.',
		2	=> 'In total there were <strong>%1$d</strong> users online: %2$s, %3$s, %4$s and %5$s.',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_REGISTERED'	=> array(
		1	=> '%d registered member',
		2	=> '%d registered members',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_HIDDEN'		=> array(
		1	=> '%d hidden member',
		2	=> '%d hidden members',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_BOTS'			=> array(
		1	=> '%d bot',
		2	=> '%d bots',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_GUESTS'		=> array(
		1	=> '%d guest',
		2	=> '%d guests',
	),

	'BRYXFR_HOMEPAGE_ACTIVITY_NEW'			=> 'Over this period, the board welcomed %1$s, and %2$s and %3$s were published.',
	'BRYXFR_HOMEPAGE_ACTIVITY_NEW_MEMBERS'	=> array(
		1	=> '<strong>%d new member</strong>',
		2	=> '<strong>%d new members</strong>',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_POSTS'		=> array(
		1	=> '<strong>%d new post</strong>',
		2	=> '<strong>%d new posts</strong>',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_TOPICS'		=> array(
		1	=> '<strong>%d new topic</strong>',
		2	=> '<strong>%d new topics</strong>',
	),

	'BRYXFR_HOMEPAGE_ACTIVITY_RECORD'		=> array(
		1	=> 'Record: <strong>%1$d</strong> user online %2$s, reached on %3$s.',
		2	=> 'Record: <strong>%1$d</strong> users online %2$s, reached on %3$s.',
	),

	'BRYXFR_HOMEPAGE_ACTIVITY_CONNECTED'	=> 'Users connected %s:',
	'BRYXFR_HOMEPAGE_ACTIVITY_NOBODY'		=> 'none.',
	'BRYXFR_HOMEPAGE_ACTIVITY_MORE'			=> array(
		1	=> ' and %d other',
		2	=> ' and %d others',
	),
));
