<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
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
	'BRYXFR_NIGHTMODE_TO_DARK'				=> 'Passer en mode nuit',
	'BRYXFR_NIGHTMODE_TO_LIGHT'				=> 'Passer en mode jour',

	'BRYXFR_NIGHTMODE_APPEARANCE'			=> 'Apparence',
	'BRYXFR_NIGHTMODE_APPEARANCE_EXPLAIN'	=> 'Appliquée sur tous vos appareils dès la connexion. L’icône lune ou soleil en haut des pages modifie aussi ce choix.',
	'BRYXFR_NIGHTMODE_LIGHT'				=> 'Mode jour',
	'BRYXFR_NIGHTMODE_DARK'					=> 'Mode nuit',
	'BRYXFR_NIGHTMODE_AUTO'					=> 'Suivre l’appareil',
));
