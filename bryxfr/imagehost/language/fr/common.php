<?php
/**
 *
 * Image Hosting. An extension for the phpBB Forum Software package.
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
	'BRYXFR_IMAGEHOST_SEND'			=> 'Envoyer une image',
	'BRYXFR_IMAGEHOST_HELP'			=> 'JPEG, PNG, GIF ou WebP, %s au plus par image. Vous pouvez aussi coller ou glisser des images dans le message. Les images sont publiques pour toute personne qui connaît leur adresse.',
	'BRYXFR_IMAGEHOST_SENDING'		=> 'Envoi de l’image…',
	'BRYXFR_IMAGEHOST_SENT'			=> 'Image envoyée et insérée.',
	'BRYXFR_IMAGEHOST_FAILED'		=> 'L’image n’a pas pu être envoyée.',
	'BRYXFR_IMAGEHOST_DENIED'		=> 'Vous n’êtes pas autorisé à envoyer des images.',
	'BRYXFR_IMAGEHOST_INVALID'		=> 'Ce fichier n’est pas une image JPEG, PNG, GIF ou WebP lisible.',
	'BRYXFR_IMAGEHOST_TOO_BIG'		=> 'L’image dépasse %s.',
	'BRYXFR_IMAGEHOST_TOO_WIDE'		=> 'L’image est trop grande : %d pixels par côté et 16 mégapixels au plus.',
	'BRYXFR_IMAGEHOST_QUOTA'		=> 'Il n’y a plus de place pour cette image, pour vous ou pour le forum.',
	'BRYXFR_IMAGEHOST_STORAGE'		=> 'L’image n’a pas pu être enregistrée. Réessayez plus tard.',
	'BRYXFR_IMAGEHOST_TOO_FAST'		=> 'Vous avez essayé d’envoyer plus de %1$d images en %2$d minutes. Veuillez patienter un peu.',
	'BRYXFR_IMAGEHOST_DAILY'		=> 'Vous avez déjà envoyé %d images ces dernières 24 heures. Veuillez réessayer plus tard.',

	'BRYXFR_IMAGEHOST_MINE'			=> 'Mes images',
	'BRYXFR_IMAGEHOST_MINE_EXPLAIN'	=> 'Copiez le BBCode d’une image pour l’afficher dans un message. Une image supprimée disparaît de tous les messages qui l’affichent.',
	'BRYXFR_IMAGEHOST_USAGE'		=> array(
		1	=> '%1$d image, %2$s utilisés sur %3$s.',
		2	=> '%1$d images, %2$s utilisés sur %3$s.',
	),
	'BRYXFR_IMAGEHOST_NONE'			=> 'Vous n’avez encore envoyé aucune image.',
	'BRYXFR_IMAGEHOST_IMAGE_OF'		=> 'Image envoyée le %s',
	'BRYXFR_IMAGEHOST_BBCODE'		=> 'BBCode de l’image',
	'BRYXFR_IMAGEHOST_LOGIN'		=> 'Vous devez être connecté pour voir vos images.',
	'BRYXFR_IMAGEHOST_NOT_FOUND'	=> 'Cette image n’existe pas.',
	'BRYXFR_IMAGEHOST_DELETE_CONFIRM'	=> 'Supprimer définitivement cette image ? Elle disparaîtra de tous les messages qui l’affichent.',
	'BRYXFR_IMAGEHOST_DELETED'		=> 'L’image a été supprimée.',
	'BRYXFR_IMAGEHOST_BACK'			=> '%sRetour à mes images%s',

	'BRYXFR_IMAGEHOST_PANEL_USAGE'	=> '%1$s utilisés sur %2$s, %3$d images sur %4$s ces dernières 24 heures.',
	'BRYXFR_IMAGEHOST_INSERT'		=> 'Insérer',
	'BRYXFR_IMAGEHOST_INSERTED'		=> 'Image insérée.',
	'BRYXFR_IMAGEHOST_DELETE_SURE'	=> 'Cliquez encore pour supprimer',
	'BRYXFR_IMAGEHOST_MORE'			=> 'Plus d’images',
	'BRYXFR_IMAGEHOST_ALL_MINE'		=> 'Gérer toutes mes images',
));
