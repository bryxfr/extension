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
	'BRYXFR_BOARDRESET_LANG'		=> 'fr',
	'BRYXFR_BOARDRESET_DIRECTION'	=> 'ltr',
	'BRYXFR_BOARDRESET_TITLE'		=> 'Remise à zéro du forum',

	'BRYXFR_BOARDRESET_STEP_MEMBERS'	=> 'Le nouveau forum est prêt. Les comptes des membres sont en cours de copie : %1$d sur %2$d.',
	'BRYXFR_BOARDRESET_STEP_SWAP'	=> 'Le nouveau forum est prêt. Il remplace maintenant l’ancien.',
	'BRYXFR_BOARDRESET_STEP_FILES'	=> 'Le nouveau forum est en place. Les fichiers ajoutés à l’ancien sont en cours de déplacement vers la sauvegarde.',
	'BRYXFR_BOARDRESET_STEP_BUSY'	=> 'Une étape est encore en cours.',
	'BRYXFR_BOARDRESET_WAIT'		=> 'Gardez cette page ouverte : l’étape suivante commence automatiquement.',
	'BRYXFR_BOARDRESET_CONTINUE'	=> 'Continuer',
	'BRYXFR_BOARDRESET_RETRY'		=> 'Réessayer',
	'BRYXFR_BOARDRESET_INDEX'		=> 'Aller au forum',

	'BRYXFR_BOARDRESET_DONE'		=> 'Le forum est comme neuf. Connectez-vous avec votre nom d’utilisateur et votre mot de passe habituels.',
	'BRYXFR_BOARDRESET_DONE_BACKUP'	=> 'La sauvegarde des tables, les anciens fichiers et la façon de les restaurer :',
	'BRYXFR_BOARDRESET_DONE_KEPT'	=> 'Ces éléments n’ont pas pu être déplacés et sont toujours en place :',
	'BRYXFR_BOARDRESET_NOTICE'		=> "SAUVEGARDE CRÉÉE AVANT UNE REMISE À ZÉRO DU FORUM\n\nPour retrouver l’ancien forum :\n\n1. Fichiers : remettez tout le contenu de\n   %1\$s\n   à la racine du forum, dossier par dossier, en FTP ou avec le gestionnaire de fichiers de votre hébergeur.\n   N’oubliez pas les fichiers cachés, comme .htaccess s’il y en a un.\n2. Tables : dans le panneau de contrôle d’administration, ouvrez Maintenance › Base de données › Restaurer,\n   sélectionnez la sauvegarde\n   %2\$s\n   d’après sa date et lancez la restauration. Chaque table du forum est remplacée par celle de la sauvegarde.\n3. Reconnectez-vous avec votre ancien compte, puis videz le cache de phpBB.\n\nConservez ce dossier et la sauvegarde tant que le nouveau forum ne vous convient pas. Ils contiennent des données personnelles : supprimez-les ensuite en FTP.\n\nTables sauvegardées, avec leur nombre de lignes :\n%3\$s",

	'BRYXFR_BOARDRESET_UNTOUCHED'	=> 'Rien n’a changé : l’ancien forum est toujours en place, fermé. Réessayez, ou annulez la remise à zéro depuis le panneau de contrôle d’administration.',
	'BRYXFR_BOARDRESET_RESUME'		=> 'Le nouveau forum est déjà en place. Réessayez pour terminer le nettoyage.',

	'BRYXFR_BOARDRESET_ERROR_TOKEN'		=> 'Ce lien n’est pas valide ou a expiré. Lancez la remise à zéro depuis le panneau de contrôle d’administration.',
	'BRYXFR_BOARDRESET_ERROR_LOCKED'	=> 'Une autre étape de la remise à zéro est en cours. Réessayez dans un instant.',
	'BRYXFR_BOARDRESET_ERROR_CONNECT'	=> 'La base de données ne répond pas.',
	'BRYXFR_BOARDRESET_ERROR_SQL'		=> 'La base de données a refusé une requête : %1$s (%2$s)',
	'BRYXFR_BOARDRESET_ERROR_WRITE'		=> 'L’écriture a échoué : %s. Vérifiez l’espace disponible et les droits d’écriture.',
	'BRYXFR_BOARDRESET_ERROR_PART'		=> 'La sauvegarde de %s n’est pas identique à l’original. La remise à zéro s’arrête ici, rien n’a été effacé.',
	'BRYXFR_BOARDRESET_ERROR_BUSY'		=> '%s change sans cesse pendant sa sauvegarde. Réessayez quand le forum sera moins actif.',
	'BRYXFR_BOARDRESET_ERROR_CHANGED'	=> 'La sauvegarde ou les tables du forum ont changé depuis la vérification. Annulez, puis créez une nouvelle sauvegarde.',
	'BRYXFR_BOARDRESET_ERROR_FOUNDER'	=> 'Le compte fondateur à conserver est introuvable.',
	'BRYXFR_BOARDRESET_ERROR_BUILD'		=> 'L’installateur de phpBB n’a pas pu construire le nouveau forum : %s',
	'BRYXFR_BOARDRESET_ERROR_PHP'		=> '%1$s (%2$s, ligne %3$d)',
));
