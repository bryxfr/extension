<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_SITEMENU_MANAGE_EXPLAIN'	=> 'Links shown in a bar under the header of the board. The left zone holds links and sub-menus (three levels at most); the right zone holds links, buttons and icons, without sub-menu.',
	'ACP_BRYXFR_SITEMENU_EMPTY'				=> 'No link in this zone.',
	'ACP_BRYXFR_SITEMENU_ADD'				=> 'Add a link',
	'ACP_BRYXFR_SITEMENU_EDIT'				=> 'Change a link',
	'ACP_BRYXFR_SITEMENU_ADDED'				=> 'The link has been added.',
	'ACP_BRYXFR_SITEMENU_EDITED'			=> 'The link has been changed.',
	'ACP_BRYXFR_SITEMENU_DELETED'			=> 'The link has been deleted.',
	'ACP_BRYXFR_SITEMENU_DELETE_CONFIRM'	=> 'Delete the link “%s”?',
	'ACP_BRYXFR_SITEMENU_HAS_CHILDREN'		=> 'This link has sub-links: move or delete them first.',
	'ACP_BRYXFR_SITEMENU_NOT_FOUND'			=> 'This link does not exist.',
	'ACP_BRYXFR_SITEMENU_LIMIT'				=> 'The menu holds %d links at most.',
	'ACP_BRYXFR_SITEMENU_HIDDEN'			=> 'hidden',
	'ACP_BRYXFR_SITEMENU_HIDE'				=> 'Hide',
	'ACP_BRYXFR_SITEMENU_SHOW'				=> 'Show',
	'ACP_BRYXFR_SITEMENU_NO_URL'			=> 'Sub-menu title',

	'ACP_BRYXFR_SITEMENU_LINK'				=> 'Link',
	'ACP_BRYXFR_SITEMENU_LABEL'				=> 'Label',
	'ACP_BRYXFR_SITEMENU_URL'				=> 'Address',
	'ACP_BRYXFR_SITEMENU_URL_EXPLAIN'		=> 'Full address starting with http:// or https://, or path of the site starting with /, such as /memberlist.php. Left empty, a link of the left zone is only the title of its sub-menu.',
	'ACP_BRYXFR_SITEMENU_ICON'				=> 'Icon',
	'ACP_BRYXFR_SITEMENU_ICON_EXPLAIN'		=> 'Optional. Name of a Font Awesome 4 icon, such as home, envelope or fa-book.',
	'ACP_BRYXFR_SITEMENU_NEW_WINDOW'		=> 'Open in a new tab',
	'ACP_BRYXFR_SITEMENU_PLACE'				=> 'Place',
	'ACP_BRYXFR_SITEMENU_PARENT'			=> 'Inside',
	'ACP_BRYXFR_SITEMENU_PARENT_EXPLAIN'	=> 'A link placed inside another one is part of its sub-menu, in the left zone.',
	'ACP_BRYXFR_SITEMENU_PARENT_NONE'		=> 'Bar of the menu',
	'ACP_BRYXFR_SITEMENU_ZONE'				=> 'Zone',
	'ACP_BRYXFR_SITEMENU_ZONE_EXPLAIN'		=> 'Only for a link of the bar: a sub-link stays in the left zone.',
	'ACP_BRYXFR_SITEMENU_ZONE_0'			=> 'Left',
	'ACP_BRYXFR_SITEMENU_ZONE_1'			=> 'Right',
	'ACP_BRYXFR_SITEMENU_STYLE'				=> 'Shown as',
	'ACP_BRYXFR_SITEMENU_STYLE_0'			=> 'Link',
	'ACP_BRYXFR_SITEMENU_STYLE_1'			=> 'Button',
	'ACP_BRYXFR_SITEMENU_STYLE_2'			=> 'Icon only',
	'ACP_BRYXFR_SITEMENU_DISPLAY'			=> 'Display',
	'ACP_BRYXFR_SITEMENU_VISIBLE'			=> 'Shown',
	'ACP_BRYXFR_SITEMENU_AUDIENCE'			=> 'Seen by',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_EXPLAIN'	=> 'Each level includes the next ones. A hidden link hides its sub-links.',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_0'		=> 'Everyone, guests included',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_1'		=> 'Members',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_2'		=> 'Moderators',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_3'		=> 'Administrators',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_4'		=> 'Founders',

	'ACP_BRYXFR_SITEMENU_LABEL_INVALID'		=> 'The label must have from 1 to %d characters.',
	'ACP_BRYXFR_SITEMENU_URL_INVALID'		=> 'The address must start with http://, https:// or a single /, without spaces, and have 255 characters at most.',
	'ACP_BRYXFR_SITEMENU_URL_REQUIRED'		=> 'A link of the right zone needs an address.',
	'ACP_BRYXFR_SITEMENU_ICON_INVALID'		=> 'This icon name cannot be used.',
	'ACP_BRYXFR_SITEMENU_ICON_REQUIRED'		=> 'A link shown as an icon only needs an icon.',
	'ACP_BRYXFR_SITEMENU_PARENT_INVALID'	=> 'This link cannot go there: sub-menus are in the left zone and have %d levels at most, and a link cannot go inside itself.',
	'ACP_BRYXFR_SITEMENU_ZONE_RIGHT'		=> 'A link with sub-links stays in the left zone.',
));
