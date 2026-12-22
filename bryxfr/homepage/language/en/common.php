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
	'BRYXFR_HOMEPAGE_WELCOME'		=> 'Welcome',
	'BRYXFR_HOMEPAGE_LINKS'			=> 'Quick links',
	'BRYXFR_HOMEPAGE_NEWS'			=> 'News',
	'BRYXFR_HOMEPAGE_NEWS_EMPTY'	=> 'No item to show yet.',
	'BRYXFR_HOMEPAGE_CONTEXT'		=> 'About this board',
	'BRYXFR_HOMEPAGE_ACTIVITY'		=> 'Activity overview',
	'BRYXFR_HOMEPAGE_PREVIEW'		=> 'Home panel preview',
	'BRYXFR_HOMEPAGE_EMPTY'			=> 'The panel has no block to show.',
));
