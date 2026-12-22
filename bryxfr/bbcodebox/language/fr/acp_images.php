<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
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
	'BRYXFR_IMAGEHOST_ACP_EXPLAIN'		=> 'Les membres autorisés envoient des images depuis l’éditeur des messages et des messages privés. Chaque image est vérifiée, débarrassée de ses métadonnées (lieu, appareil…) en gardant son profil de couleurs, convertie en WebP quand elle est fixe et conservée dans files/bryxfr_imagehost/. Les GIF et WebP animés gardent leur animation.',
	'BRYXFR_IMAGEHOST_ACP_SETTINGS'		=> 'Réglages',
	'BRYXFR_IMAGEHOST_ACP_ENABLED'		=> 'Autoriser l’envoi d’images',
	'BRYXFR_IMAGEHOST_ACP_ENABLED_EXPLAIN'	=> 'Désactivé, personne ne peut envoyer d’image, mais les images déjà envoyées restent visibles.',
	'BRYXFR_IMAGEHOST_ACP_WEBP'			=> 'Convertir en WebP',
	'BRYXFR_IMAGEHOST_ACP_WEBP_EXPLAIN'	=> 'Les images JPEG et PNG fixes sont enregistrées en WebP, plus léger. Les images animées ne sont jamais converties.',
	'BRYXFR_IMAGEHOST_ACP_GD_MISSING'	=> 'L’extension GD de PHP manque sur ce serveur : personne ne peut envoyer d’images.',
	'BRYXFR_IMAGEHOST_ACP_WEBP_MISSING'	=> 'La bibliothèque GD de PHP ne sait pas écrire le WebP sur ce serveur : les images gardent leur format.',
	'BRYXFR_IMAGEHOST_ACP_FILE_LIMIT'	=> 'Taille maximale d’un fichier envoyé',
	'BRYXFR_IMAGEHOST_ACP_FILE_LIMIT_EXPLAIN'	=> 'En Mio, de 1 à 100, avant que l’image soit redessinée.',
	'BRYXFR_IMAGEHOST_ACP_USER_LIMIT'	=> 'Espace par membre',
	'BRYXFR_IMAGEHOST_ACP_USER_LIMIT_EXPLAIN'	=> 'En Mio. Les membres libèrent de l’espace en supprimant des images dans « Mes images ».',
	'BRYXFR_IMAGEHOST_ACP_BOARD_LIMIT'	=> 'Espace pour le forum',
	'BRYXFR_IMAGEHOST_ACP_BOARD_LIMIT_EXPLAIN'	=> 'En Mio, pour toutes les images ensemble.',
	'BRYXFR_IMAGEHOST_ACP_MAX_SIDE'		=> 'Plus grand côté conservé',
	'BRYXFR_IMAGEHOST_ACP_MAX_SIDE_EXPLAIN'	=> 'En pixels, de 320 à 8000 : les images plus grandes sont réduites. 0 garde leur taille.',
	'BRYXFR_IMAGEHOST_ACP_DAILY_LIMIT'	=> 'Images par membre en 24 heures',
	'BRYXFR_IMAGEHOST_ACP_DAILY_LIMIT_EXPLAIN'	=> 'De 0 à 10000. 0 supprime cette limite. En dehors d’elle, plus de 20 essais en 10 minutes sont toujours refusés.',
	'BRYXFR_IMAGEHOST_ACP_DAILY_LIMIT_INVALID'	=> 'Le nombre d’images par membre en 24 heures doit être compris entre %d et %d.',
	'BRYXFR_IMAGEHOST_ACP_PHP_LIMIT'	=> 'PHP accepte des fichiers de %s au plus (upload_max_filesize et post_max_size) : les images plus lourdes sont refusées avant ce réglage.',
	'BRYXFR_IMAGEHOST_ACP_FILE_LIMIT_INVALID'	=> 'La taille maximale d’un fichier doit être comprise entre %d et %d Mio.',
	'BRYXFR_IMAGEHOST_ACP_USER_LIMIT_INVALID'	=> 'L’espace par membre doit être compris entre %d et %d Mio.',
	'BRYXFR_IMAGEHOST_ACP_BOARD_LIMIT_INVALID'	=> 'L’espace pour le forum doit être compris entre %d et %d Mio.',
	'BRYXFR_IMAGEHOST_ACP_MAX_SIDE_INVALID'	=> 'Le plus grand côté doit valoir 0, ou être compris entre %d et %d pixels.',
	'BRYXFR_IMAGEHOST_ACP_LIMITS_ORDER'	=> 'La taille maximale d’un fichier ne peut pas dépasser l’espace par membre, ni l’espace par membre celui du forum.',

	'BRYXFR_IMAGEHOST_ACP_ADDRESS'		=> 'Supprimer une image à partir de son adresse',
	'BRYXFR_IMAGEHOST_ACP_ADDRESS_LABEL'	=> 'Adresse de l’image',
	'BRYXFR_IMAGEHOST_ACP_ADDRESS_EXPLAIN'	=> 'Collez l’adresse affichée dans un message, qui se termine par exemple par /imagehost/….webp.',
	'BRYXFR_IMAGEHOST_ACP_ADDRESS_UNKNOWN'	=> 'Aucune image du forum n’a cette adresse.',
	'BRYXFR_IMAGEHOST_ACP_MEMBER'		=> 'Images d’un membre',
	'BRYXFR_IMAGEHOST_ACP_MEMBER_EXPLAIN'	=> 'Laissez vide pour lister les images de tous les membres.',
	'BRYXFR_IMAGEHOST_ACP_FILTER'		=> 'Afficher',

	'BRYXFR_IMAGEHOST_ACP_IMAGES'		=> 'Dernières images',
	'BRYXFR_IMAGEHOST_ACP_TOTAL'		=> array(
		1	=> '%1$d image, %2$s utilisés sur %3$s.',
		2	=> '%1$d images, %2$s utilisés sur %3$s.',
	),
	'BRYXFR_IMAGEHOST_ACP_NONE'			=> 'Aucune image n’a encore été envoyée.',
	'BRYXFR_IMAGEHOST_ACP_IMAGE'		=> 'Image',
	'BRYXFR_IMAGEHOST_ACP_DETAILS'		=> 'Taille',
	'BRYXFR_IMAGEHOST_ACP_DELETE'		=> 'Supprimer les images cochées',
	'BRYXFR_IMAGEHOST_ACP_DELETE_CONFIRM'	=> array(
		1	=> 'Supprimer définitivement cette image ? Elle disparaîtra de tous les messages qui l’affichent.',
		2	=> 'Supprimer définitivement ces %d images ? Elles disparaîtront de tous les messages qui les affichent.',
	),
	'BRYXFR_IMAGEHOST_ACP_DELETED'		=> array(
		1	=> 'L’image a été supprimée.',
		2	=> '%d images ont été supprimées.',
	),
));
