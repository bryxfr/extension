<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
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
	'BRYXFR_BADGES_LEVEL'					=> 'Niveau',
	'BRYXFR_BADGES_LEVEL_NEWCOMER'			=> 'Nouveau venu',
	'BRYXFR_BADGES_LEVEL_MEMBER'			=> 'Membre actif',
	'BRYXFR_BADGES_LEVEL_REGULAR'			=> 'Habitué',
	'BRYXFR_BADGES_LEVEL_SEASONED'			=> 'Confirmé',
	'BRYXFR_BADGES_LEVEL_EXPERT'			=> 'Expert',
	'BRYXFR_BADGES_LEVEL_LEGEND'			=> 'Légende',

	'NOTIFICATION_TYPE_BRYXFR_BADGES_LEVEL'	=> 'J’atteins un nouveau niveau',
	'BRYXFR_BADGES_NOTIFICATION'			=> '<strong>Nouveau niveau</strong> : vous êtes désormais « %s ».',
));
