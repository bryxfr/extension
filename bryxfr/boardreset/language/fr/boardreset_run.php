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

	'BRYXFR_BOARDRESET_STEP_MEMBERS'	=> 'Le nouveau forum est prêt. Les comptes des membres sont copiés : %1$d sur %2$d.',
	'BRYXFR_BOARDRESET_STEP_SWAP'	=> 'Le nouveau forum est prêt. Il remplace maintenant l’ancien.',
	'BRYXFR_BOARDRESET_STEP_FILES'	=> 'Le nouveau forum est en place. Les fichiers ajoutés à l’ancien sont déplacés dans la sauvegarde.',
	'BRYXFR_BOARDRESET_STEP_BUSY'	=> 'Une étape est encore en cours.',
	'BRYXFR_BOARDRESET_WAIT'		=> 'Garder cette page ouverte, l’étape suivante commence toute seule.',
	'BRYXFR_BOARDRESET_CONTINUE'	=> 'Continuer',
	'BRYXFR_BOARDRESET_RETRY'		=> 'Réessayer',
	'BRYXFR_BOARDRESET_INDEX'		=> 'Aller au forum',

	'BRYXFR_BOARDRESET_DONE'		=> 'Le forum est comme neuf. Se connecter avec le nom et le mot de passe habituels.',
	'BRYXFR_BOARDRESET_DONE_BACKUP'	=> 'La sauvegarde des tables, les anciens fichiers et la façon de les restaurer :',
	'BRYXFR_BOARDRESET_DONE_KEPT'	=> 'Ces éléments n’ont pas pu être déplacés et sont toujours en place :',
	'BRYXFR_BOARDRESET_NOTICE'		=> "SAUVEGARDE CRÉÉE AVANT UNE REMISE À ZÉRO DU FORUM\n\nPour retrouver l’ancien forum :\n\n1. Fichiers : remettre tout le contenu de\n   %1\$s\n   à la racine du forum, dossier par dossier, en FTP ou avec le gestionnaire de fichiers de l’hébergeur.\n   Inclure les fichiers cachés, comme .htaccess s’il y en a un.\n2. Tables : dans l’administration, Maintenance » Base de données » Restaurer, choisir la sauvegarde\n   %2\$s\n   d’après sa date et lancer. Chaque table du forum est remplacée par celle qui a été sauvegardée.\n3. Se reconnecter avec les anciens comptes, puis vider le cache de phpBB.\n\nGarder ce dossier et la sauvegarde tant que le nouveau forum n’est pas validé. Ils contiennent des données personnelles : les effacer ensuite en FTP.\n\nTables sauvegardées, avec leur nombre de lignes :\n%3\$s",

	'BRYXFR_BOARDRESET_UNTOUCHED'	=> 'Rien n’a changé : le forum est toujours l’ancien, fermé. Réessayer, ou annuler la remise à zéro dans l’administration.',
	'BRYXFR_BOARDRESET_RESUME'		=> 'Le nouveau forum est déjà en place. Réessayer pour finir le nettoyage.',

	'BRYXFR_BOARDRESET_ERROR_TOKEN'		=> 'Ce lien n’est pas valable, ou ne l’est plus. Lancer la remise à zéro depuis l’administration.',
	'BRYXFR_BOARDRESET_ERROR_LOCKED'	=> 'Une autre étape de la remise à zéro est en cours. Réessayer dans un instant.',
	'BRYXFR_BOARDRESET_ERROR_CONNECT'	=> 'La base de données ne répond pas.',
	'BRYXFR_BOARDRESET_ERROR_SQL'		=> 'La base de données a refusé une requête : %1$s (%2$s)',
	'BRYXFR_BOARDRESET_ERROR_WRITE'		=> 'L’écriture a échoué : %s. Vérifier l’espace libre et les permissions.',
	'BRYXFR_BOARDRESET_ERROR_PART'		=> 'La sauvegarde de %s n’est pas identique à l’original. La remise à zéro s’arrête ici, rien n’a été effacé.',
	'BRYXFR_BOARDRESET_ERROR_BUSY'		=> '%s change sans arrêt pendant sa sauvegarde. Réessayer quand le forum est moins actif.',
	'BRYXFR_BOARDRESET_ERROR_CHANGED'	=> 'La sauvegarde ou les tables du forum ont changé depuis la vérification. Annuler, puis créer une nouvelle sauvegarde.',
	'BRYXFR_BOARDRESET_ERROR_FOUNDER'	=> 'Le compte fondateur à garder est introuvable.',
	'BRYXFR_BOARDRESET_ERROR_BUILD'		=> 'L’installateur de phpBB n’a pas pu construire le nouveau forum : %s',
	'BRYXFR_BOARDRESET_ERROR_PHP'		=> '%1$s (%2$s, ligne %3$d)',
));
