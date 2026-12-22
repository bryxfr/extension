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

	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS'						=> 'Mentions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED'				=> 'Activer les mentions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED_EXPLAIN'		=> 'Les membres autorisés à mentionner peuvent écrire @pseudo, ou @"pseudo avec espaces", pour faire un lien vers un membre et l’avertir. Désactivées, les mentions existantes restent des liens vers les profils, mais personne n’est averti.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS'				=> 'Caractères avant les suggestions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS_EXPLAIN'		=> 'Nombre de caractères à taper après @ avant de proposer des membres. À augmenter sur les grands forums.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS'			=> 'Suggestions affichées',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS_EXPLAIN'	=> 'Nombre maximal de membres proposés à la fois.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST'				=> 'Membres mentionnés par message',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST_EXPLAIN'		=> 'Au-delà, les @pseudo suivants restent du simple texte et n’avertissent personne.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR'				=> 'Membres avertis par heure',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR_EXPLAIN'		=> 'Nombre maximal de membres qu’un même auteur peut avertir en une heure. Au-delà, les mentions restent des liens mais n’avertissent personne jusqu’à la fin de l’heure.',
));
