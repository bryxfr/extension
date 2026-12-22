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
	'ACP_BRYXFR_NIGHTMODE_EXPLAIN'			=> 'L’icône lune ou soleil, en haut des pages, passe du mode jour au mode nuit. Les membres peuvent aussi choisir leur apparence dans le panneau de contrôle utilisateur, onglet Préférences du forum. Le panneau de contrôle d’administration suit le choix fait sur le forum.',
	'ACP_BRYXFR_NIGHTMODE_APPEARANCE'		=> 'Apparence',
	'ACP_BRYXFR_NIGHTMODE_DEFAULT'			=> 'Apparence par défaut',
	'ACP_BRYXFR_NIGHTMODE_DEFAULT_EXPLAIN'	=> 'Pour les invités et les membres qui n’en ont pas choisi. « Suivre l’appareil » utilise le réglage clair ou sombre de leur ordinateur ou de leur téléphone.',
));
