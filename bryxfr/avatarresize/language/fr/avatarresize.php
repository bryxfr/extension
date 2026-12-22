<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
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
	'BRYXFR_AVATARRESIZE_REFUSED'			=> 'Cette image ne peut pas servir d’avatar : sa structure est endommagée ou elle cache des informations impossibles à retirer. Enregistrez-la de nouveau avec un logiciel d’images et envoyez le nouveau fichier.',

	'BRYXFR_AVATARRESIZE_CLI_DESCRIPTION'	=> 'Retire les métadonnées des avatars déjà envoyés et les allège.',
	'BRYXFR_AVATARRESIZE_CLI_APPLY'			=> 'Écrire les avatars nettoyés. Sans cette option, le gain est seulement calculé.',
	'BRYXFR_AVATARRESIZE_CLI_NO_FOLDER'		=> 'Le dossier des avatars %s n’existe pas.',
	'BRYXFR_AVATARRESIZE_CLI_NO_GD'			=> 'L’extension GD de PHP manque sur ce serveur : les avatars ne peuvent pas être traités.',
	'BRYXFR_AVATARRESIZE_CLI_SKIPPED'		=> '%s laissé tel quel : il ne peut pas être traité.',
	'BRYXFR_AVATARRESIZE_CLI_SUMMARY'		=> '%1$d avatar(s) lu(s), %2$d nettoyé(s), %3$d laissé(s) tel(s) quel(s). Place gagnée : %4$s.',
	'BRYXFR_AVATARRESIZE_CLI_DRY_RUN'		=> 'Rien n’a été écrit : relancez la commande avec --apply.',
));
