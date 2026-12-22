<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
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
	'BRYXFR_ADS_LABEL'		=> 'Publicité',
	'BRYXFR_ADS_ADBLOCK'	=> 'La publicité aide à financer ce forum. Pensez à l’autoriser ici.',
	'BRYXFR_ADS_WHY'		=> 'Pourquoi de la publicité ?',
	'BRYXFR_ADS_CLOSE'		=> 'Fermer',
));
