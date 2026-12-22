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
	'ACP_BRYXFR_SEOSUITE_SETTINGS'			=> 'Réglages',
	'ACP_BRYXFR_SEOSUITE_IMAGES'			=> 'Images',

	'ACP_BRYXFR_SEOSUITE_TAGS_EXPLAIN'		=> 'Ce que lisent du forum les moteurs de recherche, les réseaux sociaux et les messageries, et son icône dans le navigateur.',
	'ACP_BRYXFR_SEOSUITE_OPENGRAPH'			=> 'Aperçus de partage',
	'ACP_BRYXFR_SEOSUITE_OPENGRAPH_EXPLAIN'	=> 'Balises Open Graph et carte Twitter, utilisées par les réseaux sociaux et les messageries pour afficher l’aperçu d’un lien partagé.',
	'ACP_BRYXFR_SEOSUITE_JSONLD'			=> 'Données structurées',
	'ACP_BRYXFR_SEOSUITE_JSONLD_EXPLAIN'	=> 'Données schema.org lues par les moteurs de recherche : le forum sur l’index, la discussion sur la première page d’un sujet.',
	'ACP_BRYXFR_SEOSUITE_IMAGE'				=> 'Image de partage',
	'ACP_BRYXFR_SEOSUITE_IMAGE_EXPLAIN'		=> 'Image affichée dans les aperçus de partage, par exemple une bannière de 1200 × 630 pixels. Fichier PNG, JPEG, GIF ou WebP de %1$s au plus, %2$d pixels par côté au plus.',
	'ACP_BRYXFR_SEOSUITE_FAVICON'			=> 'Favicon',
	'ACP_BRYXFR_SEOSUITE_FAVICON_EXPLAIN'	=> 'Icône du forum dans les onglets du navigateur, les favoris et les résultats de recherche : fichier carré ICO, PNG, JPEG, GIF, WebP ou SVG de %1$s au plus, %2$d pixels par côté au plus. Un fichier PNG de 192 × 192 pixels convient à tous les usages : Google ignore les icônes WebP et SVG, et seul un fichier PNG est donné à l’écran d’accueil des appareils Apple. Un thème de Theme Editor qui a sa propre icône d’onglet la garde.',

	'ACP_BRYXFR_SEOSUITE_FILE_DELETE'		=> 'Supprimer cette image',
	'ACP_BRYXFR_SEOSUITE_FILE_UNREADABLE'	=> 'Ce fichier n’est pas une image lisible, ou son contenu ne correspond pas à son extension.',
	'ACP_BRYXFR_SEOSUITE_FILE_DRAWING'		=> 'Ce fichier SVG est abîmé, ne donne pas de taille ou contient autre chose qu’un dessin (script, animation, lien, contenu d’un autre fichier). Exportez-le à nouveau en SVG simple.',
	'ACP_BRYXFR_SEOSUITE_FILE_SQUARE'		=> 'L’image doit être carrée. L’image envoyée mesure %1$s × %2$s.',
	'ACP_BRYXFR_SEOSUITE_FILE_FOLDER'		=> 'Le dossier %s ne peut pas être créé ou écrit : vérifiez ses droits sur le serveur.',
	'ACP_BRYXFR_SEOSUITE_FILE_POST_SIZE'	=> 'Le formulaire dépasse la taille acceptée par le serveur (post_max_size) : rien n’a été enregistré.',

	'ACP_BRYXFR_SEOSUITE_SITEMAP_EXPLAIN'				=> 'Liste des forums et des sujets ouverts aux invités, pour les moteurs de recherche.',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED'				=> 'Servir le plan du site',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED_EXPLAIN'		=> 'Désactivé, les adresses du plan du site répondent « page introuvable » et robots.txt ne l’indique plus.',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE'			=> 'Adresses par fichier du plan du site',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE_EXPLAIN'	=> 'L’accueil, les forums et les sujets sont répartis en fichiers de cette taille (100 à 50 000). L’index du plan du site est <samp>sitemap.xml</samp> à la racine du forum (<samp>app.php/sitemap.xml</samp> sans réécriture des adresses).',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME'			=> 'Durée du cache',
	'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME_EXPLAIN'	=> 'Délai avant l’apparition des nouveaux sujets dans le plan du site. Les changements de permissions des invités, de forums et de visibilité des sujets s’appliquent aussitôt.',
));
