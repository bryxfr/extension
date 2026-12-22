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
	'NOTIFICATION_TYPE_BRYXFR_REACTIONS'	=> 'Someone reacted to one of my posts',
	'BRYXFR_REACTIONS_NOTIFICATION'			=> '<strong>Reaction</strong> %1$s from %2$s to your post:',
	'BRYXFR_REACTIONS_NOTIFICATION_MANY'	=> '<strong>Reactions</strong> from %s to your post:',
	'BRYXFR_REACTIONS_NOTIFICATION_OTHERS'	=> array(
		1	=> '<strong>Reactions</strong> from %2$s and %1$d other member to your post:',
		2	=> '<strong>Reactions</strong> from %2$s and %1$d other members to your post:',
	),
));
