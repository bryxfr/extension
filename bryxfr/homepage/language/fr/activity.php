<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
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
	'BRYXFR_HOMEPAGE_ACTIVITY_DURING_HOURS'	=> array(
		1	=> 'au cours de la dernière heure',
		2	=> 'au cours des %d dernières heures',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_DURING_DAYS'	=> array(
		1	=> 'au cours du dernier jour',
		2	=> 'au cours des %d derniers jours',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_DURING_WEEKS'	=> array(
		1	=> 'au cours de la dernière semaine',
		2	=> 'au cours des %d dernières semaines',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_TITLE'		=> 'Activité %s',

	'BRYXFR_HOMEPAGE_ACTIVITY_TOTAL'		=> array(
		1	=> 'Au total, il y a eu <strong>%1$d</strong> utilisateur en ligne, dont %2$s, %3$s, %4$s et %5$s.',
		2	=> 'Au total, il y a eu <strong>%1$d</strong> utilisateurs en ligne, dont %2$s, %3$s, %4$s et %5$s.',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_REGISTERED'	=> array(
		1	=> '%d membre enregistré',
		2	=> '%d membres enregistrés',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_HIDDEN'		=> array(
		1	=> '%d membre invisible',
		2	=> '%d membres invisibles',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_BOTS'			=> array(
		1	=> '%d robot',
		2	=> '%d robots',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_GUESTS'		=> array(
		1	=> '%d invité',
		2	=> '%d invités',
	),

	'BRYXFR_HOMEPAGE_ACTIVITY_NEW'			=> 'Au cours de cette période, le forum a accueilli %1$s, et %2$s et %3$s ont été publiés.',
	'BRYXFR_HOMEPAGE_ACTIVITY_NEW_MEMBERS'	=> array(
		1	=> '<strong>%d nouveau membre</strong>',
		2	=> '<strong>%d nouveaux membres</strong>',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_POSTS'		=> array(
		1	=> '<strong>%d nouveau message</strong>',
		2	=> '<strong>%d nouveaux messages</strong>',
	),
	'BRYXFR_HOMEPAGE_ACTIVITY_TOPICS'		=> array(
		1	=> '<strong>%d nouveau sujet</strong>',
		2	=> '<strong>%d nouveaux sujets</strong>',
	),

	'BRYXFR_HOMEPAGE_ACTIVITY_RECORD'		=> array(
		1	=> 'Record : <strong>%1$d</strong> utilisateur en ligne %2$s, atteint le %3$s.',
		2	=> 'Record : <strong>%1$d</strong> utilisateurs en ligne %2$s, atteint le %3$s.',
	),

	'BRYXFR_HOMEPAGE_ACTIVITY_CONNECTED'	=> 'Utilisateurs connectés %s :',
	'BRYXFR_HOMEPAGE_ACTIVITY_NOBODY'		=> 'aucun.',
	'BRYXFR_HOMEPAGE_ACTIVITY_MORE'			=> array(
		1	=> ' et %d autre',
		2	=> ' et %d autres',
	),
));
