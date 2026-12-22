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
	'BRYXFR_HOMEPAGE_SAMPLE_WELCOME_TITLE'	=> 'Welcome!',
	'BRYXFR_HOMEPAGE_SAMPLE_WELCOME'		=> 'Welcome to our board. Take a look at the latest topics, introduce yourself and join the conversation.

[b]New here?[/b] Register to reply, start topics and follow the discussions you like.',
	'BRYXFR_HOMEPAGE_SAMPLE_CONTEXT_TITLE'	=> 'About this board',
	'BRYXFR_HOMEPAGE_SAMPLE_CONTEXT'		=> 'Use this block to present the board, its rules or the next events. Change this text in the Administration Control Panel, under Extensions › Bryxfr › Home Panel.',
));
