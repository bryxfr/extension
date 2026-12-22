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
	'ACP_BRYXFR_SEOSUITE_IMAGE_DELETE'		=> 'Supprimer cette image',
	'ACP_BRYXFR_SEOSUITE_IMAGE_UNREADABLE'	=> 'Image de partage : ce fichier n’est pas une image lisible.',
	'ACP_BRYXFR_SEOSUITE_IMAGE_FOLDER'		=> 'Le dossier %s ne peut pas être créé ou écrit : vérifiez ses droits sur le serveur.',
	'ACP_BRYXFR_SEOSUITE_IMAGE_SCRIPT'		=> 'Image de partage : le fichier n’a pas été envoyé. Activez JavaScript dans votre navigateur, puis réessayez.',
	'ACP_BRYXFR_SEOSUITE_IMAGE_POST_SIZE'	=> 'Le formulaire dépasse la taille acceptée par le serveur (post_max_size) : rien n’a été enregistré.',
));
