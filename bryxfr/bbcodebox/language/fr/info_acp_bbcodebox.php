<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_BBCB'			=> 'BBCode Box',
	'ACP_BRYXFR_BBCB_MANAGE'	=> 'BBCode Box',

	'LOG_BRYXFR_BBCB_SETTINGS'	=> '<strong>Réglages de BBCode Box modifiés</strong>',
));
