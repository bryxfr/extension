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
	'BRYXFR_REACTIONS_LIKE'			=> 'Like',
	'BRYXFR_REACTIONS_LOVE'			=> 'Love',
	'BRYXFR_REACTIONS_LAUGH'		=> 'Funny',
	'BRYXFR_REACTIONS_WOW'			=> 'Wow',
	'BRYXFR_REACTIONS_SAD'			=> 'Sad',
	'BRYXFR_REACTIONS_ANGRY'		=> 'Angry',

	'BRYXFR_REACTIONS_ADD'			=> 'React',
	'BRYXFR_REACTIONS_YOU'			=> 'you',
	'BRYXFR_REACTIONS_AND_OTHERS'	=> array(
		1	=> '%2$s and %1$d other member',
		2	=> '%2$s and %1$d other members',
	),
	'BRYXFR_REACTIONS_MEMBERS'		=> array(
		0	=> 'No member',
		1	=> '%d member',
		2	=> '%d members',
	),
	'BRYXFR_REACTIONS_COUNT'		=> array(
		1	=> '%d reaction',
		2	=> '%d reactions',
	),
	'BRYXFR_REACTIONS'				=> 'Reactions',
	'BRYXFR_REACTIONS_WHO_ALL'		=> 'See the full list',
	'BRYXFR_REACTIONS_OTHERS'		=> array(
		1	=> 'and %d other member',
		2	=> 'and %d other members',
	),
	'BRYXFR_REACTIONS_LOADING'		=> 'Loading…',
	'BRYXFR_REACTIONS_WHO'			=> 'Who reacted?',
	'BRYXFR_REACTIONS_ALL'			=> 'All',
	'BRYXFR_REACTIONS_LABEL'		=> 'Reaction',
	'BRYXFR_REACTIONS_DATE'			=> 'Date',
	'BRYXFR_REACTIONS_NONE'			=> 'Nobody reacted to this post yet.',
	'BRYXFR_REACTIONS_TOP'			=> 'Most appreciated posts',
	'BRYXFR_REACTIONS_ADDED'		=> 'Reaction added: %s',
	'BRYXFR_REACTIONS_REMOVED'		=> 'Reaction removed',
	'BRYXFR_REACTIONS_LOGIN'		=> 'You must be logged in to react to posts.',
	'BRYXFR_REACTIONS_OFF'			=> 'Reactions are switched off.',
	'BRYXFR_REACTIONS_NOT_ALLOWED'	=> 'You cannot react to this post.',
	'BRYXFR_REACTIONS_NO_POST'		=> 'This post does not exist.',
	'BRYXFR_REACTIONS_RATE_LIMIT'	=> 'Too many reactions in a short time. Please wait a minute before reacting again.',

	'ACP_BRYXFR_REACTIONS'					=> 'Reactions',
	'ACP_BRYXFR_REACTIONS_ENABLED'			=> 'Reactions to posts',
	'ACP_BRYXFR_REACTIONS_ENABLED_EXPLAIN'	=> 'No hides the reactions and stops their notifications. Those already given are kept and show again when you switch back to Yes.',
	'ACP_BRYXFR_REACTIONS_TOP_POSTS'		=> 'Most appreciated posts from',
	'ACP_BRYXFR_REACTIONS_TOP_POSTS_EXPLAIN'	=> 'Number of posts from which a topic lists its most appreciated posts on its first page. 0 hides the list.',
	'ACP_BRYXFR_REACTIONS_TOP_COUNT'		=> 'Most appreciated posts listed',
	'ACP_BRYXFR_REACTIONS_TOP_COUNT_EXPLAIN'	=> 'Number of posts in the list.',
	'ACP_BRYXFR_REACTIONS_RATE'				=> 'Reactions per minute',
	'ACP_BRYXFR_REACTIONS_RATE_EXPLAIN'		=> 'Highest number of reactions a member can add, change or remove in one minute. 0 removes the limit.',
));
