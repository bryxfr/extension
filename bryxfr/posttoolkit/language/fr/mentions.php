<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_POSTTOOLKIT_MENTIONS_LIST'		=> 'Membres à mentionner',
	'BRYXFR_POSTTOOLKIT_MENTIONS_NONE'		=> 'Aucun membre trouvé',
	'BRYXFR_POSTTOOLKIT_MENTIONS_TOO_FAST'	=> 'Trop de recherches. Patientez une minute.',
));
