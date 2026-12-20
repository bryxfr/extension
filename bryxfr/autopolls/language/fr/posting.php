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
	'BRYXFR_AUTOPOLLS_POSTING_PREVIEW'	=> 'Voir le sondage automatique',
	'BRYXFR_AUTOPOLLS_POLL_REFUSED'		=> 'Le sondage automatique de ce forum est refusé par phpBB : le sujet ne peut pas être publié. Prévenez un administrateur.',
));
