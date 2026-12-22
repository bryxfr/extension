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
	'BRYXFR_MTK_BADGES_LEVEL'			=> 'Level',
	'BRYXFR_MTK_BADGES_LEVEL_NEWCOMER'	=> 'Newcomer',
	'BRYXFR_MTK_BADGES_LEVEL_MEMBER'	=> 'Active member',
	'BRYXFR_MTK_BADGES_LEVEL_REGULAR'	=> 'Regular',
	'BRYXFR_MTK_BADGES_LEVEL_SEASONED'	=> 'Seasoned',
	'BRYXFR_MTK_BADGES_LEVEL_EXPERT'	=> 'Expert',
	'BRYXFR_MTK_BADGES_LEVEL_LEGEND'	=> 'Legend',

	'NOTIFICATION_TYPE_BRYXFR_MTK_BADGES_LEVEL'	=> 'You reach a new level',
	'BRYXFR_MTK_BADGES_NOTIFICATION'			=> '<strong>New level</strong>: you are now “%s”.',

	'NOTIFICATION_TYPE_BRYXFR_MTK_REACTIONS'	=> 'Someone reacts to one of your posts',
	'BRYXFR_MTK_REACTIONS_NOTIFICATION'			=> '<strong>Reaction</strong> %1$s from %2$s to your post:',
	'BRYXFR_MTK_REACTIONS_NOTIFICATION_MANY'	=> '<strong>Reactions</strong> from %s to your post:',
	'BRYXFR_MTK_REACTIONS_NOTIFICATION_OTHERS'	=> array(
		1	=> '<strong>Reactions</strong> from %2$s and %1$d other member to your post:',
		2	=> '<strong>Reactions</strong> from %2$s and %1$d other members to your post:',
	),
));
