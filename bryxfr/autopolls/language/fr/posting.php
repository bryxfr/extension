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
	'BRYXFR_AUTOPOLLS_POSTING_PREVIEW'	=> 'Afficher le sondage automatique',
	'BRYXFR_AUTOPOLLS_POLL_REFUSED'		=> 'phpBB refuse le sondage automatique de ce forum : le sujet ne peut pas être publié. Contactez un administrateur.',
));
