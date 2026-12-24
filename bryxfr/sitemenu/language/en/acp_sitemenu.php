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
	'ACP_BRYXFR_SITEMENU_MANAGE_EXPLAIN'	=> 'Build the bar shown under the header of the board: pages of the board, other addresses, sub-menus and separators, on three levels at most. On small screens, the left zone folds into a “Menu” button and the right zone stays visible. A page whose link is hidden can still be opened by its address.',
	'ACP_BRYXFR_SITEMENU_LINKS'				=> 'Links',
	'ACP_BRYXFR_SITEMENU_LOOK'				=> 'Appearance',

	'ACP_BRYXFR_SITEMENU_EMPTY'				=> 'The menu is empty: it is not shown on the board. Add a first link, or the pages of the board all at once.',
	'ACP_BRYXFR_SITEMENU_ADD'				=> 'Add a link',
	'ACP_BRYXFR_SITEMENU_ADD_SUB'			=> 'Add a sub-link',
	'ACP_BRYXFR_SITEMENU_EDIT'				=> 'Edit a link',
	'ACP_BRYXFR_SITEMENU_SAVED'				=> 'The site menu has been saved.',
	'ACP_BRYXFR_SITEMENU_DELETE_CONFIRM'	=> 'Are you sure you want to delete the link “%s”?',
	'ACP_BRYXFR_SITEMENU_DELETE_ALL'		=> 'Are you sure you want to delete the link “%2$s” and its sub-links (%1$d)?',
	'ACP_BRYXFR_SITEMENU_NOT_FOUND'			=> 'This link does not exist.',
	'ACP_BRYXFR_SITEMENU_LIMIT'				=> 'The menu cannot hold more than %d links.',
	'ACP_BRYXFR_SITEMENU_STATE'				=> 'State',
	'ACP_BRYXFR_SITEMENU_SHOWN'				=> 'Shown',
	'ACP_BRYXFR_SITEMENU_HIDDEN'			=> 'Hidden',
	'ACP_BRYXFR_SITEMENU_HIDE'				=> 'Hide',
	'ACP_BRYXFR_SITEMENU_SHOW'				=> 'Show',

	'ACP_BRYXFR_SITEMENU_FULL'				=> 'Add the pages of the board',
	'ACP_BRYXFR_SITEMENU_FULL_EXPLAIN'		=> 'Home, community, contact and member area, all at once',
	'ACP_BRYXFR_SITEMENU_FULL_CONFIRM'		=> 'Are you sure you want to add the pages of the board to the menu? Home, community, contact and member area are added after your links. The pages already added with the type “Page of the board” are not repeated. You can then edit, move or delete each link.',
	'ACP_BRYXFR_SITEMENU_FULL_COMMUNITY'	=> 'Community',
	'ACP_BRYXFR_SITEMENU_FULL_ACCOUNT'		=> 'Member area',

	'ACP_BRYXFR_SITEMENU_LINK'				=> 'Link',
	'ACP_BRYXFR_SITEMENU_TYPE'				=> 'Type of link',
	'ACP_BRYXFR_SITEMENU_TYPE_EXPLAIN'		=> 'For a page of the board, phpBB gives the address and the label, in the language of the visitor. The link is only shown when the visitor can open the page.',
	'ACP_BRYXFR_SITEMENU_TYPE_ADDRESS'		=> 'Address',
	'ACP_BRYXFR_SITEMENU_TYPE_PAGE'			=> 'Page of the board',
	'ACP_BRYXFR_SITEMENU_TYPE_TITLE'		=> 'Sub-menu title',
	'ACP_BRYXFR_SITEMENU_TYPE_SEPARATOR'	=> 'Separator',
	'ACP_BRYXFR_SITEMENU_PAGE'				=> 'Page',
	'ACP_BRYXFR_SITEMENU_PAGE_EXPLAIN'		=> 'Login and registration are shown to guests, the pages of the account to logged-in members, and the control panels to the members who may open them. The page Home leads to your main website: it only shows once its address is set in General › Board settings.',
	'ACP_BRYXFR_SITEMENU_PAGES_BOARD'		=> 'Board',
	'ACP_BRYXFR_SITEMENU_PAGES_SEARCH'		=> 'Search',
	'ACP_BRYXFR_SITEMENU_PAGES_COMMUNITY'	=> 'Community',
	'ACP_BRYXFR_SITEMENU_PAGES_ACCOUNT'		=> 'Account',
	'ACP_BRYXFR_SITEMENU_LABEL'				=> 'Label',
	'ACP_BRYXFR_SITEMENU_LABEL_EXPLAIN'		=> 'Optional for a page of the board, and for a separator, which it gives a title.',
	'ACP_BRYXFR_SITEMENU_URL'				=> 'Address',
	'ACP_BRYXFR_SITEMENU_URL_EXPLAIN'		=> 'Full address starting with http:// or https://, or address on this site starting with /, such as /app.php/badges.',
	'ACP_BRYXFR_SITEMENU_ICON'				=> 'Icon',
	'ACP_BRYXFR_SITEMENU_ICON_EXPLAIN'		=> 'Optional. Choose a Font Awesome 7 icon from the list, or type its name (house), its classes (fa-solid fa-house) or the code copied from fontawesome.com. The names of Font Awesome 4 (home, star-o) are converted.',
	'ACP_BRYXFR_SITEMENU_ICON_LIST'			=> 'See all free icons',
	'ACP_BRYXFR_SITEMENU_NEW_WINDOW'		=> 'Open in a new tab',
	'ACP_BRYXFR_SITEMENU_PLACE'				=> 'Place',
	'ACP_BRYXFR_SITEMENU_PARENT'			=> 'Place inside',
	'ACP_BRYXFR_SITEMENU_PARENT_EXPLAIN'	=> 'A link placed inside another one becomes an item of its sub-menu. A separator is always placed in a sub-menu.',
	'ACP_BRYXFR_SITEMENU_PARENT_NONE'		=> 'Menu bar',
	'ACP_BRYXFR_SITEMENU_ZONE'				=> 'Zone',
	'ACP_BRYXFR_SITEMENU_ZONE_EXPLAIN'		=> 'Only for links placed in the bar: a sub-link stays in the zone of the link that holds it.',
	'ACP_BRYXFR_SITEMENU_ZONE_0'			=> 'Left',
	'ACP_BRYXFR_SITEMENU_ZONE_1'			=> 'Right',
	'ACP_BRYXFR_SITEMENU_STYLE'				=> 'Appearance',
	'ACP_BRYXFR_SITEMENU_STYLE_EXPLAIN'		=> 'Only for links placed in the bar: in a sub-menu, a link always keeps its label. On phones, a button or a sub-menu title of the right zone is reduced to its icon, if it has one.',
	'ACP_BRYXFR_SITEMENU_STYLE_0'			=> 'Link',
	'ACP_BRYXFR_SITEMENU_STYLE_1'			=> 'Button',
	'ACP_BRYXFR_SITEMENU_STYLE_2'			=> 'Icon only',
	'ACP_BRYXFR_SITEMENU_STYLE_3'			=> 'Separator',
	'ACP_BRYXFR_SITEMENU_DISPLAY'			=> 'Display',
	'ACP_BRYXFR_SITEMENU_VISIBLE'			=> 'Show the link',
	'ACP_BRYXFR_SITEMENU_AUDIENCE'			=> 'Visible to',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_EXPLAIN'	=> 'Each level includes the next ones: for example, “Moderators” includes administrators and founders. “Guests only” includes nobody else. Hiding a link also hides its sub-links.',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_0'		=> 'Everyone, guests included',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_1'		=> 'Members',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_2'		=> 'Moderators',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_3'		=> 'Administrators',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_4'		=> 'Founders',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_5'		=> 'Guests only',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_PAGE'		=> 'Whoever can open the page',

	'ACP_BRYXFR_SITEMENU_LABEL_INVALID'		=> 'The label must have between 1 and %d characters. An emoji can take 9 of them.',
	'ACP_BRYXFR_SITEMENU_URL_INVALID'		=> 'The address must start with http://, https:// or a single /, contain no spaces and be 255 characters long at most. For a link without address, choose the type “Sub-menu title”.',
	'ACP_BRYXFR_SITEMENU_PAGE_INVALID'		=> 'Choose a page of the board from the list.',
	'ACP_BRYXFR_SITEMENU_SEPARATOR_INVALID'	=> 'A separator must be placed in a sub-menu and cannot have sub-links.',
	'ACP_BRYXFR_SITEMENU_ICON_INVALID'		=> 'This icon is not one of the free icons of Font Awesome 7.',
	'ACP_BRYXFR_SITEMENU_ICON_REQUIRED'		=> 'A link shown as an icon must have an icon.',
	'ACP_BRYXFR_SITEMENU_PARENT_INVALID'	=> 'This link cannot be placed here: the menu has %d levels at most, and a link cannot be placed inside itself or inside a separator.',

	'ACP_BRYXFR_SITEMENU_LOOK_EXPLAIN'		=> 'Look of the bar on the board. The colours follow Theme Editor and Night Mode.',
	'ACP_BRYXFR_SITEMENU_DARK'				=> 'Dark bar',
	'ACP_BRYXFR_SITEMENU_DARK_EXPLAIN'		=> 'The background is almost black, whatever the theme. If this option is disabled, the bar takes the colour of the categories of the board.',
	'ACP_BRYXFR_SITEMENU_UPPERCASE'			=> 'Labels in capitals',
	'ACP_BRYXFR_SITEMENU_UPPERCASE_EXPLAIN'	=> 'Only in the bar: the labels of the sub-menus do not change.',
	'ACP_BRYXFR_SITEMENU_NAME'				=> 'Board name at the start of the bar',
	'ACP_BRYXFR_SITEMENU_NAME_EXPLAIN'		=> 'The name leads to the board index. This option is useful if your header does not show the name of the board.',
));
