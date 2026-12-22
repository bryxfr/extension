<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_BOARDRESET_EXPLAIN'		=> 'Remet le forum dans l’état d’une nouvelle installation de phpBB. Rien n’est effacé sur cette page : une sauvegarde est d’abord créée, puis une confirmation est demandée.',
	'ACP_BRYXFR_BOARDRESET_FOUNDERS'	=> 'Seuls les fondateurs peuvent remettre le forum à zéro.',

	'ACP_BRYXFR_BOARDRESET_OBSTACLES'	=> 'La remise à zéro ne peut pas commencer',
	'ACP_BRYXFR_BOARDRESET_NO_VERSION'	=> 'Cette version de l’extension ne connaît pas phpBB %1$s, ou sa base de données n’a pas été mise à jour. Versions connues : %2$s.',
	'ACP_BRYXFR_BOARDRESET_NO_PREFIX'	=> 'Les tables du forum n’ont pas de préfixe : rien ne les distingue des autres tables de la base de données.',
	'ACP_BRYXFR_BOARDRESET_NO_VIEW'		=> '%s n’est pas une table ordinaire : phpBB ne peut pas la sauvegarder.',
	'ACP_BRYXFR_BOARDRESET_NO_WRITE'	=> 'Le dossier %s n’est pas accessible en écriture, ou renvoie à un autre emplacement.',
	'ACP_BRYXFR_BOARDRESET_NO_HTACCESS'	=> 'Le fichier store/.htaccess est absent : la sauvegarde ne serait pas protégée. Remettre celui qui est livré avec phpBB.',

	'ACP_BRYXFR_BOARDRESET_ERASED'			=> 'Ce que la remise à zéro retire',
	'ACP_BRYXFR_BOARDRESET_CONTENT'			=> 'Forums, sujets, messages privés, réglages, permissions et membres : toutes les tables du forum',
	'ACP_BRYXFR_BOARDRESET_CONTENT_SIZE'	=> '%1$d tables, %2$s',
	'ACP_BRYXFR_BOARDRESET_SHOW_TABLES'		=> 'Voir les tables',
	'ACP_BRYXFR_BOARDRESET_FOLDERS'			=> 'Fichiers ajoutés au forum',
	'ACP_BRYXFR_BOARDRESET_FOLDERS_EXPLAIN'	=> 'Pièces jointes, avatars, émoticônes, rangs… Ils sont déplacés dans la sauvegarde, pas effacés.',
	'ACP_BRYXFR_BOARDRESET_ITEMS'			=> 'Nombre d’éléments : %d',

	'ACP_BRYXFR_BOARDRESET_LEFT'					=> 'Ce qui reste',
	'ACP_BRYXFR_BOARDRESET_LEFT_ACCOUNT'			=> 'Votre compte',
	'ACP_BRYXFR_BOARDRESET_LEFT_ACCOUNT_TEXT'		=> 'Son nom, son mot de passe et son adresse e-mail. Il devient le seul administrateur.',
	'ACP_BRYXFR_BOARDRESET_LEFT_MEMBERS_TEXT'		=> 'Gardés ou non, selon votre choix au moment de la confirmation.',
	'ACP_BRYXFR_BOARDRESET_LEFT_SERVER'				=> 'Réglages du serveur',
	'ACP_BRYXFR_BOARDRESET_LEFT_SERVER_TEXT'		=> 'config.php, adresse du forum, cookies et envoi des e-mails.',
	'ACP_BRYXFR_BOARDRESET_LEFT_EXTENSIONS'			=> 'Extensions, styles et langues',
	'ACP_BRYXFR_BOARDRESET_LEFT_EXTENSIONS_TEXT'	=> 'Leurs fichiers restent en place. Leurs données et leurs réglages partent avec les tables : les activer ou les installer de nouveau sur le nouveau forum.',
	'ACP_BRYXFR_BOARDRESET_LEFT_OTHERS'				=> 'Autres forums de la base de données',
	'ACP_BRYXFR_BOARDRESET_LEFT_OTHERS_EXPLAIN'		=> 'Préfixes des tables qui ne sont ni sauvegardées ni effacées.',
	'ACP_BRYXFR_BOARDRESET_LEFT_UNKNOWN'			=> 'Fichiers et dossiers inconnus',
	'ACP_BRYXFR_BOARDRESET_LEFT_UNKNOWN_EXPLAIN'	=> 'Ils ne font pas partie de phpBB : ni sauvegardés, ni déplacés.',

	'ACP_BRYXFR_BOARDRESET_BACKUP'			=> 'Sauvegarde',
	'ACP_BRYXFR_BOARDRESET_BACKUP_EXPLAIN'	=> 'Le forum est fermé aux membres, puis chaque table est sauvegardée par phpBB, rechargée et comparée à l’original.',
	'ACP_BRYXFR_BOARDRESET_START'			=> 'Fermer le forum et créer la sauvegarde',
	'ACP_BRYXFR_BOARDRESET_PROGRESS'		=> 'Sauvegarde en cours : %1$d tables sur %2$d sauvegardées et vérifiées.',
	'ACP_BRYXFR_BOARDRESET_NEXT'			=> 'Continuer la sauvegarde',
	'ACP_BRYXFR_BOARDRESET_SAVED'			=> 'La sauvegarde est complète et vérifiée. Le forum est fermé.',
	'ACP_BRYXFR_BOARDRESET_FILE'			=> 'Sauvegarde des tables',
	'ACP_BRYXFR_BOARDRESET_CHECKED'			=> '%1$d tables et %2$d lignes, identiques aux originaux',
	'ACP_BRYXFR_BOARDRESET_CREATED'			=> 'Créée le',
	'ACP_BRYXFR_BOARDRESET_CANCEL'			=> 'Annuler et rouvrir le forum',
	'ACP_BRYXFR_BOARDRESET_CANCELLED'		=> 'La remise à zéro est annulée. Le forum est revenu à son état précédent ; une sauvegarde terminée reste dans Maintenance » Restaurer.',

	'ACP_BRYXFR_BOARDRESET_CONFIRM'				=> 'Remettre le forum à zéro',
	'ACP_BRYXFR_BOARDRESET_CONFIRM_EXPLAIN'		=> 'Le forum redevient neuf, en anglais, sans aucun de ses messages. Le seul retour possible est de restaurer la sauvegarde.',
	'ACP_BRYXFR_BOARDRESET_MEMBERS'				=> 'Comptes des membres',
	'ACP_BRYXFR_BOARDRESET_MEMBERS_EXPLAIN'		=> 'Nom, mot de passe, adresse e-mail et date d’inscription, avec la date de création du forum. Tous les autres comptes redeviennent de simples membres, sans aucun message, anciens administrateurs compris. Les comptes inactifs le restent et les bannissements en cours sont maintenus.',
	'ACP_BRYXFR_BOARDRESET_MEMBERS_KEEP'		=> 'Les garder (%d en plus du vôtre). Sans cette case, le forum repart avec votre seul compte.',
	'ACP_BRYXFR_BOARDRESET_PHRASE'				=> 'REMETTRE LE FORUM A ZERO',
	'ACP_BRYXFR_BOARDRESET_PHRASE_LABEL'		=> 'Taper cette phrase',
	'ACP_BRYXFR_BOARDRESET_PHRASE_WRONG'		=> 'La phrase tapée n’est pas celle qui est attendue. Rien n’a changé.',
	'ACP_BRYXFR_BOARDRESET_PASSWORD'			=> 'Votre mot de passe',
	'ACP_BRYXFR_BOARDRESET_PASSWORD_EXPLAIN'	=> 'Mot de passe du compte %s, qui reste le même après la remise à zéro.',
	'ACP_BRYXFR_BOARDRESET_PASSWORD_WRONG'		=> 'Le mot de passe est faux. Rien n’a changé.',
	'ACP_BRYXFR_BOARDRESET_SUBMIT'				=> 'Remettre le forum à zéro maintenant',
	'ACP_BRYXFR_BOARDRESET_EXPIRED'				=> 'La sauvegarde a plus d’une heure, ou le forum a été rouvert ou modifié depuis. Annuler, puis en créer une nouvelle.',
));
