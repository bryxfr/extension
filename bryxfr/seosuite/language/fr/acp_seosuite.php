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
	'ACP_BRYXFR_SEOSUITE_TAGS'				=> 'Balises et images',
	'ACP_BRYXFR_SEOSUITE_URLS'				=> 'Adresses lisibles',
	'ACP_BRYXFR_SEOSUITE_SITEMAP'			=> 'Plan du site',
	'ACP_BRYXFR_SEOSUITE_ROBOTS'			=> 'Robots',
	'ACP_BRYXFR_SEOSUITE_SETTINGS'			=> 'Paramètres',
	'ACP_BRYXFR_SEOSUITE_IMAGES'			=> 'Images',

	'ACP_BRYXFR_SEOSUITE_TAGS_EXPLAIN'		=> 'Ce que les moteurs de recherche, les réseaux sociaux et les messageries affichent du forum, et son icône dans le navigateur.',
	'ACP_BRYXFR_SEOSUITE_OPENGRAPH'			=> 'Aperçus de partage',
	'ACP_BRYXFR_SEOSUITE_OPENGRAPH_EXPLAIN'	=> 'Balises Open Graph et Twitter Card, utilisées par les réseaux sociaux et les messageries pour afficher l’aperçu d’un lien partagé.',
	'ACP_BRYXFR_SEOSUITE_JSONLD'			=> 'Données structurées',
	'ACP_BRYXFR_SEOSUITE_JSONLD_EXPLAIN'	=> 'Données schema.org destinées aux moteurs de recherche : le forum sur la page d’accueil, la discussion sur la première page de chaque sujet.',
	'ACP_BRYXFR_SEOSUITE_IMAGE'				=> 'Image de partage',
	'ACP_BRYXFR_SEOSUITE_IMAGE_EXPLAIN'		=> 'Image affichée dans les aperçus de partage, par exemple une bannière de 1200 × 630 pixels. Fichier PNG, JPEG, GIF ou WebP de %1$s au maximum, %2$d pixels de côté au maximum.',
	'ACP_BRYXFR_SEOSUITE_FAVICON'			=> 'Favicon',
	'ACP_BRYXFR_SEOSUITE_FAVICON_EXPLAIN'	=> 'Icône du forum dans les onglets du navigateur, les favoris et les résultats de recherche. Fichier carré ICO, PNG, JPEG, GIF, WebP ou SVG de %1$s au maximum, %2$d pixels de côté au maximum. Le choix le plus sûr est un fichier PNG de 192 × 192 pixels : Google ignore les icônes WebP et SVG, et l’écran d’accueil des appareils Apple n’accepte que le PNG. Si le thème actif de l’éditeur de thèmes du forum a sa propre icône d’onglet, c’est elle qui s’affiche.',

	'ACP_BRYXFR_SEOSUITE_FILE_DELETE'		=> 'Supprimer cette image',
	'ACP_BRYXFR_SEOSUITE_FILE_UNREADABLE'	=> 'Ce fichier n’est pas une image lisible, ou son contenu ne correspond pas à son extension.',
	'ACP_BRYXFR_SEOSUITE_FILE_DRAWING'		=> 'Ce fichier SVG est endommagé, n’indique pas sa taille ou contient autre chose qu’un dessin (script, animation, lien, contenu d’un autre fichier). Exportez-le de nouveau en SVG simple.',
	'ACP_BRYXFR_SEOSUITE_FILE_SQUARE'		=> 'L’image doit être carrée. L’image importée mesure %1$s × %2$s.',
	'ACP_BRYXFR_SEOSUITE_FILE_FOLDER'		=> 'Le dossier %s ne peut pas être créé ou n’est pas accessible en écriture : vérifiez ses droits sur le serveur.',
	'ACP_BRYXFR_SEOSUITE_FILE_POST_SIZE'	=> 'Le formulaire dépasse la taille acceptée par le serveur (post_max_size) : rien n’a été enregistré.',

	'ACP_BRYXFR_SEOSUITE_SITEMAP_EXPLAIN'				=> 'Liste des forums et des sujets visibles par les invités, destinée aux moteurs de recherche.',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED'				=> 'Activer le plan du site',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED_EXPLAIN'		=> 'Si cette option est désactivée, les adresses du plan du site répondent « page introuvable » et robots.txt ne les mentionne plus.',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE'			=> 'Nombre d’adresses par fichier',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE_EXPLAIN'	=> 'Le plan du site est divisé en fichiers de cette taille au maximum (de 100 à 50 000). L’adresse à donner aux moteurs de recherche est <samp>sitemap.xml</samp>, à la racine du forum (<samp>app.php/sitemap.xml</samp> sans la réécriture des liens).',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME'			=> 'Durée de mise en cache',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME_EXPLAIN'	=> 'Délai avant que les nouveaux sujets apparaissent dans le plan du site. Les changements de permissions des invités, de forums et de visibilité des sujets sont pris en compte immédiatement.',
));
