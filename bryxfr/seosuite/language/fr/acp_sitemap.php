<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_SEOSUITE_SITEMAP'						=> 'Plan du site',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED'				=> 'Servir le plan du site',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED_EXPLAIN'		=> 'Désactivé, les adresses du plan du site répondent « page introuvable » et robots.txt ne l’indique plus.',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE'			=> 'Adresses par fichier du plan du site',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE_EXPLAIN'	=> 'L’accueil, les forums et les sujets sont répartis en fichiers de cette taille (100 à 50 000). L’index du plan du site est <samp>sitemap.xml</samp> à la racine du forum (<samp>app.php/sitemap.xml</samp> sans réécriture des adresses).',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME'			=> 'Durée du cache',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME_EXPLAIN'	=> 'Délai avant l’apparition des nouveaux sujets dans le plan du site. Les changements de permissions des invités, de forums et de visibilité des sujets s’appliquent aussitôt.',
));
