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
	'ACP_BRYXFR_ACTIVITY24HOURS'				=> 'Aperçu de l’activité',
	'ACP_BRYXFR_ACTIVITY24HOURS_PERIOD'			=> 'Période',
	'ACP_BRYXFR_ACTIVITY24HOURS_PERIOD_EXPLAIN'	=> 'Durée de la période affichée dans le bloc d’activité de l’index du forum, dans l’unité ci-dessous. La période est limitée à 31 jours ; le record repart de zéro quand la période change.',
	'ACP_BRYXFR_ACTIVITY24HOURS_UNIT'			=> 'Unité de la période',
	'ACP_BRYXFR_ACTIVITY24HOURS_HOURS'			=> 'Heures',
	'ACP_BRYXFR_ACTIVITY24HOURS_DAYS'			=> 'Jours',
	'ACP_BRYXFR_ACTIVITY24HOURS_WEEKS'			=> 'Semaines',
));
