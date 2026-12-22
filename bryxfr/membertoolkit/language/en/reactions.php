<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_MTK_REACTIONS_LIKE'		=> 'Like',
	'BRYXFR_MTK_REACTIONS_LOVE'		=> 'Love',
	'BRYXFR_MTK_REACTIONS_LAUGH'	=> 'Funny',
	'BRYXFR_MTK_REACTIONS_WOW'		=> 'Wow',
	'BRYXFR_MTK_REACTIONS_SAD'		=> 'Sad',
	'BRYXFR_MTK_REACTIONS_ANGRY'	=> 'Angry',

	'BRYXFR_MTK_REACTIONS_ADD'			=> 'React',
	'BRYXFR_MTK_REACTIONS_YOU'			=> 'you',
	'BRYXFR_MTK_REACTIONS_AND_OTHERS'	=> array(
		1	=> '%2$s and %1$d other member',
		2	=> '%2$s and %1$d other members',
	),
	'BRYXFR_MTK_REACTIONS_MEMBERS'		=> array(
		0	=> 'No member',
		1	=> '%d member',
		2	=> '%d members',
	),
	'BRYXFR_MTK_REACTIONS_COUNT'		=> array(
		1	=> '%d reaction',
		2	=> '%d reactions',
	),
	'BRYXFR_MTK_REACTIONS'				=> 'Reactions',
	'BRYXFR_MTK_REACTIONS_WHO_ALL'		=> 'See the full list',
	'BRYXFR_MTK_REACTIONS_OTHERS'		=> array(
		1	=> 'and %d other member',
		2	=> 'and %d other members',
	),
	'BRYXFR_MTK_REACTIONS_LOADING'		=> 'Loading…',
	'BRYXFR_MTK_REACTIONS_WHO'			=> 'Who reacted?',
	'BRYXFR_MTK_REACTIONS_ALL'			=> 'All',
	'BRYXFR_MTK_REACTIONS_LABEL'		=> 'Reaction',
	'BRYXFR_MTK_REACTIONS_DATE'			=> 'Date',
	'BRYXFR_MTK_REACTIONS_NONE'			=> 'Nobody has reacted to this post yet.',
	'BRYXFR_MTK_REACTIONS_TOP'			=> 'Most appreciated posts',
	'BRYXFR_MTK_REACTIONS_ADDED'		=> 'Reaction added: %s',
	'BRYXFR_MTK_REACTIONS_REMOVED'		=> 'Reaction removed',
	'BRYXFR_MTK_REACTIONS_LOGIN'		=> 'You must be logged in to react to posts.',
	'BRYXFR_MTK_REACTIONS_OFF'			=> 'Reactions are disabled.',
	'BRYXFR_MTK_REACTIONS_NOT_ALLOWED'	=> 'You cannot react to this post.',
	'BRYXFR_MTK_REACTIONS_NO_POST'		=> 'This post does not exist.',
	'BRYXFR_MTK_REACTIONS_RATE_LIMIT'	=> 'Too many reactions in a short time. Please wait a minute before reacting again.',
));
