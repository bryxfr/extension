<?php
/**
 *
 * Robots. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_ROBOTS'				=> 'Robots',
	'ACP_BRYXFR_ROBOTS_SETTINGS'	=> 'robots.txt et robots',

	'LOG_BRYXFR_ROBOTS_SAVED'		=> '<strong>Réglages des robots modifiés</strong>',
));
