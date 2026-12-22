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
	'BRYXFR_REACTIONS_LIKE'			=> 'J’aime',
	'BRYXFR_REACTIONS_LOVE'			=> 'J’adore',
	'BRYXFR_REACTIONS_LAUGH'		=> 'Drôle',
	'BRYXFR_REACTIONS_WOW'			=> 'Waouh',
	'BRYXFR_REACTIONS_SAD'			=> 'Triste',
	'BRYXFR_REACTIONS_ANGRY'		=> 'En colère',

	'BRYXFR_REACTIONS_ADD'			=> 'Réagir',
	'BRYXFR_REACTIONS_YOU'			=> 'vous',
	'BRYXFR_REACTIONS_AND_OTHERS'	=> array(
		1	=> '%2$s et %1$d autre membre',
		2	=> '%2$s et %1$d autres membres',
	),
	'BRYXFR_REACTIONS_MEMBERS'		=> array(
		0	=> 'Aucun membre',
		1	=> '%d membre',
		2	=> '%d membres',
	),
	'BRYXFR_REACTIONS_COUNT'		=> array(
		1	=> '%d réaction',
		2	=> '%d réactions',
	),
	'BRYXFR_REACTIONS'				=> 'Réactions',
	'BRYXFR_REACTIONS_WHO_ALL'		=> 'Voir la liste complète',
	'BRYXFR_REACTIONS_OTHERS'		=> array(
		1	=> 'et %d autre membre',
		2	=> 'et %d autres membres',
	),
	'BRYXFR_REACTIONS_LOADING'		=> 'Chargement…',
	'BRYXFR_REACTIONS_WHO'			=> 'Qui a réagi ?',
	'BRYXFR_REACTIONS_ALL'			=> 'Toutes',
	'BRYXFR_REACTIONS_LABEL'		=> 'Réaction',
	'BRYXFR_REACTIONS_DATE'			=> 'Date',
	'BRYXFR_REACTIONS_NONE'			=> 'Personne n’a encore réagi à ce message.',
	'BRYXFR_REACTIONS_TOP'			=> 'Messages les plus appréciés',
	'BRYXFR_REACTIONS_ADDED'		=> 'Réaction ajoutée : %s',
	'BRYXFR_REACTIONS_REMOVED'		=> 'Réaction retirée',
	'BRYXFR_REACTIONS_LOGIN'		=> 'Vous devez être connecté pour réagir aux messages.',
	'BRYXFR_REACTIONS_OFF'			=> 'Les réactions sont désactivées.',
	'BRYXFR_REACTIONS_NOT_ALLOWED'	=> 'Vous ne pouvez pas réagir à ce message.',
	'BRYXFR_REACTIONS_NO_POST'		=> 'Ce message n’existe pas.',
	'BRYXFR_REACTIONS_RATE_LIMIT'	=> 'Trop de réactions en peu de temps. Patientez une minute avant de réagir à nouveau.',

	'ACP_BRYXFR_REACTIONS'					=> 'Réactions',
	'ACP_BRYXFR_REACTIONS_ENABLED'			=> 'Réactions aux messages',
	'ACP_BRYXFR_REACTIONS_ENABLED_EXPLAIN'	=> 'Non masque les réactions et arrête leurs notifications. Celles déjà données sont gardées et réapparaissent en remettant Oui.',
	'ACP_BRYXFR_REACTIONS_TOP_POSTS'		=> 'Messages les plus appréciés à partir de',
	'ACP_BRYXFR_REACTIONS_TOP_POSTS_EXPLAIN'	=> 'Nombre de messages à partir duquel un sujet affiche ses messages les plus appréciés sur sa première page. 0 masque la liste.',
	'ACP_BRYXFR_REACTIONS_TOP_COUNT'		=> 'Nombre de messages les plus appréciés',
	'ACP_BRYXFR_REACTIONS_TOP_COUNT_EXPLAIN'	=> 'Nombre de messages dans la liste.',
	'ACP_BRYXFR_REACTIONS_RATE'				=> 'Réactions par minute',
	'ACP_BRYXFR_REACTIONS_RATE_EXPLAIN'		=> 'Nombre maximal de réactions qu’un membre peut ajouter, changer ou retirer en une minute. 0 supprime la limite.',
));
