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
	'ACP_BRYXFR_MTK_SETTINGS'	=> 'Settings',

	'ACP_BRYXFR_MTK_AVATARS'						=> 'Avatars',
	'ACP_BRYXFR_MTK_AVATARS_EXPLAIN'				=> 'Avatars sent by the members brought to the right size, and shown in the lists of members.',
	'ACP_BRYXFR_MTK_RESIZE'							=> 'Avatar resizing',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED'					=> 'Resize the avatars that are sent',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_EXPLAIN'			=> 'Scale an avatar that is too large down to the maximum dimensions of the board (General › Avatar settings) instead of refusing it, and turn it upright. When disabled, phpBB checks the avatars as usual and the settings below have no effect.',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD'			=> 'Resize the avatars that are sent',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD_EXPLAIN'	=> 'The GD extension of PHP is missing on this server: the avatars that are sent are not resized, whatever this setting.',
	'ACP_BRYXFR_MTK_RESIZE_STRIP'					=> 'Remove photo information',
	'ACP_BRYXFR_MTK_RESIZE_STRIP_EXPLAIN'			=> 'Remove the information stored in every uploaded avatar (GPS position, camera, date taken, comments) without encoding it again, so no quality is lost. When disabled, only avatars that are too large or turned sideways are processed.',
	'ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD'				=> 'Largest photo accepted',
	'ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD_EXPLAIN'		=> 'Largest file accepted when an avatar is sent, in KiB (0 to 102,400). It is scaled down before the avatar size limit of the board is checked. 0 keeps the board limit for the sent file. The PHP upload limit of the server still applies.',
	'ACP_BRYXFR_MTK_RESIZE_QUALITY'					=> 'Image quality',
	'ACP_BRYXFR_MTK_RESIZE_QUALITY_EXPLAIN'			=> 'Quality of the JPEG and WebP avatars written again (50 to 100). Higher means sharper and heavier.',
	'ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS'			=> 'Largest image processed',
	'ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS_EXPLAIN'	=> 'In megapixels (1 to 100). Larger images are left as sent: phpBB refuses them if they exceed the maximum dimensions. Lower this value if the server runs out of memory.',

	'ACP_BRYXFR_MTK_THUMBNAILS'					=> 'Avatars in the lists',
	'ACP_BRYXFR_MTK_THUMBNAILS_ENABLED'			=> 'Show avatars before usernames',
	'ACP_BRYXFR_MTK_THUMBNAILS_ENABLED_EXPLAIN'	=> 'Show a small round avatar before each username on the member list and the team page. Members without an avatar get the first letter of their name. The board setting “Enable avatars” and the preference of each member still apply.',

	'ACP_BRYXFR_MTK_BADGES'							=> 'Levels and badges',
	'ACP_BRYXFR_MTK_BADGES_EXPLAIN'					=> 'Members earn points with their posts, their topics and the reactions they receive. Points give levels, and badges reward regular members.',
	'ACP_BRYXFR_MTK_BADGES_ENABLED'					=> 'Levels and badges',
	'ACP_BRYXFR_MTK_BADGES_ENABLED_EXPLAIN'			=> 'No hides the levels, the badges and their page, and stops their notifications. Points are still counted.',
	'ACP_BRYXFR_MTK_BADGES_POST_LEVEL'				=> 'Show the level under the posts',
	'ACP_BRYXFR_MTK_BADGES_POST_LEVEL_EXPLAIN'		=> 'The level always shows on the profiles and on the levels page.',
	'ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS'			=> 'Points per topic started',
	'ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS_EXPLAIN'	=> 'Added to the point earned by the first post of the topic.',
	'ACP_BRYXFR_MTK_BADGES_REACTION_POINTS'			=> 'Points per reaction received',
	'ACP_BRYXFR_MTK_BADGES_REACTION_POINTS_EXPLAIN'	=> 'Reactions already received still count when reactions are switched off.',

	'ACP_BRYXFR_MTK_REACTIONS'						=> 'Reactions',
	'ACP_BRYXFR_MTK_REACTIONS_EXPLAIN'				=> 'Members react to the posts of the others in one click.',
	'ACP_BRYXFR_MTK_REACTIONS_ENABLED'				=> 'Reactions to posts',
	'ACP_BRYXFR_MTK_REACTIONS_ENABLED_EXPLAIN'		=> 'No hides the reactions and stops their notifications. Those already given are kept and show again when you switch back to Yes.',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS'			=> 'Most appreciated posts from',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS_EXPLAIN'	=> 'Number of posts from which a topic lists its most appreciated posts on its first page. 0 hides the list.',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT'			=> 'Most appreciated posts listed',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT_EXPLAIN'	=> 'Number of posts in the list.',
	'ACP_BRYXFR_MTK_REACTIONS_RATE'					=> 'Reactions per minute',
	'ACP_BRYXFR_MTK_REACTIONS_RATE_EXPLAIN'			=> 'Highest number of reactions a member can add, change or remove in one minute. 0 removes the limit.',
));
