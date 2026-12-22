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
	'BRYXFR_MTK_REACTIONS_LIKE'		=> 'J’aime',
	'BRYXFR_MTK_REACTIONS_LOVE'		=> 'J’adore',
	'BRYXFR_MTK_REACTIONS_LAUGH'	=> 'Drôle',
	'BRYXFR_MTK_REACTIONS_WOW'		=> 'Waouh',
	'BRYXFR_MTK_REACTIONS_SAD'		=> 'Triste',
	'BRYXFR_MTK_REACTIONS_ANGRY'	=> 'En colère',

	'BRYXFR_MTK_REACTIONS_ADD'			=> 'Réagir',
	'BRYXFR_MTK_REACTIONS_YOU'			=> 'vous',
	'BRYXFR_MTK_REACTIONS_AND_OTHERS'	=> array(
		1	=> '%2$s et %1$d autre membre',
		2	=> '%2$s et %1$d autres membres',
	),
	'BRYXFR_MTK_REACTIONS_MEMBERS'		=> array(
		0	=> 'Aucun membre',
		1	=> '%d membre',
		2	=> '%d membres',
	),
	'BRYXFR_MTK_REACTIONS_COUNT'		=> array(
		1	=> '%d réaction',
		2	=> '%d réactions',
	),
	'BRYXFR_MTK_REACTIONS'				=> 'Réactions',
	'BRYXFR_MTK_REACTIONS_WHO_ALL'		=> 'Voir la liste complète',
	'BRYXFR_MTK_REACTIONS_OTHERS'		=> array(
		1	=> 'et %d autre membre',
		2	=> 'et %d autres membres',
	),
	'BRYXFR_MTK_REACTIONS_LOADING'		=> 'Chargement…',
	'BRYXFR_MTK_REACTIONS_WHO'			=> 'Qui a réagi ?',
	'BRYXFR_MTK_REACTIONS_ALL'			=> 'Toutes',
	'BRYXFR_MTK_REACTIONS_LABEL'		=> 'Réaction',
	'BRYXFR_MTK_REACTIONS_DATE'			=> 'Date',
	'BRYXFR_MTK_REACTIONS_NONE'			=> 'Personne n’a encore réagi à ce message.',
	'BRYXFR_MTK_REACTIONS_TOP'			=> 'Messages les plus appréciés',
	'BRYXFR_MTK_REACTIONS_ADDED'		=> 'Réaction ajoutée : %s',
	'BRYXFR_MTK_REACTIONS_REMOVED'		=> 'Réaction retirée',
	'BRYXFR_MTK_REACTIONS_LOGIN'		=> 'Vous devez être connecté pour réagir aux messages.',
	'BRYXFR_MTK_REACTIONS_OFF'			=> 'Les réactions sont désactivées.',
	'BRYXFR_MTK_REACTIONS_NOT_ALLOWED'	=> 'Vous ne pouvez pas réagir à ce message.',
	'BRYXFR_MTK_REACTIONS_NO_POST'		=> 'Ce message n’existe pas.',
	'BRYXFR_MTK_REACTIONS_RATE_LIMIT'	=> 'Trop de réactions en peu de temps. Patientez une minute avant de réagir à nouveau.',
));
