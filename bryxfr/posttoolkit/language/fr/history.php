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
	'BRYXFR_POSTTOOLKIT_HISTORY'					=> 'Historique des modifications',
	'BRYXFR_POSTTOOLKIT_HISTORY_BUTTON'				=> array(
		1	=> 'Historique des modifications (%d version précédente)',
		2	=> 'Historique des modifications (%d versions précédentes)',
	),
	'BRYXFR_POSTTOOLKIT_HISTORY_TITLE'				=> 'Historique des modifications : %s',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK_TO_POST'		=> 'Retour au message',
	'BRYXFR_POSTTOOLKIT_HISTORY_CURRENT'			=> 'Version actuelle',
	'BRYXFR_POSTTOOLKIT_HISTORY_VERSION'			=> 'Version du %s',
	'BRYXFR_POSTTOOLKIT_HISTORY_WRITTEN'			=> 'Écrite le %1$s par %2$s',
	'BRYXFR_POSTTOOLKIT_HISTORY_REPLACED'			=> 'Remplacée le %1$s par %2$s',
	'BRYXFR_POSTTOOLKIT_HISTORY_CHANGES'			=> 'Changements apportés par la version suivante',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE'			=> 'Restaurer cette version',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE_CONFIRM'	=> 'Restaurer cette version ? La version actuelle reste dans l’historique.',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE_REASON'		=> 'Version du %s restaurée',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORED'			=> 'La version a été restaurée.',
	'BRYXFR_POSTTOOLKIT_HISTORY_CONFLICT'			=> 'Le message a été modifié pendant que vous lisiez son historique. Relisez l’historique avant de restaurer une version.',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK'				=> '%sRetour à l’historique%s',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK_POST'			=> '%sRetour au message%s',
	'BRYXFR_POSTTOOLKIT_HISTORY_NO_POST'			=> 'Ce message n’existe pas.',
	'BRYXFR_POSTTOOLKIT_HISTORY_NO_VERSION'			=> 'Cette version n’existe plus.',
	'BRYXFR_POSTTOOLKIT_HISTORY_LOGIN'				=> 'Vous devez être connecté pour consulter l’historique des modifications de ce message.',

	'ACP_BRYXFR_POSTTOOLKIT_HISTORY'					=> 'Historique des modifications',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED'			=> 'Garder l’historique des modifications',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED_EXPLAIN'	=> 'Chaque modification d’un message garde la version qu’elle remplace. Les modérateurs qui peuvent modifier les messages d’un forum peuvent lire et restaurer les versions précédentes ; les invités et les robots ne les voient jamais. Désactivé, les modifications ne sont plus gardées et personne ne peut lire l’historique, mais les versions déjà gardées restent dans la base.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR'				=> 'Les auteurs peuvent lire l’historique de leurs messages',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR_EXPLAIN'		=> 'Les auteurs peuvent seulement les lire, sans les restaurer.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX'				=> 'Versions conservées par message',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX_EXPLAIN'		=> 'Les versions les plus anciennes sont supprimées au-delà de ce nombre.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS'				=> 'Conserver les versions',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS_EXPLAIN'		=> 'Les versions remplacées depuis plus longtemps sont supprimées une fois par jour. 0 les conserve sans limite.',
));
