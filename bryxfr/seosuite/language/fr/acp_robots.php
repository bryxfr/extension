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
	'ACP_BRYXFR_SEOSUITE_ROBOTS_EXPLAIN'				=> 'Le forum fournit son propre fichier robots.txt, créé à partir des paramètres ci-dessous, et peut bloquer les robots indésirables. La liste des robots connus du forum se trouve dans Général › Robots.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_SUBFOLDER'				=> 'Le forum est installé dans le dossier <strong>%s</strong> de son domaine, mais les robots ne lisent que le fichier robots.txt placé à la racine du domaine. Copiez-y le contenu affiché ci-dessous, ou configurez le serveur web pour que le forum le fournisse à cette adresse.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_NO_REWRITE'				=> 'La réécriture des liens est désactivée dans phpBB. Le fichier reste disponible à la racine du forum si son fichier .htaccess envoie les adresses inconnues vers app.php, comme celui fourni avec phpBB. Vérifiez qu’il ne reste aucun autre fichier robots.txt à la racine du forum : il serait utilisé à la place de celui-ci.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_FILE'					=> 'Fichier robots.txt',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_ENABLED'				=> 'Activer le fichier robots.txt',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_ENABLED_EXPLAIN'		=> 'Si cette option est désactivée, l’adresse du fichier répond « page introuvable ».',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PHPBB_RULES'			=> 'Interdire les pages privées de phpBB',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PHPBB_RULES_EXPLAIN'	=> 'Interdit aux robots les dossiers système, les panneaux de contrôle (administration, modération et utilisateur), la rédaction des messages, la recherche, la liste des membres, « Qui est en ligne ? » et les pièces jointes. Les avatars restent autorisés. Seules les adresses du forum sont concernées.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM'					=> 'Règles personnalisées',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_EXPLAIN'			=> 'Une règle par ligne, ajoutée après les règles communes à tous les robots : User-agent, Allow, Disallow, Crawl-delay, Sitemap, Clean-param, Host ou un commentaire commençant par #. Les lignes placées avant la première ligne User-agent s’appliquent à tous les robots.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_INVALID'			=> 'Ces règles personnalisées ne sont pas valides : %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_TOO_LONG'		=> 'Les règles personnalisées ne doivent pas dépasser %d caractères.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_CRAWLERS'				=> 'Robots',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_DISALLOW'			=> 'Refuser les robots d’IA',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_DISALLOW_EXPLAIN'	=> 'Demande aux robots du groupe « Robots d’IA » de phpBB (Général › Robots) de ne visiter aucune page du forum.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_COUNT'				=> array(
		0	=> 'Le groupe « Robots d’IA » ne contient aucun robot.',
		1	=> 'Le groupe « Robots d’IA » contient %d robot.',
		2	=> 'Le groupe « Robots d’IA » contient %d robots.',
	),
	'ACP_BRYXFR_SEOSUITE_ROBOTS_AI_NO_GROUP'			=> 'Ce forum n’a pas de groupe « Robots d’IA » (il faut phpBB 3.3.15 ou supérieur) : ce paramètre n’a aucun effet.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED'				=> 'Robots indésirables',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_EXPLAIN'		=> 'Un nom par ligne, tel qu’il figure dans l’agent utilisateur du robot (lettres, chiffres, points, tirets et tirets bas ; %d lignes au maximum). Il est demandé à ces robots de ne visiter aucune page du forum.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_INVALID'		=> 'Ces noms de robots ne sont pas valides : %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_TOO_MANY'		=> 'La liste des robots indésirables ne doit pas dépasser %d lignes.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_DENY'					=> 'Bloquer les robots refusés',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_DENY_EXPLAIN'			=> 'Pour les robots qui ignorent robots.txt : les invités dont l’agent utilisateur contient le nom d’un robot indésirable reçoivent une erreur « 403 Interdit », de même que les robots d’IA s’ils sont refusés. Les membres inscrits ne sont jamais bloqués et robots.txt reste accessible.',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TITLE'			=> 'Plans du site',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS'				=> 'Adresses des plans du site',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_EXPLAIN'		=> 'Une adresse complète par ligne, commençant par http:// ou https://, %d au maximum.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_INVALID'		=> 'Ces adresses de plans du site ne sont pas valides : %s.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TOO_MANY'		=> 'Vous pouvez indiquer %d adresses de plans du site au maximum.',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAP_EXT'			=> 'Ajouter le plan du site du forum',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAP_EXT_EXPLAIN'	=> 'Uniquement si le plan du site est activé dans l’onglet « Plan du site ».',

	'ACP_BRYXFR_SEOSUITE_ROBOTS_PREVIEW'				=> 'Aperçu',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_PREVIEW_EXPLAIN'		=> 'Contenu actuel du fichier, d’après les paramètres enregistrés.',
));
