<?php
/**
 *
 * Automatic Polls. An extension for the phpBB Forum Software package.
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
	'BRYXFR_AUTOPOLLS_POSTING_PREVIEW'	=> 'Show the automatic poll',
	'BRYXFR_AUTOPOLLS_POLL_REFUSED'		=> 'phpBB refuses the automatic poll of this forum: the topic cannot be posted. Please contact an administrator.',
));
