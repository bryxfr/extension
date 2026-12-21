<?php
/**
 *
 * SEO Meta. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_SEOMETA'					=> 'Balises de référencement',
	'ACP_BRYXFR_SEOMETA_OPENGRAPH'			=> 'Aperçus de partage',
	'ACP_BRYXFR_SEOMETA_OPENGRAPH_EXPLAIN'	=> 'Balises Open Graph et carte Twitter, utilisées par les réseaux sociaux et les messageries pour afficher l’aperçu d’un lien partagé.',
	'ACP_BRYXFR_SEOMETA_JSONLD'				=> 'Données structurées',
	'ACP_BRYXFR_SEOMETA_JSONLD_EXPLAIN'		=> 'Données schema.org lues par les moteurs de recherche : le forum sur l’index, la discussion sur la première page d’un sujet.',
	'ACP_BRYXFR_SEOMETA_IMAGE'				=> 'Image de partage',
	'ACP_BRYXFR_SEOMETA_IMAGE_EXPLAIN'		=> 'Adresse complète de l’image affichée dans les aperçus de partage, par exemple une bannière de 1200 × 630 pixels. Laisser vide pour aucune.',
));
