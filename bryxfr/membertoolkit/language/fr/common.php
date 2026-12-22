<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_MTK_BADGES_LEVEL'			=> 'Niveau',
	'BRYXFR_MTK_BADGES_LEVEL_NEWCOMER'	=> 'Nouveau venu',
	'BRYXFR_MTK_BADGES_LEVEL_MEMBER'	=> 'Membre actif',
	'BRYXFR_MTK_BADGES_LEVEL_REGULAR'	=> 'Habitué',
	'BRYXFR_MTK_BADGES_LEVEL_SEASONED'	=> 'Confirmé',
	'BRYXFR_MTK_BADGES_LEVEL_EXPERT'	=> 'Expert',
	'BRYXFR_MTK_BADGES_LEVEL_LEGEND'	=> 'Légende',

	'NOTIFICATION_TYPE_BRYXFR_MTK_BADGES_LEVEL'	=> 'Vous avez atteint un nouveau niveau',
	'BRYXFR_MTK_BADGES_NOTIFICATION'			=> '<strong>Nouveau niveau</strong> : vous êtes désormais « %s ».',

	'NOTIFICATION_TYPE_BRYXFR_MTK_REACTIONS'	=> 'Quelqu’un a réagi à l’un de vos messages',
	'BRYXFR_MTK_REACTIONS_NOTIFICATION'			=> '<strong>Réaction</strong> %1$s de %2$s à votre message :',
	'BRYXFR_MTK_REACTIONS_NOTIFICATION_MANY'	=> '<strong>Réactions</strong> de %s à votre message :',
	'BRYXFR_MTK_REACTIONS_NOTIFICATION_OTHERS'	=> array(
		1	=> '<strong>Réactions</strong> de %2$s et %1$d autre membre à votre message :',
		2	=> '<strong>Réactions</strong> de %2$s et %1$d autres membres à votre message :',
	),
));
