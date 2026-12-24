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
	'BRYXFR_MTK_BADGES'					=> 'Badges',
	'BRYXFR_MTK_BADGES_NONE'			=> 'Aucun badge pour le moment.',
	'BRYXFR_MTK_BADGES_POINTS'			=> array(
		0	=> 'Aucun point',
		1	=> '%d point',
		2	=> '%d points',
	),
	'BRYXFR_MTK_BADGES_NEXT'			=> array(
		1	=> 'encore %d point pour le niveau suivant',
		2	=> 'encore %d points pour le niveau suivant',
	),
	'BRYXFR_MTK_BADGES_PAGE'			=> 'Niveaux et badges',
	'BRYXFR_MTK_BADGES_PAGE_EXPLAIN'	=> 'Les membres gagnent des points en participant au forum. Les points font monter le niveau affiché sous leur nom, et les badges marquent les grandes étapes.',
	'BRYXFR_MTK_BADGES_OFF'				=> 'Les niveaux et les badges sont désactivés.',
	'BRYXFR_MTK_BADGES_STATUS'			=> 'Votre progression',
	'BRYXFR_MTK_BADGES_HOW'				=> 'Comment gagner des points',
	'BRYXFR_MTK_BADGES_RULE_POSTS'		=> '1 point par message, dans les forums qui comptent les messages.',
	'BRYXFR_MTK_BADGES_RULE_TOPICS'		=> array(
		1	=> '%d point par sujet créé, dans les forums qui comptent les messages.',
		2	=> '%d points par sujet créé, dans les forums qui comptent les messages.',
	),
	'BRYXFR_MTK_BADGES_RULE_REACTIONS'	=> array(
		1	=> '%d point par réaction reçue d’un autre membre.',
		2	=> '%d points par réaction reçue d’un autre membre.',
	),
	'BRYXFR_MTK_BADGES_LEVELS'			=> 'Niveaux',
	'BRYXFR_MTK_BADGES_FROM'			=> array(
		0	=> 'Dès l’inscription',
		1	=> 'À partir de %d point',
		2	=> 'À partir de %d points',
	),
	'BRYXFR_MTK_BADGES_CURRENT'			=> 'Votre niveau',
	'BRYXFR_MTK_BADGES_REACHED'			=> 'Atteint',
	'BRYXFR_MTK_BADGES_EARNED'			=> 'Obtenu',
	'BRYXFR_MTK_BADGES_PROGRESS'		=> '%1$d / %2$d',
	'BRYXFR_MTK_BADGES_PROGRESS_DAYS'	=> '%1$d / %2$d jours',

	'BRYXFR_MTK_BADGES_BADGE_POSTS_1'				=> 'Premiers mots',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_1_EXPLAIN'		=> 'A écrit un premier message.',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_100'				=> 'Cent messages',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_100_EXPLAIN'		=> 'A écrit 100 messages.',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_500'				=> 'Bavard',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_500_EXPLAIN'		=> 'A écrit 500 messages.',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_1000'			=> 'Mille messages',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_1000_EXPLAIN'	=> 'A écrit 1 000 messages.',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_5000'			=> 'Pilier du forum',
	'BRYXFR_MTK_BADGES_BADGE_POSTS_5000_EXPLAIN'	=> 'A écrit 5 000 messages.',
	'BRYXFR_MTK_BADGES_BADGE_TOPICS_10'				=> 'Étincelle',
	'BRYXFR_MTK_BADGES_BADGE_TOPICS_10_EXPLAIN'		=> 'A créé 10 sujets.',
	'BRYXFR_MTK_BADGES_BADGE_TOPICS_50'				=> 'Conteur',
	'BRYXFR_MTK_BADGES_BADGE_TOPICS_50_EXPLAIN'		=> 'A créé 50 sujets.',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_10'			=> 'Apprécié',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_10_EXPLAIN'	=> 'A reçu 10 réactions d’autres membres.',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_100'			=> 'Populaire',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_100_EXPLAIN'	=> 'A reçu 100 réactions d’autres membres.',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_500'			=> 'Vedette',
	'BRYXFR_MTK_BADGES_BADGE_REACTIONS_500_EXPLAIN'	=> 'A reçu 500 réactions d’autres membres.',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_365'				=> 'Un an',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_365_EXPLAIN'		=> 'Membre depuis un an.',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_730'				=> 'Fidèle',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_730_EXPLAIN'		=> 'Membre depuis deux ans.',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_1825'				=> 'Vétéran',
	'BRYXFR_MTK_BADGES_BADGE_DAYS_1825_EXPLAIN'		=> 'Membre depuis cinq ans.',
));
