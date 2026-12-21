<?php
/**
 *
 * Edit History. An extension for the phpBB Forum Software package.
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
	'BRYXFR_EDITHISTORY'					=> 'Historique des modifications',
	'BRYXFR_EDITHISTORY_BUTTON'				=> array(
		1	=> 'Historique des modifications (%d version précédente)',
		2	=> 'Historique des modifications (%d versions précédentes)',
	),
	'BRYXFR_EDITHISTORY_TITLE'				=> 'Historique des modifications : %s',
	'BRYXFR_EDITHISTORY_BACK_TO_POST'		=> 'Retour au message',
	'BRYXFR_EDITHISTORY_CURRENT'			=> 'Version actuelle',
	'BRYXFR_EDITHISTORY_VERSION'			=> 'Version du %s',
	'BRYXFR_EDITHISTORY_WRITTEN'			=> 'Écrite le %1$s par %2$s',
	'BRYXFR_EDITHISTORY_REPLACED'			=> 'Remplacée le %1$s par %2$s',
	'BRYXFR_EDITHISTORY_CHANGES'			=> 'Changements apportés par la version suivante',
	'BRYXFR_EDITHISTORY_RESTORE'			=> 'Restaurer cette version',
	'BRYXFR_EDITHISTORY_RESTORE_CONFIRM'	=> 'Restaurer cette version ? La version actuelle reste dans l’historique.',
	'BRYXFR_EDITHISTORY_RESTORE_REASON'		=> 'Version du %s restaurée',
	'BRYXFR_EDITHISTORY_RESTORED'			=> 'La version a été restaurée.',
	'BRYXFR_EDITHISTORY_CONFLICT'			=> 'Le message a été modifié pendant que vous lisiez son historique. Relisez l’historique avant de restaurer une version.',
	'BRYXFR_EDITHISTORY_BACK'				=> '%sRetour à l’historique%s',
	'BRYXFR_EDITHISTORY_BACK_POST'			=> '%sRetour au message%s',
	'BRYXFR_EDITHISTORY_NO_POST'			=> 'Ce message n’existe pas.',
	'BRYXFR_EDITHISTORY_NO_VERSION'			=> 'Cette version n’existe plus.',
	'BRYXFR_EDITHISTORY_LOGIN'				=> 'Vous devez être connecté pour consulter l’historique des modifications de ce message.',

	'ACP_BRYXFR_EDITHISTORY'				=> 'Historique des modifications',
	'ACP_BRYXFR_EDITHISTORY_AUTHOR'			=> 'Les auteurs peuvent lire l’historique de leurs messages',
	'ACP_BRYXFR_EDITHISTORY_AUTHOR_EXPLAIN'	=> 'Les modérateurs qui peuvent modifier les messages d’un forum peuvent toujours lire et restaurer les versions précédentes.',
	'ACP_BRYXFR_EDITHISTORY_MAX'			=> 'Versions conservées par message',
	'ACP_BRYXFR_EDITHISTORY_MAX_EXPLAIN'	=> 'Les versions les plus anciennes sont supprimées au-delà de ce nombre.',
	'ACP_BRYXFR_EDITHISTORY_DAYS'			=> 'Conserver les versions',
	'ACP_BRYXFR_EDITHISTORY_DAYS_EXPLAIN'	=> 'Les versions remplacées depuis plus longtemps sont supprimées une fois par jour. 0 les conserve sans limite.',
));
