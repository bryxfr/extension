<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_MTK_RESIZE_REFUSED'	=> 'Cette image ne peut pas servir d’avatar : elle est endommagée ou contient des informations cachées impossibles à retirer. Enregistrez-la de nouveau avec un logiciel de retouche d’images, puis importez le nouveau fichier.',

	'BRYXFR_MTK_RESIZE_CLI_DESCRIPTION'	=> 'Retire les informations cachées des avatars déjà importés et les allège.',
	'BRYXFR_MTK_RESIZE_CLI_APPLY'		=> 'Enregistre les avatars nettoyés. Sans cette option, la place gagnée est seulement calculée.',
	'BRYXFR_MTK_RESIZE_CLI_NO_FOLDER'	=> 'Le dossier des avatars %s n’existe pas.',
	'BRYXFR_MTK_RESIZE_CLI_NO_GD'		=> 'L’extension PHP GD n’est pas installée sur ce serveur : les avatars ne peuvent pas être traités.',
	'BRYXFR_MTK_RESIZE_CLI_SKIPPED'		=> '%s est resté tel quel : il ne peut pas être traité.',
	'BRYXFR_MTK_RESIZE_CLI_SUMMARY'		=> 'Avatars lus : %1$d ; nettoyés : %2$d ; laissés tels quels : %3$d. Place gagnée : %4$s.',
	'BRYXFR_MTK_RESIZE_CLI_DRY_RUN'		=> 'Rien n’a été modifié : relancez la commande avec --apply.',
));
