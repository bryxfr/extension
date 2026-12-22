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
	'BRYXFR_POSTTOOLKIT_IMAGES_SEND'			=> 'Envoyer une image',
	'BRYXFR_POSTTOOLKIT_IMAGES_HELP'			=> 'JPEG, PNG, GIF ou WebP, %s au plus par image. Vous pouvez aussi coller ou glisser des images dans le message. Les images sont publiques pour toute personne qui connaît leur adresse.',
	'BRYXFR_POSTTOOLKIT_IMAGES_SENDING'			=> 'Envoi de l’image…',
	'BRYXFR_POSTTOOLKIT_IMAGES_SENT'			=> 'Image envoyée et insérée.',
	'BRYXFR_POSTTOOLKIT_IMAGES_FAILED'			=> 'L’image n’a pas pu être envoyée.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DENIED'			=> 'Vous n’êtes pas autorisé à envoyer des images.',
	'BRYXFR_POSTTOOLKIT_IMAGES_INVALID'			=> 'Ce fichier n’est pas une image JPEG, PNG, GIF ou WebP lisible.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_BIG'			=> 'L’image dépasse %s.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_WIDE'		=> 'L’image est trop grande : %d pixels par côté et 16 mégapixels au plus.',
	'BRYXFR_POSTTOOLKIT_IMAGES_QUOTA'			=> 'Il n’y a plus de place pour cette image, pour vous ou pour le forum.',
	'BRYXFR_POSTTOOLKIT_IMAGES_STORAGE'			=> 'L’image n’a pas pu être enregistrée. Réessayez plus tard.',
	'BRYXFR_POSTTOOLKIT_IMAGES_TOO_FAST'		=> 'Vous avez essayé d’envoyer plus de %1$d images en %2$d minutes. Veuillez patienter un peu.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DAILY'			=> 'Vous avez déjà envoyé %d images ces dernières 24 heures. Veuillez réessayer plus tard.',

	'BRYXFR_POSTTOOLKIT_IMAGES_MINE'			=> 'Mes images',
	'BRYXFR_POSTTOOLKIT_IMAGES_MINE_EXPLAIN'	=> 'Copiez le BBCode d’une image pour l’afficher dans un message. Une image supprimée disparaît de tous les messages qui l’affichent.',
	'BRYXFR_POSTTOOLKIT_IMAGES_USAGE'			=> array(
		1	=> '%1$d image, %2$s utilisés sur %3$s.',
		2	=> '%1$d images, %2$s utilisés sur %3$s.',
	),
	'BRYXFR_POSTTOOLKIT_IMAGES_NONE'			=> 'Vous n’avez encore envoyé aucune image.',
	'BRYXFR_POSTTOOLKIT_IMAGES_IMAGE_OF'		=> 'Image envoyée le %s',
	'BRYXFR_POSTTOOLKIT_IMAGES_BBCODE'			=> 'BBCode de l’image',
	'BRYXFR_POSTTOOLKIT_IMAGES_LOGIN'			=> 'Vous devez être connecté pour voir vos images.',
	'BRYXFR_POSTTOOLKIT_IMAGES_NOT_FOUND'		=> 'Cette image n’existe pas.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETE_CONFIRM'	=> 'Supprimer définitivement cette image ? Elle disparaîtra de tous les messages qui l’affichent.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETED'			=> 'L’image a été supprimée.',
	'BRYXFR_POSTTOOLKIT_IMAGES_BACK'			=> '%sRetour à mes images%s',

	'BRYXFR_POSTTOOLKIT_IMAGES_PANEL_USAGE'		=> '%1$s utilisés sur %2$s, %3$d images sur %4$s ces dernières 24 heures.',
	'BRYXFR_POSTTOOLKIT_IMAGES_INSERT'			=> 'Insérer',
	'BRYXFR_POSTTOOLKIT_IMAGES_INSERTED'		=> 'Image insérée.',
	'BRYXFR_POSTTOOLKIT_IMAGES_DELETE_SURE'		=> 'Cliquez encore pour supprimer',
	'BRYXFR_POSTTOOLKIT_IMAGES_MORE'			=> 'Plus d’images',
	'BRYXFR_POSTTOOLKIT_IMAGES_ALL_MINE'		=> 'Gérer toutes mes images',
));
