<?php
/**
 *
 * Activity Overview. An extension for the phpBB Forum Software package.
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
	'BRYXFR_ACTIVITY24HOURS_TITLE_HOURS'	=> array(
		1	=> 'Activité de la dernière heure',
		2	=> 'Activité des %d dernières heures',
	),
	'BRYXFR_ACTIVITY24HOURS_TITLE_DAYS'		=> array(
		1	=> 'Activité du dernier jour',
		2	=> 'Activité des %d derniers jours',
	),
	'BRYXFR_ACTIVITY24HOURS_TITLE_WEEKS'	=> array(
		1	=> 'Activité de la dernière semaine',
		2	=> 'Activité des %d dernières semaines',
	),

	'BRYXFR_ACTIVITY24HOURS_TOTAL'			=> 'Au total %1$s%2$s et %3$s',
	'BRYXFR_ACTIVITY24HOURS_MEMBERS'		=> array(
		0	=> 'aucun membre',
		1	=> '%d membre',
		2	=> '%d membres',
	),
	'BRYXFR_ACTIVITY24HOURS_HIDDEN'			=> array(
		0	=> '',
		1	=> ' (%d invisible)',
		2	=> ' (%d invisibles)',
	),
	'BRYXFR_ACTIVITY24HOURS_GUESTS'			=> array(
		0	=> 'aucun invité',
		1	=> '%d invité',
		2	=> '%d invités',
	),
	'BRYXFR_ACTIVITY24HOURS_NOBODY'			=> 'Aucun membre n’a été actif sur cette période.',
	'BRYXFR_ACTIVITY24HOURS_MORE'			=> array(
		1	=> ' et %d autre',
		2	=> ' et %d autres',
	),

	'BRYXFR_ACTIVITY24HOURS_POSTS'			=> array(
		0	=> 'Aucun nouveau message',
		1	=> '%d nouveau message',
		2	=> '%d nouveaux messages',
	),
	'BRYXFR_ACTIVITY24HOURS_TOPICS'			=> array(
		0	=> 'aucun nouveau sujet',
		1	=> '%d nouveau sujet',
		2	=> '%d nouveaux sujets',
	),
	'BRYXFR_ACTIVITY24HOURS_NEW_MEMBERS'	=> array(
		0	=> 'aucun nouveau membre',
		1	=> '%d nouveau membre',
		2	=> '%d nouveaux membres',
	),
	'BRYXFR_ACTIVITY24HOURS_PREVIOUS'		=> '(période précédente : %d)',
	'BRYXFR_ACTIVITY24HOURS_RECORD'			=> 'Record d’utilisateurs actifs sur une telle période : %1$d le %2$s',
));
