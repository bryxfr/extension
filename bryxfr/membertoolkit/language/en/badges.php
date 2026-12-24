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
	'BRYXFR_MTK_BADGES'					=> 'Badges',
	'BRYXFR_MTK_BADGES_NONE'			=> 'No badge yet.',
	'BRYXFR_MTK_BADGES_POINTS'			=> array(
		0	=> 'No point',
		1	=> '%d point',
		2	=> '%d points',
	),
	'BRYXFR_MTK_BADGES_NEXT'			=> array(
		1	=> '%d more point for the next level',
		2	=> '%d more points for the next level',
	),
	'BRYXFR_MTK_BADGES_PAGE'			=> 'Levels and badges',
	'BRYXFR_MTK_BADGES_PAGE_EXPLAIN'	=> 'Members earn points by taking part in the board. Points raise the level shown under their name, and badges mark milestones.',
	'BRYXFR_MTK_BADGES_OFF'				=> 'Levels and badges are disabled.',
	'BRYXFR_MTK_BADGES_STATUS'			=> 'Your progress',
	'BRYXFR_MTK_BADGES_HOW'				=> 'How to earn points',
	'BRYXFR_MTK_BADGES_RULE_POSTS'		=> '1 point per post, in the forums that count posts.',
	'BRYXFR_MTK_BADGES_RULE_TOPICS'		=> array(
		1	=> '%d point per topic started, in the forums that count posts.',
		2	=> '%d points per topic started, in the forums that count posts.',
	),
	'BRYXFR_MTK_BADGES_RULE_REACTIONS'	=> array(
		1	=> '%d point per reaction received from another member.',
		2	=> '%d points per reaction received from another member.',
	),
	'BRYXFR_MTK_BADGES_LEVELS'			=> 'Levels',
	'BRYXFR_MTK_BADGES_FROM'			=> array(
		0	=> 'From registration',
		1	=> 'From %d point',
		2	=> 'From %d points',
	),
	'BRYXFR_MTK_BADGES_CURRENT'			=> 'Your level',
	'BRYXFR_MTK_BADGES_REACHED'			=> 'Reached',
	'BRYXFR_MTK_BADGES_EARNED'			=> 'Earned',
	'BRYXFR_MTK_BADGES_PROGRESS'		=> '%1$d / %2$d',
	'BRYXFR_MTK_BADGES_PROGRESS_DAYS'	=> '%1$d / %2$d days',

	'BRYXFR_MTK_BADGES_BADGE_POSTS_1'				=> 'First words',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_1_EXPLAIN'		=> 'Wrote a first post.',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_100'				=> 'A hundred posts',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_100_EXPLAIN'		=> 'Wrote 100 posts.',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_500'				=> 'Talkative',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_500_EXPLAIN'		=> 'Wrote 500 posts.',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_1000'			=> 'A thousand posts',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_1000_EXPLAIN'	=> 'Wrote 1,000 posts.',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_5000'			=> 'Pillar of the board',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_5000_EXPLAIN'	=> 'Wrote 5,000 posts.',
	'BRYXFR_MTK_BADGES_BADGE_TOPICS_10'				=> 'Spark',
	'BRYXFR_MTK_BADGES_BADGE_TOPICS_10_EXPLAIN'		=> 'Started 10 topics.',
	'BRYXFR_MTK_BADGES_BADGE_TOPICS_50'				=> 'Storyteller',
	'BRYXFR_MTK_BADGES_BADGE_TOPICS_50_EXPLAIN'		=> 'Started 50 topics.',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_10'			=> 'Liked',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_10_EXPLAIN'	=> 'Received 10 reactions from other members.',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_100'			=> 'Popular',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_100_EXPLAIN'	=> 'Received 100 reactions from other members.',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_500'			=> 'Star',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_500_EXPLAIN'	=> 'Received 500 reactions from other members.',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_365'				=> 'One year',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_365_EXPLAIN'		=> 'Member for a year.',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_730'				=> 'Faithful',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_730_EXPLAIN'		=> 'Member for two years.',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_1825'				=> 'Veteran',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_1825_EXPLAIN'		=> 'Member for five years.',
));
