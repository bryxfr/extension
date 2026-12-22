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
	'BRYXFR_BADGES'					=> 'Badges',
	'BRYXFR_BADGES_NONE'			=> 'Aucun badge pour l’instant.',
	'BRYXFR_BADGES_POINTS'			=> array(
		0	=> 'Aucun point',
		1	=> '%d point',
		2	=> '%d points',
	),
	'BRYXFR_BADGES_NEXT'			=> array(
		1	=> 'encore %d point pour le niveau suivant',
		2	=> 'encore %d points pour le niveau suivant',
	),
	'BRYXFR_BADGES_PAGE'			=> 'Niveaux et badges',
	'BRYXFR_BADGES_PAGE_EXPLAIN'	=> 'Les membres gagnent des points en participant au forum. Les points font monter le niveau affiché sous leur nom ; les badges récompensent des étapes.',
	'BRYXFR_BADGES_OFF'				=> 'Les niveaux et les badges sont désactivés.',
	'BRYXFR_BADGES_STATUS'			=> 'Votre progression',
	'BRYXFR_BADGES_HOW'				=> 'Gagner des points',
	'BRYXFR_BADGES_RULE_POSTS'		=> '1 point par message, dans les forums qui comptent les messages.',
	'BRYXFR_BADGES_RULE_TOPICS'		=> array(
		1	=> '%d point par sujet lancé.',
		2	=> '%d points par sujet lancé.',
	),
	'BRYXFR_BADGES_RULE_REACTIONS'	=> array(
		1	=> '%d point par réaction reçue d’un autre membre.',
		2	=> '%d points par réaction reçue d’un autre membre.',
	),
	'BRYXFR_BADGES_LEVELS'			=> 'Niveaux',
	'BRYXFR_BADGES_FROM'			=> array(
		0	=> 'Dès l’inscription',
		1	=> 'À partir de %d point',
		2	=> 'À partir de %d points',
	),
	'BRYXFR_BADGES_CURRENT'			=> 'votre niveau',
	'BRYXFR_BADGES_REACHED'			=> 'atteint',
	'BRYXFR_BADGES_EARNED'			=> 'Obtenu',
	'BRYXFR_BADGES_PROGRESS'		=> '%1$d / %2$d',
	'BRYXFR_BADGES_PROGRESS_DAYS'	=> '%1$d / %2$d jours',

	'BRYXFR_BADGES_BADGE_POSTS_1'				=> 'Premiers mots',
	'BRYXFR_BADGES_BADGE_POSTS_1_EXPLAIN'		=> 'A écrit un premier message.',
	'BRYXFR_BADGES_BADGE_POSTS_100'				=> 'Cent messages',
	'BRYXFR_BADGES_BADGE_POSTS_100_EXPLAIN'		=> 'A écrit 100 messages.',
	'BRYXFR_BADGES_BADGE_POSTS_500'				=> 'Bavard',
	'BRYXFR_BADGES_BADGE_POSTS_500_EXPLAIN'		=> 'A écrit 500 messages.',
	'BRYXFR_BADGES_BADGE_POSTS_1000'			=> 'Mille messages',
	'BRYXFR_BADGES_BADGE_POSTS_1000_EXPLAIN'	=> 'A écrit 1 000 messages.',
	'BRYXFR_BADGES_BADGE_POSTS_5000'			=> 'Pilier du forum',
	'BRYXFR_BADGES_BADGE_POSTS_5000_EXPLAIN'	=> 'A écrit 5 000 messages.',
	'BRYXFR_BADGES_BADGE_TOPICS_10'				=> 'Étincelle',
	'BRYXFR_BADGES_BADGE_TOPICS_10_EXPLAIN'		=> 'A lancé 10 sujets.',
	'BRYXFR_BADGES_BADGE_TOPICS_50'				=> 'Conteur',
	'BRYXFR_BADGES_BADGE_TOPICS_50_EXPLAIN'		=> 'A lancé 50 sujets.',
	'BRYXFR_BADGES_BADGE_REACTIONS_10'			=> 'Apprécié',
	'BRYXFR_BADGES_BADGE_REACTIONS_10_EXPLAIN'	=> 'A reçu 10 réactions d’autres membres.',
	'BRYXFR_BADGES_BADGE_REACTIONS_100'			=> 'Populaire',
	'BRYXFR_BADGES_BADGE_REACTIONS_100_EXPLAIN'	=> 'A reçu 100 réactions d’autres membres.',
	'BRYXFR_BADGES_BADGE_REACTIONS_500'			=> 'Vedette',
	'BRYXFR_BADGES_BADGE_REACTIONS_500_EXPLAIN'	=> 'A reçu 500 réactions d’autres membres.',
	'BRYXFR_BADGES_BADGE_DAYS_365'				=> 'Un an',
	'BRYXFR_BADGES_BADGE_DAYS_365_EXPLAIN'		=> 'Membre depuis un an.',
	'BRYXFR_BADGES_BADGE_DAYS_730'				=> 'Fidèle',
	'BRYXFR_BADGES_BADGE_DAYS_730_EXPLAIN'		=> 'Membre depuis deux ans.',
	'BRYXFR_BADGES_BADGE_DAYS_1825'				=> 'Vétéran',
	'BRYXFR_BADGES_BADGE_DAYS_1825_EXPLAIN'		=> 'Membre depuis cinq ans.',

	'ACP_BRYXFR_BADGES'							=> 'Badges et niveaux',
	'ACP_BRYXFR_BADGES_ENABLED'					=> 'Niveaux et badges',
	'ACP_BRYXFR_BADGES_ENABLED_EXPLAIN'			=> 'Non masque les niveaux, les badges et leur page, et arrête leurs notifications. Les points restent comptés.',
	'ACP_BRYXFR_BADGES_POST_LEVEL'				=> 'Afficher le niveau sous les messages',
	'ACP_BRYXFR_BADGES_POST_LEVEL_EXPLAIN'		=> 'Le niveau reste toujours affiché dans les profils et sur la page des niveaux.',
	'ACP_BRYXFR_BADGES_TOPIC_POINTS'			=> 'Points par sujet lancé',
	'ACP_BRYXFR_BADGES_TOPIC_POINTS_EXPLAIN'	=> 'S’ajoutent au point gagné par le premier message du sujet.',
	'ACP_BRYXFR_BADGES_REACTION_POINTS'			=> 'Points par réaction reçue',
	'ACP_BRYXFR_BADGES_REACTION_POINTS_EXPLAIN'	=> 'Les réactions déjà reçues comptent toujours quand les réactions sont désactivées.',
));
