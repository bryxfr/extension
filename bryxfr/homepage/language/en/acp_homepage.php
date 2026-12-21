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
	'ACP_BRYXFR_HOMEPAGE_SETTINGS_EXPLAIN'		=> 'The home panel shows above the forums of the board index. Choose its blocks, their order and their texts.',
	'ACP_BRYXFR_HOMEPAGE_PANEL'					=> 'Panel',
	'ACP_BRYXFR_HOMEPAGE_ENABLED'				=> 'Show the panel on the board index',
	'ACP_BRYXFR_HOMEPAGE_ENABLED_EXPLAIN'		=> 'The preview below stays available when the panel is hidden.',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT'				=> 'Layout',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_EXPLAIN'		=> 'The welcome banner and the quick links always span the whole width. Side by side, the other blocks sit two per row and go one under the other on small screens.',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_GRID'			=> 'Blocks side by side',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_STACKED'		=> 'Full width, one block under the other',
	'ACP_BRYXFR_HOMEPAGE_BLOCKS'				=> 'Blocks',
	'ACP_BRYXFR_HOMEPAGE_BLOCKS_EXPLAIN'		=> 'Blocks show by increasing order. A block without content is not shown. An empty title shows the default title.',
	'ACP_BRYXFR_HOMEPAGE_SHOW'					=> 'Show',
	'ACP_BRYXFR_HOMEPAGE_ORDER'					=> 'Order',
	'ACP_BRYXFR_HOMEPAGE_TITLE'					=> 'Title',
	'ACP_BRYXFR_HOMEPAGE_TEXT'					=> 'Text',
	'ACP_BRYXFR_HOMEPAGE_TEXT_EXPLAIN'			=> 'BBCode, smilies and links are allowed. {SITENAME} is replaced with the board name, in the texts and in the titles.',
	'ACP_BRYXFR_HOMEPAGE_LINKS'					=> 'Links',
	'ACP_BRYXFR_HOMEPAGE_LINKS_EXPLAIN'			=> 'One link per line: label | address. The address starts with https:// or http://, with / for an address of this site, or with ./ for a page of the board. 20 links at most.',
	'ACP_BRYXFR_HOMEPAGE_LINKS_PLACEHOLDER'		=> 'Rules | ./viewtopic.php?t=1',
	'ACP_BRYXFR_HOMEPAGE_LINK_INVALID'			=> 'Line %d of the links is not of the form label | address.',
	'ACP_BRYXFR_HOMEPAGE_LINKS_TOO_MANY'		=> 'The links block takes %d links at most.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE'			=> 'Content',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_EXPLAIN'	=> 'New topics list the latest topics created; active topics, the topics with the latest replies; recent posts, the latest posts, one per topic.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_TOPICS'	=> 'New topics',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_ACTIVE'	=> 'Active topics',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_POSTS'		=> 'Recent posts',
	'ACP_BRYXFR_HOMEPAGE_NEWS_FORUMS'			=> 'Forums to include',
	'ACP_BRYXFR_HOMEPAGE_NEWS_FORUMS_EXPLAIN'	=> 'Hold Ctrl (Cmd on macOS) to choose several forums. With no forum chosen, every forum is included. Read permissions always apply.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT'			=> 'Items listed',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_EXPLAIN'	=> 'From the forums each visitor can read, except the forums with a password and those excluded from the feeds. The list is renewed every five minutes.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_INVALID'	=> 'The number of items must be between 1 and %d.',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW'				=> 'Preview',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_EXPLAIN'		=> 'Panel as saved, with your permissions.',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_MOBILE'		=> 'Mobile',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_DESKTOP'		=> 'Desktop',
));
