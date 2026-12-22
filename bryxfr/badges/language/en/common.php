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
	'BRYXFR_BADGES'					=> 'Badges',
	'BRYXFR_BADGES_NONE'			=> 'No badge yet.',
	'BRYXFR_BADGES_POINTS'			=> array(
		0	=> 'No point',
		1	=> '%d point',
		2	=> '%d points',
	),
	'BRYXFR_BADGES_NEXT'			=> array(
		1	=> '%d more point for the next level',
		2	=> '%d more points for the next level',
	),
	'BRYXFR_BADGES_PAGE'			=> 'Levels and badges',
	'BRYXFR_BADGES_PAGE_EXPLAIN'	=> 'Members earn points by taking part in the board. Points raise the level shown under their name; badges reward milestones.',
	'BRYXFR_BADGES_OFF'				=> 'Levels and badges are switched off.',
	'BRYXFR_BADGES_STATUS'			=> 'Your progress',
	'BRYXFR_BADGES_HOW'				=> 'Earning points',
	'BRYXFR_BADGES_RULE_POSTS'		=> '1 point per post, in the forums that count posts.',
	'BRYXFR_BADGES_RULE_TOPICS'		=> array(
		1	=> '%d point per topic started.',
		2	=> '%d points per topic started.',
	),
	'BRYXFR_BADGES_RULE_REACTIONS'	=> array(
		1	=> '%d point per reaction received from another member.',
		2	=> '%d points per reaction received from another member.',
	),
	'BRYXFR_BADGES_LEVELS'			=> 'Levels',
	'BRYXFR_BADGES_FROM'			=> array(
		0	=> 'From registration',
		1	=> 'From %d point',
		2	=> 'From %d points',
	),
	'BRYXFR_BADGES_CURRENT'			=> 'your level',
	'BRYXFR_BADGES_REACHED'			=> 'reached',
	'BRYXFR_BADGES_EARNED'			=> 'Earned',
	'BRYXFR_BADGES_PROGRESS'		=> '%1$d / %2$d',
	'BRYXFR_BADGES_PROGRESS_DAYS'	=> '%1$d / %2$d days',

	'BRYXFR_BADGES_BADGE_POSTS_1'				=> 'First words',
	'BRYXFR_BADGES_BADGE_POSTS_1_EXPLAIN'		=> 'Wrote a first post.',
	'BRYXFR_BADGES_BADGE_POSTS_100'				=> 'Hundred posts',
	'BRYXFR_BADGES_BADGE_POSTS_100_EXPLAIN'		=> 'Wrote 100 posts.',
	'BRYXFR_BADGES_BADGE_POSTS_500'				=> 'Talkative',
	'BRYXFR_BADGES_BADGE_POSTS_500_EXPLAIN'		=> 'Wrote 500 posts.',
	'BRYXFR_BADGES_BADGE_POSTS_1000'			=> 'Thousand posts',
	'BRYXFR_BADGES_BADGE_POSTS_1000_EXPLAIN'	=> 'Wrote 1,000 posts.',
	'BRYXFR_BADGES_BADGE_POSTS_5000'			=> 'Pillar of the board',
	'BRYXFR_BADGES_BADGE_POSTS_5000_EXPLAIN'	=> 'Wrote 5,000 posts.',
	'BRYXFR_BADGES_BADGE_TOPICS_10'				=> 'Spark',
	'BRYXFR_BADGES_BADGE_TOPICS_10_EXPLAIN'		=> 'Started 10 topics.',
	'BRYXFR_BADGES_BADGE_TOPICS_50'				=> 'Storyteller',
	'BRYXFR_BADGES_BADGE_TOPICS_50_EXPLAIN'		=> 'Started 50 topics.',
	'BRYXFR_BADGES_BADGE_REACTIONS_10'			=> 'Liked',
	'BRYXFR_BADGES_BADGE_REACTIONS_10_EXPLAIN'	=> 'Received 10 reactions from other members.',
	'BRYXFR_BADGES_BADGE_REACTIONS_100'			=> 'Popular',
	'BRYXFR_BADGES_BADGE_REACTIONS_100_EXPLAIN'	=> 'Received 100 reactions from other members.',
	'BRYXFR_BADGES_BADGE_REACTIONS_500'			=> 'Star',
	'BRYXFR_BADGES_BADGE_REACTIONS_500_EXPLAIN'	=> 'Received 500 reactions from other members.',
	'BRYXFR_BADGES_BADGE_DAYS_365'				=> 'One year',
	'BRYXFR_BADGES_BADGE_DAYS_365_EXPLAIN'		=> 'Member for a year.',
	'BRYXFR_BADGES_BADGE_DAYS_730'				=> 'Faithful',
	'BRYXFR_BADGES_BADGE_DAYS_730_EXPLAIN'		=> 'Member for two years.',
	'BRYXFR_BADGES_BADGE_DAYS_1825'				=> 'Veteran',
	'BRYXFR_BADGES_BADGE_DAYS_1825_EXPLAIN'		=> 'Member for five years.',

	'ACP_BRYXFR_BADGES'							=> 'Badges and levels',
	'ACP_BRYXFR_BADGES_ENABLED'					=> 'Levels and badges',
	'ACP_BRYXFR_BADGES_ENABLED_EXPLAIN'			=> 'No hides the levels, the badges and their page, and stops their notifications. Points are still counted.',
	'ACP_BRYXFR_BADGES_POST_LEVEL'				=> 'Show the level under the posts',
	'ACP_BRYXFR_BADGES_POST_LEVEL_EXPLAIN'		=> 'The level always shows on the profiles and on the levels page.',
	'ACP_BRYXFR_BADGES_TOPIC_POINTS'			=> 'Points per topic started',
	'ACP_BRYXFR_BADGES_TOPIC_POINTS_EXPLAIN'	=> 'Added to the point earned by the first post of the topic.',
	'ACP_BRYXFR_BADGES_REACTION_POINTS'			=> 'Points per reaction received',
	'ACP_BRYXFR_BADGES_REACTION_POINTS_EXPLAIN'	=> 'Reactions already received still count when reactions are switched off.',
));
