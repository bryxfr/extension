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
	'BRYXFR_HOMEPAGE_WELCOME'		=> 'Bienvenue',
	'BRYXFR_HOMEPAGE_LINKS'			=> 'Liens rapides',
	'BRYXFR_HOMEPAGE_NEWS'			=> 'Actualités',
	'BRYXFR_HOMEPAGE_NEWS_EMPTY'	=> 'Aucun élément à afficher pour le moment.',
	'BRYXFR_HOMEPAGE_CONTEXT'		=> 'À propos du forum',
	'BRYXFR_HOMEPAGE_ACTIVITY'		=> 'Aperçu de l’activité',
	'BRYXFR_HOMEPAGE_PREVIEW'		=> 'Aperçu du panneau d’accueil',
	'BRYXFR_HOMEPAGE_EMPTY'			=> 'Le panneau n’a aucun bloc à afficher.',
));
