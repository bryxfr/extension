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
	'BRYXFR_POSTTOOLKIT_IMAGES_SEND'			=> 'Importer une image',
	'BRYXFR_POSTTOOLKIT_IMAGES_HELP'			=> 'JPEG, PNG, GIF ou WebP, %s au maximum par image. Vous pouvez aussi coller ou glisser des images dans le message. Toute personne qui connaît l’adresse d’une image peut la voir.',
	'BRYXFR_POSTTOOLKIT_IMAGES_SENDING'			=> 'Import de l’image…',
	'BRYXFR_POSTTOOLKIT_IMAGES_SENT'			=> 'Image importée et insérée.',
	'BRYXFR_POSTTOOLKIT_IMAGES_FAILED'			=> 'L’image n’a pas pu être importée.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DENIED'			=> 'Vous n’avez pas l’autorisation d’importer des images.',
	'BRYXFR_POSTTOOLKIT_IMAGES_INVALID'			=> 'Ce fichier n’est pas une image JPEG, PNG, GIF ou WebP lisible.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_BIG'			=> 'L’image est trop lourde : %s au maximum.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_WIDE'		=> 'L’image est trop grande : %d pixels de côté et 16 mégapixels au maximum.',
	'BRYXFR_POSTTOOLKIT_IMAGES_ANIMATION_WIDE'	=> 'Une image animée ne peut pas être réduite : %d pixels de côté au maximum.',
	'BRYXFR_POSTTOOLKIT_IMAGES_QUOTA'			=> 'Il n’y a plus assez d’espace pour cette image. Supprimez-en d’autres dans « Mes images » ; si cela ne suffit pas, contactez un administrateur.',
	'BRYXFR_POSTTOOLKIT_IMAGES_STORAGE'			=> 'L’image n’a pas pu être enregistrée. Réessayez plus tard.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_FAST'		=> 'Vous avez essayé d’importer plus de %1$d images en %2$d minutes. Patientez un peu.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DAILY'			=> 'Vous avez déjà importé %d images au cours des dernières 24 heures. Réessayez plus tard.',

	'BRYXFR_POSTTOOLKIT_IMAGES_MINE'			=> 'Mes images',
	'BRYXFR_POSTTOOLKIT_IMAGES_MINE_EXPLAIN'	=> 'Copiez le BBCode d’une image pour l’afficher dans un message. Une image supprimée disparaît de tous les messages qui l’affichent.',
	'BRYXFR_POSTTOOLKIT_IMAGES_USAGE'			=> array(
		1	=> '%1$d image, %2$s utilisés sur %3$s.',
		2	=> '%1$d images, %2$s utilisés sur %3$s.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_NONE'			=> 'Vous n’avez encore importé aucune image.',
	'BRYXFR_POSTTOOLKIT_IMAGES_IMAGE_OF'		=> 'Image importée le %s',
	'BRYXFR_POSTTOOLKIT_IMAGES_BBCODE'			=> 'BBCode de l’image',
	'BRYXFR_POSTTOOLKIT_IMAGES_LOGIN'			=> 'Connectez-vous pour voir vos images.',
	'BRYXFR_POSTTOOLKIT_IMAGES_NOT_FOUND'		=> 'Cette image n’existe pas.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETE_CONFIRM'	=> 'Voulez-vous vraiment supprimer cette image ? Elle disparaîtra définitivement de tous les messages qui l’affichent.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETED'			=> 'L’image a été supprimée.',
	'BRYXFR_POSTTOOLKIT_IMAGES_BACK'			=> '%sRevenir à mes images%s',

	'BRYXFR_POSTTOOLKIT_IMAGES_PANEL_USAGE'		=> '%1$s utilisés sur %2$s, %3$d images sur %4$s au cours des dernières 24 heures.',
	'BRYXFR_POSTTOOLKIT_IMAGES_INSERT'			=> 'Insérer',
	'BRYXFR_POSTTOOLKIT_IMAGES_INSERTED'		=> 'Image insérée.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETE_SURE'		=> 'Cliquez de nouveau pour supprimer',
	'BRYXFR_POSTTOOLKIT_IMAGES_MORE'			=> 'Plus d’images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ALL_MINE'		=> 'Gérer toutes mes images',
));
