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
	'ACP_BRYXFR_HOMEPAGE_SETTINGS_EXPLAIN'			=> 'The home panel shows on the board index, above the list of forums. Choose its blocks, their order and their texts.',
	'ACP_BRYXFR_HOMEPAGE_PANEL'						=> 'Panel',
	'ACP_BRYXFR_HOMEPAGE_ENABLED'					=> 'Show the panel on the board index',
	'ACP_BRYXFR_HOMEPAGE_ENABLED_EXPLAIN'			=> 'The preview below stays available even when the panel is hidden.',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT'					=> 'Layout',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_EXPLAIN'			=> 'The welcome banner and the quick links always take the whole width. The other blocks can show two per row; on small screens, they go one below the other.',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_GRID'				=> 'Blocks side by side',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_STACKED'			=> 'Full width, one block below the other',
	'ACP_BRYXFR_HOMEPAGE_BLOCKS'					=> 'Blocks',
	'ACP_BRYXFR_HOMEPAGE_BLOCKS_EXPLAIN'			=> 'Blocks show from the lowest order number to the highest. The quick links and the “About this board” block are hidden when they are empty. If its title is empty, a block takes its default title.',
	'ACP_BRYXFR_HOMEPAGE_SHOW'						=> 'Show',
	'ACP_BRYXFR_HOMEPAGE_ORDER'						=> 'Order',
	'ACP_BRYXFR_HOMEPAGE_TITLE'						=> 'Title',
	'ACP_BRYXFR_HOMEPAGE_TEXT'						=> 'Text',
	'ACP_BRYXFR_HOMEPAGE_TEXT_EXPLAIN'				=> 'You can use BBCodes, smilies and links. In texts and titles, {SITENAME} is replaced with the name of the board.',
	'ACP_BRYXFR_HOMEPAGE_LINKS'						=> 'Links',
	'ACP_BRYXFR_HOMEPAGE_LINKS_EXPLAIN'				=> 'One link per line, in the form: label | address. The address starts with https:// or http://, with / for an address of this site, or with ./ for a page of the board. 20 links at most.',
	'ACP_BRYXFR_HOMEPAGE_LINKS_PLACEHOLDER'			=> 'Rules | ./viewtopic.php?t=1',
	'ACP_BRYXFR_HOMEPAGE_LINK_INVALID'				=> 'Line %d of the links is not in the form “label | address”.',
	'ACP_BRYXFR_HOMEPAGE_LINKS_TOO_MANY'			=> 'The quick links block takes %d links at most.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE'				=> 'Content',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_EXPLAIN'		=> 'New topics: the latest topics created. Active topics: the topics with the latest replies. Recent posts: the latest posts, one per topic.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_TOPICS'		=> 'New topics',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_ACTIVE'		=> 'Active topics',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_POSTS'			=> 'Recent posts',
	'ACP_BRYXFR_HOMEPAGE_NEWS_FORUMS'				=> 'Forums to include',
	'ACP_BRYXFR_HOMEPAGE_NEWS_FORUMS_EXPLAIN'		=> 'If you select no forum, all the forums are included. Hold Ctrl (Cmd on a Mac) to select several forums. Read permissions always apply.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT'				=> 'Number of items',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_EXPLAIN'		=> 'Visitors only see items from the forums they can read. Forums with a password and forums excluded from the feeds are left out. The list is updated every five minutes.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_INVALID'		=> 'The number of items must be between 1 and %d.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD'			=> 'Period',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD_EXPLAIN'	=> '31 days at most: 744 hours, 31 days or 4 weeks. Each length of period has its own record, kept for six weeks.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD_INVALID'	=> 'The activity period must be between 1 and %d.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT'				=> 'Unit of the period',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_HOURS'		=> 'Hours',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_DAYS'		=> 'Days',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_WEEKS'		=> 'Weeks',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE'			=> 'Position',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_EXPLAIN'	=> 'In the panel, the block follows its order number. Under the statistics, at the bottom of the board index, it shows even when the panel is hidden, and it is not part of the preview.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_PANEL'		=> 'In the panel',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_STATISTICS'	=> 'Under the statistics of the board index',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERMISSION'		=> 'Only users with the permission “Can see the activity overview on the board index” (“Misc” tab of the user permissions) see this block. Visits are only recorded while the block is shown.',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW'					=> 'Preview',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_EXPLAIN'			=> 'The panel as saved, seen with your permissions.',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_MOBILE'			=> 'Mobile',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_DESKTOP'			=> 'Desktop',
));
