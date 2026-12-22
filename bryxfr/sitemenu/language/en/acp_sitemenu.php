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
	'ACP_BRYXFR_SITEMENU_MANAGE_EXPLAIN'	=> 'Arrange the links of the bar shown under the header of the board. The left zone accepts links and sub-menus (three levels at most), folded into a “Menu” button on small screens; the right zone, always visible, accepts links, buttons and icons, without sub-menus. A page whose link is hidden can still be opened by its address.',
	'ACP_BRYXFR_SITEMENU_EMPTY'				=> 'The menu is empty: it is not shown on the board.',
	'ACP_BRYXFR_SITEMENU_ADD'				=> 'Add a link',
	'ACP_BRYXFR_SITEMENU_EDIT'				=> 'Edit a link',
	'ACP_BRYXFR_SITEMENU_SAVED'				=> 'The site menu has been saved.',
	'ACP_BRYXFR_SITEMENU_DELETE_CONFIRM'	=> 'Are you sure you want to delete the link “%s”?',
	'ACP_BRYXFR_SITEMENU_HAS_CHILDREN'		=> 'This link has sub-links: move or delete them first.',
	'ACP_BRYXFR_SITEMENU_NOT_FOUND'			=> 'This link does not exist.',
	'ACP_BRYXFR_SITEMENU_LIMIT'				=> 'The menu cannot hold more than %d links.',
	'ACP_BRYXFR_SITEMENU_STATE'				=> 'State',
	'ACP_BRYXFR_SITEMENU_SHOWN'				=> 'Shown',
	'ACP_BRYXFR_SITEMENU_HIDDEN'			=> 'Hidden',
	'ACP_BRYXFR_SITEMENU_HIDE'				=> 'Hide',
	'ACP_BRYXFR_SITEMENU_SHOW'				=> 'Show',
	'ACP_BRYXFR_SITEMENU_NO_URL'			=> 'Sub-menu title',

	'ACP_BRYXFR_SITEMENU_LINK'				=> 'Link',
	'ACP_BRYXFR_SITEMENU_LABEL'				=> 'Label',
	'ACP_BRYXFR_SITEMENU_URL'				=> 'Address',
	'ACP_BRYXFR_SITEMENU_URL_EXPLAIN'		=> 'Full address starting with http:// or https://, or address on this site starting with /, such as /memberlist.php. In the left zone, leave this field empty to make a plain sub-menu title.',
	'ACP_BRYXFR_SITEMENU_ICON'				=> 'Icon',
	'ACP_BRYXFR_SITEMENU_ICON_EXPLAIN'		=> 'Optional. Choose a Font Awesome 7 icon from the list, or type its name (house), its classes (fa-solid fa-house) or the code copied from fontawesome.com. The names of Font Awesome 4 (home, star-o) are converted.',
	'ACP_BRYXFR_SITEMENU_ICON_LIST'			=> 'See all free icons',
	'ACP_BRYXFR_SITEMENU_NEW_WINDOW'		=> 'Open in a new tab',
	'ACP_BRYXFR_SITEMENU_PLACE'				=> 'Place',
	'ACP_BRYXFR_SITEMENU_PARENT'			=> 'Place inside',
	'ACP_BRYXFR_SITEMENU_PARENT_EXPLAIN'	=> 'A link placed inside another one becomes an item of its sub-menu, in the left zone.',
	'ACP_BRYXFR_SITEMENU_PARENT_NONE'		=> 'Menu bar',
	'ACP_BRYXFR_SITEMENU_ZONE'				=> 'Zone',
	'ACP_BRYXFR_SITEMENU_ZONE_EXPLAIN'		=> 'Only for links placed in the bar: a sub-link is always in the left zone.',
	'ACP_BRYXFR_SITEMENU_ZONE_0'			=> 'Left',
	'ACP_BRYXFR_SITEMENU_ZONE_1'			=> 'Right',
	'ACP_BRYXFR_SITEMENU_STYLE'				=> 'Appearance',
	'ACP_BRYXFR_SITEMENU_STYLE_EXPLAIN'		=> 'Only for links placed in the bar: in a sub-menu, a link always keeps its label. On phones, a button of the right zone is reduced to its icon, if it has one.',
	'ACP_BRYXFR_SITEMENU_STYLE_0'			=> 'Link',
	'ACP_BRYXFR_SITEMENU_STYLE_1'			=> 'Button',
	'ACP_BRYXFR_SITEMENU_STYLE_2'			=> 'Icon only',
	'ACP_BRYXFR_SITEMENU_DISPLAY'			=> 'Display',
	'ACP_BRYXFR_SITEMENU_VISIBLE'			=> 'Show the link',
	'ACP_BRYXFR_SITEMENU_AUDIENCE'			=> 'Visible to',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_EXPLAIN'	=> 'Each level includes the next ones: for example, “Moderators” includes administrators and founders. Hiding a link also hides its sub-links.',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_0'		=> 'Everyone, guests included',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_1'		=> 'Members',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_2'		=> 'Moderators',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_3'		=> 'Administrators',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_4'		=> 'Founders',

	'ACP_BRYXFR_SITEMENU_LABEL_INVALID'		=> 'The label must have between 1 and %d characters.',
	'ACP_BRYXFR_SITEMENU_URL_INVALID'		=> 'The address must start with http://, https:// or a single /, contain no spaces and be 255 characters long at most.',
	'ACP_BRYXFR_SITEMENU_URL_REQUIRED'		=> 'A link of the right zone must have an address.',
	'ACP_BRYXFR_SITEMENU_ICON_INVALID'		=> 'This icon is not one of the free icons of Font Awesome 7.',
	'ACP_BRYXFR_SITEMENU_ICON_REQUIRED'		=> 'A link shown as an icon must have an icon.',
	'ACP_BRYXFR_SITEMENU_PARENT_INVALID'	=> 'This link cannot be placed here: sub-menus are in the left zone, have %d levels at most, and a link cannot be placed inside itself.',
	'ACP_BRYXFR_SITEMENU_ZONE_RIGHT'		=> 'A link that has sub-links must stay in the left zone.',
));
