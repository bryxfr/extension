<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_NIGHTMODE_EXPLAIN'			=> 'The moon or sun icon, at the top of the pages, switches between day and night mode. Members can also choose their appearance in the User Control Panel, under Board preferences. The ACP follows the choice made on the board.',
	'ACP_BRYXFR_NIGHTMODE_APPEARANCE'		=> 'Appearance',
	'ACP_BRYXFR_NIGHTMODE_DEFAULT'			=> 'Default appearance',
	'ACP_BRYXFR_NIGHTMODE_DEFAULT_EXPLAIN'	=> 'For guests and members who have not chosen one. “Follow the device” uses the light or dark setting of their computer or phone.',
));
