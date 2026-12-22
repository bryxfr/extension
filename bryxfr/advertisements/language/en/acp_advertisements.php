<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_ADVERTISEMENTS_SETTINGS_EXPLAIN'	=> 'Choose a Google AdSense unit or an image for each place. Advertisements never show on login pages, in the Administration Control Panel or on the print view of topics. AdSense only loads once the visitor has agreed in the consent message of Google, which is set up in your AdSense account (Privacy & messaging).',
	'ACP_BRYXFR_ADVERTISEMENTS_GENERAL'				=> 'General',
	'ACP_BRYXFR_ADVERTISEMENTS_ENABLED'				=> 'Show advertisements',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT'				=> 'AdSense publisher ID',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT_EXPLAIN'		=> 'ca-pub- followed by 16 digits, as shown in your AdSense account. Only needed for AdSense units.',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT_INVALID'		=> 'The publisher ID must be ca-pub- followed by 16 digits.',
	'ACP_BRYXFR_ADVERTISEMENTS_MEMBERS'				=> 'Show to members',
	'ACP_BRYXFR_ADVERTISEMENTS_MEMBERS_EXPLAIN'		=> 'When disabled, only guests see advertisements.',
	'ACP_BRYXFR_ADVERTISEMENTS_HIDE_GROUPS'			=> 'Hide from these groups',
	'ACP_BRYXFR_ADVERTISEMENTS_HIDE_GROUPS_EXPLAIN'	=> 'Members of a selected group never see advertisements. Hold Ctrl (Cmd on a Mac) to select several groups.',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY'			=> 'Frequency in the topic lists',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY_EXPLAIN'	=> 'Number of topics between two advertisements, from 1 to 50.',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY_INVALID'	=> 'The frequency in the topic lists must be between 1 and 50.',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS'				=> 'Count image views and clicks',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_EXPLAIN'		=> 'A view is counted once half of the image has been on screen, a click when its link is followed. Only totals per place are stored: nothing about the visitors is kept, and bots are not counted.',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_TITLE'			=> 'Image views and clicks',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_TITLE_EXPLAIN'	=> 'Only for image advertisements, while counting is enabled. The figures of AdSense are in your AdSense account.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE'				=> 'Place',
	'ACP_BRYXFR_ADVERTISEMENTS_VIEWS'				=> 'Views',
	'ACP_BRYXFR_ADVERTISEMENTS_CLICKS'				=> 'Clicks',
	'ACP_BRYXFR_ADVERTISEMENTS_CTR'					=> 'Click rate',
	'ACP_BRYXFR_ADVERTISEMENTS_RATE'				=> '%s%%',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_RESET'			=> 'Reset the counters',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_RESET_DONE'	=> 'The counters have been reset.',

	'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS_EXPLAIN'		=> 'A test in the visitor’s browser checks whether your advertisements are blocked. If they are, a banner shows at the top of every page of the board and the blocked places are hidden. The board stays fully usable. The result of the test is not sent to the server; only the closing of the banner is kept, for 7 days, in the browser.',
	'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS_NONE'			=> 'The message cannot show yet: advertisements are disabled, or no place has one. Set them in the “Display” tab.',
	'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS_MESSAGE'		=> 'Message to visitors',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK'					=> 'Show a message to visitors who block ads',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK_EXPLAIN'			=> 'Never to bots, on login pages, or to the members and groups who do not see advertisements. An image hosted by the board is rarely blocked: when it shows, there is no message.',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK_MEMBERS'			=> 'Also show it to members',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK_MEMBERS_EXPLAIN'	=> 'When disabled, only guests see the message.',
	'ACP_BRYXFR_ADVERTISEMENTS_MESSAGE'					=> 'Message',
	'ACP_BRYXFR_ADVERTISEMENTS_MESSAGE_EXPLAIN'			=> 'Plain text, %d characters at most. Leave empty for the default message, in the visitor’s language. A “Why advertising?” link to the privacy policy follows it.',
	'ACP_BRYXFR_ADVERTISEMENTS_MESSAGE_LONG'			=> 'The message must not exceed %d characters.',
	'ACP_BRYXFR_ADVERTISEMENTS_PREVIEW'					=> 'Preview',
	'ACP_BRYXFR_ADVERTISEMENTS_PREVIEW_EXPLAIN'			=> 'Shows the saved message at the top of the board index, to you only.',
	'ACP_BRYXFR_ADVERTISEMENTS_PREVIEW_OPEN'			=> 'View the message on the board',
	'ACP_BRYXFR_ADVERTISEMENTS_PRIVACY'					=> 'Privacy policy',
	'ACP_BRYXFR_ADVERTISEMENTS_PRIVACY_SECTION'			=> 'Explain advertising in the privacy policy',
	'ACP_BRYXFR_ADVERTISEMENTS_PRIVACY_SECTION_EXPLAIN'	=> 'Adds an “Advertising” part at the bottom of the board’s privacy policy, according to your settings: AdSense, images, counters, ad blockers. Disable it if your privacy policy already covers them.',

	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_TOP'			=> 'Top of the page',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_TOP_EXPLAIN'	=> 'Board index, forums and topics.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_BOTTOM'		=> 'Bottom of the page',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_BOTTOM_EXPLAIN'	=> 'Board index, forums and topics.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_POST'			=> 'After the first post',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_POST_EXPLAIN'	=> 'In topics, after the first post of each page, if another post follows it.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_LIST'			=> 'In the topic lists',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_LIST_EXPLAIN'	=> 'In forums, between the topics, at the frequency chosen above.',

	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE'				=> 'Advertisement',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_NONE'			=> 'None',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_ADSENSE'		=> 'Google AdSense unit',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_IMAGE'		=> 'Image',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT'				=> 'AdSense unit ID',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT_EXPLAIN'		=> 'Digits only: the ID of a display ad unit of your AdSense account.',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT_INVALID'		=> '%s: the AdSense unit ID must only contain digits.',
	'ACP_BRYXFR_ADVERTISEMENTS_DESKTOP'				=> 'Image',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_EXPLAIN'		=> 'PNG, JPEG, GIF or WebP file of %1$s at most, %2$d pixels per side at most. A new file replaces the image shown.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_DELETE'		=> 'Delete this image',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_MISSING'		=> '%s: choose an image file.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_REFUSED'		=> '%1$s: %2$s',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_UNREADABLE'	=> 'This file is not a readable image.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_FOLDER'		=> 'The folder %s cannot be created or is not writable: check its permissions on the server.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_POST_SIZE'		=> 'The form is larger than the server accepts (post_max_size): nothing was saved. Upload fewer images at a time.',
	'ACP_BRYXFR_ADVERTISEMENTS_MOBILE'				=> 'Image for small screens',
	'ACP_BRYXFR_ADVERTISEMENTS_MOBILE_EXPLAIN'		=> 'Optional. Replaces the image on screens up to 700 pixels wide.',
	'ACP_BRYXFR_ADVERTISEMENTS_LINK'				=> 'Link',
	'ACP_BRYXFR_ADVERTISEMENTS_LINK_INVALID'		=> '%s: the link must start with https://, http:// or /.',
	'ACP_BRYXFR_ADVERTISEMENTS_ALT'					=> 'Image description',
));
