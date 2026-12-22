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
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SETTINGS_EXPLAIN'		=> 'Le forum sert son propre fichier robots.txt, construit à partir des réglages ci-dessous, et peut refuser l’accès aux robots indésirables. Les robots eux-mêmes sont listés dans Général › Robots.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SAVED'					=> 'Les réglages ont été enregistrés.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_SUBFOLDER'				=> 'Le forum est dans le dossier <strong>%s</strong> de son domaine. Les robots ne lisent que le fichier robots.txt à la racine du domaine : copiez-y le contenu affiché ci-dessous, ou faites-le servir par le forum depuis le serveur web.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_NO_REWRITE'				=> 'La réécriture des adresses est désactivée : le fichier est aussi servi à la racine du forum quand son fichier .htaccess envoie les adresses inconnues à app.php, comme celui de phpBB. Vérifiez qu’aucun fichier robots.txt ne reste à la racine du forum, sinon il serait servi à la place.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_FILE'					=> 'Fichier robots.txt',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_ENABLED'				=> 'Servir robots.txt',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_ENABLED_EXPLAIN'		=> 'Désactivé, l’adresse du fichier répond « page introuvable ».',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PHPBB_RULES'			=> 'Fermer les pages privées de phpBB',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PHPBB_RULES_EXPLAIN'	=> 'Interdit les dossiers système, les panneaux d’administration, de modération et de l’utilisateur, la rédaction, la recherche, la liste des membres, « Qui est en ligne » et les pièces jointes (les avatars restent autorisés), sous le chemin du forum.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM'					=> 'Règles personnalisées',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_EXPLAIN'			=> 'Ajoutées après les règles pour tous les robots, une par ligne : User-agent, Allow, Disallow, Crawl-delay, Sitemap, Clean-param, Host ou un commentaire commençant par #. Les lignes placées avant toute ligne User-agent s’appliquent à tous les robots.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_INVALID'			=> 'Règles personnalisées invalides : %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_TOO_LONG'		=> 'Les règles personnalisées ne doivent pas dépasser %d caractères.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_CRAWLERS'				=> 'Robots',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_DISALLOW'			=> 'Refuser les robots d’IA',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_DISALLOW_EXPLAIN'	=> 'Interdit tout le forum aux robots du groupe « Robots d’IA » de phpBB (Général › Robots).',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_COUNT'				=> array(
		0	=> 'Aucun robot dans le groupe des robots d’IA.',
		1	=> '%d robot dans le groupe des robots d’IA.',
		2	=> '%d robots dans le groupe des robots d’IA.',
	),
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_NO_GROUP'			=> 'Ce forum n’a pas de groupe des robots d’IA (phpBB 3.3.15 ou supérieur) : le réglage reste sans effet.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED'				=> 'Robots indésirables',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_EXPLAIN'		=> 'Nom d’un robot tel qu’il figure dans sa signature de navigateur, un par ligne (lettres, chiffres, point, tiret et tiret bas, %d lignes au plus). Tout le forum leur est interdit.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_INVALID'		=> 'Noms de robots invalides : %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_TOO_MANY'		=> 'La liste des robots indésirables ne doit pas dépasser %d lignes.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_DENY'					=> 'Refuser l’accès aux robots refusés',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_DENY_EXPLAIN'			=> 'Répond « 403 Interdit » aux invités dont la signature de navigateur contient le nom d’un robot indésirable, et aux robots d’IA quand ils sont refusés, pour les robots qui ignorent robots.txt. Les membres inscrits ne sont jamais refusés et robots.txt reste lisible.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TITLE'			=> 'Plans du site',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS'				=> 'Adresses des plans du site',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_EXPLAIN'		=> 'Adresses complètes commençant par http:// ou https://, une par ligne, %d au plus.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_INVALID'		=> 'Adresses de plans du site invalides : %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TOO_MANY'		=> 'Il ne doit pas y avoir plus de %d adresses de plans du site.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAP_EXT'			=> 'Ajouter le plan du site du forum',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAP_EXT_EXPLAIN'	=> 'Seulement quand le plan du site est servi (Général › Paramètres du forum › Plan du site).',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_PREVIEW'				=> 'Aperçu',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PREVIEW_EXPLAIN'		=> 'Le fichier tel qu’il est enregistré.',
));
