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
	'ACP_BRYXFR_BOARDRESET_EXPLAIN'		=> 'Cette page remet le forum dans l’état d’une nouvelle installation de phpBB. Rien n’est effacé tout de suite : une sauvegarde est d’abord créée, puis une confirmation vous est demandée.',
	'ACP_BRYXFR_BOARDRESET_FOUNDERS'	=> 'Seuls les fondateurs peuvent remettre le forum à zéro.',

	'ACP_BRYXFR_BOARDRESET_OBSTACLES'	=> 'La remise à zéro ne peut pas commencer',
	'ACP_BRYXFR_BOARDRESET_NO_VERSION'	=> 'Cette version de l’extension n’est pas compatible avec phpBB %1$s, ou la base de données du forum n’a pas été mise à jour. Versions compatibles : %2$s.',
	'ACP_BRYXFR_BOARDRESET_NO_PREFIX'	=> 'Les tables du forum n’ont pas de préfixe : rien ne permet de les distinguer des autres tables de la base de données.',
	'ACP_BRYXFR_BOARDRESET_NO_VIEW'		=> '%s n’est pas une table ordinaire : phpBB ne peut pas la sauvegarder.',
	'ACP_BRYXFR_BOARDRESET_NO_WRITE'	=> 'Le dossier %s n’est pas accessible en écriture ou renvoie vers un autre emplacement.',
	'ACP_BRYXFR_BOARDRESET_NO_HTACCESS'	=> 'Le fichier store/.htaccess est absent : la sauvegarde ne serait pas protégée. Remettez en place celui qui est fourni avec phpBB.',

	'ACP_BRYXFR_BOARDRESET_ERASED'			=> 'Ce que la remise à zéro retire',
	'ACP_BRYXFR_BOARDRESET_CONTENT'			=> 'Forums, sujets, messages privés, paramètres, permissions et membres : toutes les tables du forum',
	'ACP_BRYXFR_BOARDRESET_CONTENT_SIZE'	=> '%1$d tables, %2$s',
	'ACP_BRYXFR_BOARDRESET_SHOW_TABLES'		=> 'Afficher les tables',
	'ACP_BRYXFR_BOARDRESET_FOLDERS'			=> 'Fichiers ajoutés au forum',
	'ACP_BRYXFR_BOARDRESET_FOLDERS_EXPLAIN'	=> 'Pièces jointes, avatars, émoticônes, rangs… Ils sont déplacés dans la sauvegarde, pas effacés.',
	'ACP_BRYXFR_BOARDRESET_ITEMS'			=> 'Nombre d’éléments : %d',

	'ACP_BRYXFR_BOARDRESET_LEFT'					=> 'Ce qui est conservé',
	'ACP_BRYXFR_BOARDRESET_LEFT_ACCOUNT'			=> 'Votre compte',
	'ACP_BRYXFR_BOARDRESET_LEFT_ACCOUNT_TEXT'		=> 'Son nom, son mot de passe et son adresse e-mail. Il devient le seul administrateur.',
	'ACP_BRYXFR_BOARDRESET_LEFT_MEMBERS_TEXT'		=> 'Conservés ou non, selon votre choix au moment de la confirmation.',
	'ACP_BRYXFR_BOARDRESET_LEFT_SERVER'				=> 'Paramètres du serveur',
	'ACP_BRYXFR_BOARDRESET_LEFT_SERVER_TEXT'		=> 'config.php, adresse du forum, cookies et envoi des e-mails.',
	'ACP_BRYXFR_BOARDRESET_LEFT_EXTENSIONS'			=> 'Extensions, styles et langues',
	'ACP_BRYXFR_BOARDRESET_LEFT_EXTENSIONS_TEXT'	=> 'Leurs fichiers restent en place, mais leurs données et leurs paramètres disparaissent avec les tables. Vous devrez les activer ou les installer de nouveau.',
	'ACP_BRYXFR_BOARDRESET_LEFT_OTHERS'				=> 'Autres forums de la base de données',
	'ACP_BRYXFR_BOARDRESET_LEFT_OTHERS_EXPLAIN'		=> 'Préfixes des tables qui ne sont ni sauvegardées, ni effacées.',
	'ACP_BRYXFR_BOARDRESET_LEFT_UNKNOWN'			=> 'Fichiers et dossiers inconnus',
	'ACP_BRYXFR_BOARDRESET_LEFT_UNKNOWN_EXPLAIN'	=> 'Ils ne font pas partie de phpBB : ils ne sont ni sauvegardés, ni déplacés.',

	'ACP_BRYXFR_BOARDRESET_BACKUP'			=> 'Sauvegarde',
	'ACP_BRYXFR_BOARDRESET_BACKUP_EXPLAIN'	=> 'Le forum est fermé aux membres, puis chaque table est sauvegardée, relue et comparée à l’original.',
	'ACP_BRYXFR_BOARDRESET_START'			=> 'Fermer le forum et créer la sauvegarde',
	'ACP_BRYXFR_BOARDRESET_PROGRESS'		=> 'Sauvegarde en cours : %1$d tables sur %2$d sauvegardées et vérifiées.',
	'ACP_BRYXFR_BOARDRESET_NEXT'			=> 'Continuer la sauvegarde',
	'ACP_BRYXFR_BOARDRESET_SAVED'			=> 'La sauvegarde est complète et vérifiée. Le forum est fermé.',
	'ACP_BRYXFR_BOARDRESET_FILE'			=> 'Sauvegarde des tables',
	'ACP_BRYXFR_BOARDRESET_CHECKED'			=> '%1$d tables et %2$d lignes, identiques aux originaux',
	'ACP_BRYXFR_BOARDRESET_CREATED'			=> 'Créée le',
	'ACP_BRYXFR_BOARDRESET_CANCEL'			=> 'Annuler et rouvrir le forum',
	'ACP_BRYXFR_BOARDRESET_CANCELLED'		=> 'La remise à zéro a été annulée. Le forum est revenu à son état précédent. Si la sauvegarde était terminée, elle reste disponible dans Maintenance › Base de données › Restaurer.',
	'ACP_BRYXFR_BOARDRESET_TOO_LATE'		=> 'Le nouveau forum était déjà en place : la remise à zéro n’a pas pu être annulée et se poursuit dans sa propre page. La sauvegarde de l’ancien forum reste dans store/.',

	'ACP_BRYXFR_BOARDRESET_CONFIRM'				=> 'Remettre le forum à zéro',
	'ACP_BRYXFR_BOARDRESET_CONFIRM_EXPLAIN'		=> 'Le forum repart de zéro, en anglais, sans aucun de ses messages. Le seul moyen de revenir en arrière est de restaurer la sauvegarde.',
	'ACP_BRYXFR_BOARDRESET_MEMBERS'				=> 'Comptes des membres',
	'ACP_BRYXFR_BOARDRESET_MEMBERS_EXPLAIN'		=> 'Sont conservés le nom, le mot de passe, l’adresse e-mail et la date d’inscription de chaque membre, ainsi que la date de création du forum. Tous ces comptes redeviennent de simples membres sans aucun message, y compris les anciens administrateurs. Les comptes inactifs le restent et les bannissements en cours sont maintenus.',
	'ACP_BRYXFR_BOARDRESET_MEMBERS_KEEP'		=> 'Conserver les comptes des membres (%d en plus du vôtre). Si cette case n’est pas cochée, il ne restera que votre compte.',
	'ACP_BRYXFR_BOARDRESET_PHRASE'				=> 'REMETTRE LE FORUM A ZERO',
	'ACP_BRYXFR_BOARDRESET_PHRASE_LABEL'		=> 'Pour confirmer, tapez cette phrase',
	'ACP_BRYXFR_BOARDRESET_PHRASE_WRONG'		=> 'La phrase saisie n’est pas la bonne. Rien n’a changé.',
	'ACP_BRYXFR_BOARDRESET_PASSWORD'			=> 'Votre mot de passe',
	'ACP_BRYXFR_BOARDRESET_PASSWORD_EXPLAIN'	=> 'Mot de passe du compte %s. Il restera le même après la remise à zéro.',
	'ACP_BRYXFR_BOARDRESET_PASSWORD_WRONG'		=> 'Le mot de passe est incorrect. Rien n’a changé.',
	'ACP_BRYXFR_BOARDRESET_SUBMIT'				=> 'Remettre le forum à zéro maintenant',
	'ACP_BRYXFR_BOARDRESET_EXPIRED'				=> 'La sauvegarde a plus d’une heure, ou le forum a été rouvert ou modifié depuis. Annulez, puis créez une nouvelle sauvegarde.',
));
