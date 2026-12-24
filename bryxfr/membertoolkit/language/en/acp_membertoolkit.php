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
	'ACP_BRYXFR_MTK_AVATARS_EXPLAIN'				=> 'Avatars uploaded by members are brought to the right size and shown in the lists of members.',
	'ACP_BRYXFR_MTK_RESIZE'							=> 'Avatar resizing',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED'					=> 'Resize uploaded avatars',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_EXPLAIN'			=> 'An avatar that is too large is scaled down to the maximum dimensions of the board (General › Avatar settings) instead of being refused, and turned upright. When disabled, phpBB checks avatars as usual and the settings below have no effect.',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD'			=> 'Resize uploaded avatars',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD_EXPLAIN'	=> 'The GD extension of PHP is not installed on this server: uploaded avatars are not resized, whatever this setting.',
	'ACP_BRYXFR_MTK_RESIZE_STRIP'					=> 'Remove the hidden information of photos',
	'ACP_BRYXFR_MTK_RESIZE_STRIP_EXPLAIN'			=> 'Removes from each uploaded avatar the information stored by the camera (GPS position, model, date taken, comments), without any loss of quality. The image is only encoded again, with the quality set below, when that makes it at least 10% lighter. When disabled, only avatars that are too large or turned sideways are processed.',
	'ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD'				=> 'Maximum size of an uploaded file',
	'ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD_EXPLAIN'		=> 'In KiB, from 0 to 102,400. The avatar is scaled down before the size limit of the board is checked. Enter 0 to apply that same limit to the uploaded file. The PHP upload limit of the server still applies.',
	'ACP_BRYXFR_MTK_RESIZE_QUALITY'					=> 'Image quality',
	'ACP_BRYXFR_MTK_RESIZE_QUALITY_EXPLAIN'			=> 'From 50 to 100, for the JPEG avatars that are modified. The higher the value, the sharper the image and the larger the file.',
	'ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS'			=> 'Maximum number of megapixels',
	'ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS_EXPLAIN'	=> 'From 1 to 100. Larger images are not processed: phpBB refuses them if they exceed the maximum dimensions. Lower this value if the server runs out of memory.',

	'ACP_BRYXFR_MTK_THUMBNAILS'					=> 'Avatars in the lists',
	'ACP_BRYXFR_MTK_THUMBNAILS_ENABLED'			=> 'Show avatars before usernames',
	'ACP_BRYXFR_MTK_THUMBNAILS_ENABLED_EXPLAIN'	=> 'Shows a small round avatar before each username on the member list and the team page. Members without an avatar get the first letter of their name. The board setting “Enable avatars” and the preference of each member still apply.',

	'ACP_BRYXFR_MTK_BADGES'							=> 'Levels and badges',
	'ACP_BRYXFR_MTK_BADGES_EXPLAIN'					=> 'Members earn points with their posts, their topics and the reactions they receive. Points raise their level, and badges reward regular members.',
	'ACP_BRYXFR_MTK_BADGES_ENABLED'					=> 'Enable levels and badges',
	'ACP_BRYXFR_MTK_BADGES_ENABLED_EXPLAIN'			=> 'When disabled, the levels, the badges and their page are hidden, and members no longer get their notifications. Points are still counted.',
	'ACP_BRYXFR_MTK_BADGES_POST_LEVEL'				=> 'Show the level under the name of the authors in the topics',
	'ACP_BRYXFR_MTK_BADGES_POST_LEVEL_EXPLAIN'		=> 'The level is always visible on the profiles and on the levels page.',
	'ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS'			=> 'Points per topic started',
	'ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS_EXPLAIN'	=> 'In addition to the point earned with the first post of the topic, in the forums that count posts.',
	'ACP_BRYXFR_MTK_BADGES_REACTION_POINTS'			=> 'Points per reaction received',
	'ACP_BRYXFR_MTK_BADGES_REACTION_POINTS_EXPLAIN'	=> 'Reactions already received still count, even when reactions are disabled.',

	'ACP_BRYXFR_MTK_REACTIONS'						=> 'Reactions',
	'ACP_BRYXFR_MTK_REACTIONS_EXPLAIN'				=> 'Members react to the posts of others in one click.',
	'ACP_BRYXFR_MTK_REACTIONS_ENABLED'				=> 'Enable reactions',
	'ACP_BRYXFR_MTK_REACTIONS_ENABLED_EXPLAIN'		=> 'When disabled, reactions are hidden and members no longer get their notifications. Those already given are kept and show again once this option is enabled.',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS'			=> 'Show the most appreciated posts from',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS_EXPLAIN'	=> 'Number of posts a topic must have to list its most appreciated posts on its first page. Enter 0 to hide this list.',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT'			=> 'Number of most appreciated posts',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT_EXPLAIN'	=> 'Number of posts shown in this list.',
	'ACP_BRYXFR_MTK_REACTIONS_RATE'					=> 'Reactions per minute',
	'ACP_BRYXFR_MTK_REACTIONS_RATE_EXPLAIN'			=> 'Maximum number of reactions a member can add, change or remove in one minute. Enter 0 for no limit.',
));
