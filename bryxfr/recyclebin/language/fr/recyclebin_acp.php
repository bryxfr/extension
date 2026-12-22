<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_RECYCLEBIN_EXPLAIN'		=> 'Ce qui est supprimé définitivement (sujets, messages, pièces jointes, messages privés, forums et catégories) est gardé ici %d jours, puis effacé. Les membres supprimés n’y passent jamais.',
	'ACP_BRYXFR_RECYCLEBIN_CONTENT'		=> 'Éléments supprimés',
	'ACP_BRYXFR_RECYCLEBIN_ITEM'			=> 'Élément',
	'ACP_BRYXFR_RECYCLEBIN_DELETED_BY'		=> 'Supprimé par',
	'ACP_BRYXFR_RECYCLEBIN_EXPIRES'		=> 'Effacé le',
	'ACP_BRYXFR_RECYCLEBIN_COUNT'			=> array(1 => '%d élément', 2 => '%d éléments'),
	'ACP_BRYXFR_RECYCLEBIN_RESTORE'		=> 'Restaurer',
	'ACP_BRYXFR_RECYCLEBIN_DELETE'			=> 'Effacer',
	'ACP_BRYXFR_RECYCLEBIN_EMPTY'			=> 'La corbeille est vide.',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_TOPIC'		=> 'Sujet',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_POST'		=> 'Message',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_ATTACHMENT'	=> 'Pièce jointe',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_PM'		=> 'Messages privés',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_FORUM'		=> 'Forum',
	'ACP_BRYXFR_RECYCLEBIN_PM_LABEL'		=> 'Messages privés de %s',
	'ACP_BRYXFR_RECYCLEBIN_ITEM_LABEL'		=> '%1$s « %2$s »',
	'ACP_BRYXFR_RECYCLEBIN_RESTORE_CONFIRM'	=> 'Restaurer %s ?',
	'ACP_BRYXFR_RECYCLEBIN_DELETE_CONFIRM'	=> 'Effacer définitivement %s ? Cette action est irréversible.',
	'ACP_BRYXFR_RECYCLEBIN_RESTORED'		=> 'L’élément a été restauré.',
	'ACP_BRYXFR_RECYCLEBIN_RESTORE_FAILED'	=> 'La restauration a échoué : rien n’a été remis, l’élément reste dans la corbeille.',
	'ACP_BRYXFR_RECYCLEBIN_DELETED'		=> 'L’élément a été effacé définitivement.',
	'ACP_BRYXFR_RECYCLEBIN_NOT_FOUND'		=> 'Cet élément n’est plus dans la corbeille.',
	'ACP_BRYXFR_RECYCLEBIN_SETTINGS'		=> 'Conservation',
	'ACP_BRYXFR_RECYCLEBIN_DAYS'			=> 'Durée de conservation',
	'ACP_BRYXFR_RECYCLEBIN_DAYS_EXPLAIN'	=> 'De 1 à %d jours. Passé ce délai, l’élément est effacé définitivement.',
	'BRYXFR_RECYCLEBIN_ERROR_PRESENT'		=> 'Cet élément est déjà présent sur le forum.',
	'BRYXFR_RECYCLEBIN_ERROR_TOPIC'		=> 'Le sujet de ce message n’existe plus : restaurez d’abord le sujet.',
	'BRYXFR_RECYCLEBIN_ERROR_FORUM'		=> 'Le forum de cet élément n’existe plus : restaurez d’abord le forum.',
	'BRYXFR_RECYCLEBIN_ERROR_PARENT'		=> 'Le message de cette pièce jointe n’existe plus : restaurez d’abord le message.',
	'BRYXFR_RECYCLEBIN_ERROR_RECIPIENT'	=> 'Le membre de ces messages privés n’existe plus.',
	'ACP_BRYXFR_RECYCLEBIN_BUSY'			=> 'Cet élément est déjà en cours de traitement (restauration, effacement ou purge).',
	'ACP_BRYXFR_RECYCLEBIN_DATA_INVALID'	=> 'Les données gardées de cet élément sont illisibles : restauration impossible.',
	'ACP_BRYXFR_RECYCLEBIN_RESTORE_FILES_FAILED'	=> 'Les fichiers joints n’ont pas pu être remis en place : rien n’a été restauré, l’élément reste dans la corbeille.',
	'ACP_BRYXFR_RECYCLEBIN_RESYNC_FAILED'	=> 'Le recalcul des compteurs a échoué : lancez la resynchronisation des statistiques dans l’ACP.',
	'ACP_BRYXFR_RECYCLEBIN_EXTENSION_ROWS_SKIPPED'	=> array(1 => '%d ligne de table d’extension n’a pas été remise.', 2 => '%d lignes de tables d’extensions n’ont pas été remises.'),
	'ACP_BRYXFR_RECYCLEBIN_DELETED_FILES_LEFT'	=> 'L’élément a été effacé, mais des fichiers gardés n’ont pas pu être supprimés du dossier de la corbeille.',
));
