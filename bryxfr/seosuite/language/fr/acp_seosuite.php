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
	'ACP_BRYXFR_SEOSUITE'					=> 'Balises de référencement',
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
	'ACP_BRYXFR_SEOSUITE_FILE_SCRIPT'		=> 'Le fichier n’a pas été envoyé. Activez JavaScript dans votre navigateur, puis réessayez.',
	'ACP_BRYXFR_SEOSUITE_FILE_POST_SIZE'	=> 'Le formulaire dépasse la taille acceptée par le serveur (post_max_size) : rien n’a été enregistré.',
));
