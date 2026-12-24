<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_EXPLAIN'				=> 'Les membres autorisés importent des images depuis l’éditeur des messages et des messages privés. Chaque image est vérifiée, débarrassée de ses informations cachées (lieu, appareil…) sans changer ses couleurs, convertie en WebP si elle n’est pas animée, puis enregistrée dans files/bryxfr_posttoolkit/. Les images GIF et WebP animées gardent leur animation.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ENABLED'				=> 'Autoriser l’import d’images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ENABLED_EXPLAIN'		=> 'Si cette option est désactivée, plus personne ne peut importer d’image, mais celles déjà importées restent visibles.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP'				=> 'Convertir en WebP',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP_EXPLAIN'		=> 'Les images fixes JPEG, PNG et GIF sont enregistrées en WebP, un format plus léger. Les images animées ne sont jamais converties.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_GD_MISSING'			=> 'L’extension PHP GD n’est pas installée sur ce serveur : personne ne peut importer d’image.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_WEBP_MISSING'		=> 'L’extension PHP GD ne peut pas créer d’images WebP sur ce serveur : les images gardent leur format.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT'			=> 'Taille maximale d’un fichier importé',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT_EXPLAIN'	=> 'En Mio, de 1 à 100, avant la conversion de l’image.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT'			=> 'Espace par membre',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT_EXPLAIN'	=> 'En Mio. Les membres libèrent de l’espace en supprimant des images dans « Mes images ».',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT'			=> 'Espace total du forum',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT_EXPLAIN'	=> 'En Mio, pour les images de tous les membres.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE'			=> 'Largeur ou hauteur maximale',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE_EXPLAIN'	=> 'En pixels, de 320 à 8 000. Les images plus grandes sont réduites, sauf les images animées, qui sont refusées. Indiquez 0 pour garder la taille d’origine.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT'			=> 'Images par membre en 24 heures',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT_EXPLAIN'	=> 'De 0 à 10 000. Indiquez 0 pour ne pas fixer de limite. Dans tous les cas, plus de 20 essais en 10 minutes sont refusés.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DAILY_LIMIT_INVALID'	=> 'Le nombre d’images par membre en 24 heures doit être compris entre %d et %d.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_PHP_LIMIT'			=> 'Sur ce serveur, PHP accepte des fichiers de %s au maximum (upload_max_filesize et post_max_size) : les images plus lourdes sont refusées avant d’arriver au forum.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILE_LIMIT_INVALID'	=> 'La taille maximale d’un fichier doit être comprise entre %d et %d Mio.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_USER_LIMIT_INVALID'	=> 'L’espace par membre doit être compris entre %d et %d Mio.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_BOARD_LIMIT_INVALID'	=> 'L’espace total du forum doit être compris entre %d et %d Mio.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE_INVALID'	=> 'La largeur ou hauteur maximale doit valoir 0, ou être comprise entre %d et %d pixels.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_LIMITS_ORDER'		=> 'La taille maximale d’un fichier ne peut pas dépasser l’espace par membre, qui ne peut pas dépasser l’espace total du forum.',

	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS'				=> 'Supprimer une image à partir de son adresse',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_LABEL'		=> 'Adresse de l’image',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_EXPLAIN'		=> 'Collez l’adresse de l’image, telle qu’elle figure dans un message. Elle se termine par exemple par /imagehost/….webp.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_UNKNOWN'		=> 'Aucune image du forum ne correspond à cette adresse.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MEMBER'				=> 'Images d’un membre',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_MEMBER_EXPLAIN'		=> 'Laissez ce champ vide pour afficher les images de tous les membres.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_FILTER'				=> 'Afficher',

	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_IMAGES'				=> 'Dernières images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_TOTAL'				=> array(
		1	=> '%1$d image, %2$s utilisés sur %3$s.',
		2	=> '%1$d images, %2$s utilisés sur %3$s.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_NONE'			=> 'Aucune image à afficher.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_IMAGE'			=> 'Image',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DETAILS'			=> 'Taille',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETE'			=> 'Supprimer les images sélectionnées',
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETE_CONFIRM'	=> array(
		1	=> 'Voulez-vous vraiment supprimer cette image ? Elle disparaîtra définitivement de tous les messages qui l’affichent.',
		2	=> 'Voulez-vous vraiment supprimer ces %d images ? Elles disparaîtront définitivement de tous les messages qui les affichent.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETED'	=> array(
		1	=> 'L’image a été supprimée.',
		2	=> '%d images ont été supprimées.',
	),
));
