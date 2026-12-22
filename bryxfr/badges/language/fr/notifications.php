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
	'NOTIFICATION_TYPE_BRYXFR_REACTIONS'	=> 'Quelqu’un a réagi à l’un de mes messages',
	'BRYXFR_REACTIONS_NOTIFICATION'			=> '<strong>Réaction</strong> %1$s de %2$s à votre message :',
	'BRYXFR_REACTIONS_NOTIFICATION_MANY'	=> '<strong>Réactions</strong> de %s à votre message :',
	'BRYXFR_REACTIONS_NOTIFICATION_OTHERS'	=> array(
		1	=> '<strong>Réactions</strong> de %2$s et %1$d autre membre à votre message :',
		2	=> '<strong>Réactions</strong> de %2$s et %1$d autres membres à votre message :',
	),
));
