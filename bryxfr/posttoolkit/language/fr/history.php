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
	'BRYXFR_POSTTOOLKIT_HISTORY_TITLE'				=> 'Historique des modifications : %s',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK_TO_POST'		=> 'Revenir au message',
	'BRYXFR_POSTTOOLKIT_HISTORY_CURRENT'			=> 'Version actuelle',
	'BRYXFR_POSTTOOLKIT_HISTORY_VERSION'			=> 'Version du %s',
	'BRYXFR_POSTTOOLKIT_HISTORY_WRITTEN'			=> 'Écrite le %1$s par %2$s',
	'BRYXFR_POSTTOOLKIT_HISTORY_REPLACED'			=> 'Remplacée le %1$s par %2$s',
	'BRYXFR_POSTTOOLKIT_HISTORY_CHANGES'			=> 'Changements apportés par la version suivante',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE'			=> 'Restaurer cette version',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE_CONFIRM'	=> 'Voulez-vous vraiment restaurer cette version ? La version actuelle restera dans l’historique.',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORE_REASON'		=> 'Version du %s restaurée',
	'BRYXFR_POSTTOOLKIT_HISTORY_RESTORED'			=> 'La version a été restaurée.',
	'BRYXFR_POSTTOOLKIT_HISTORY_CONFLICT'			=> 'Le message a été modifié pendant que vous lisiez son historique. Relisez l’historique avant de restaurer une version.',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK'				=> '%sRevenir à l’historique%s',
	'BRYXFR_POSTTOOLKIT_HISTORY_BACK_POST'			=> '%sRevenir au message%s',
	'BRYXFR_POSTTOOLKIT_HISTORY_NO_POST'			=> 'Ce message n’existe pas.',
	'BRYXFR_POSTTOOLKIT_HISTORY_NO_VERSION'			=> 'Cette version n’existe plus.',
	'BRYXFR_POSTTOOLKIT_HISTORY_LOGIN'				=> 'Connectez-vous pour consulter l’historique des modifications de ce message.',
));
