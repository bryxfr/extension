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
	'BRYXFR_NIGHTMODE_SWITCH'				=> 'Apparence claire ou sombre',
	'BRYXFR_NIGHTMODE_APPEARANCE'			=> 'Apparence',
	'BRYXFR_NIGHTMODE_APPEARANCE_EXPLAIN'	=> 'Couleurs du forum. « Suivre l’appareil » utilise le réglage clair ou sombre de votre ordinateur ou de votre téléphone.',
	'BRYXFR_NIGHTMODE_LIGHT'				=> 'Claire',
	'BRYXFR_NIGHTMODE_DARK'					=> 'Sombre',
	'BRYXFR_NIGHTMODE_AUTO'					=> 'Suivre l’appareil',

	'ACP_BRYXFR_NIGHTMODE'					=> 'Mode nuit',
	'ACP_BRYXFR_NIGHTMODE_DEFAULT'			=> 'Apparence par défaut',
	'ACP_BRYXFR_NIGHTMODE_DEFAULT_EXPLAIN'	=> 'Apparence du forum pour les invités et pour les membres qui n’en ont pas choisi. Les membres choisissent la leur avec le bouton de l’en-tête ou dans le panneau de l’utilisateur.',
));
