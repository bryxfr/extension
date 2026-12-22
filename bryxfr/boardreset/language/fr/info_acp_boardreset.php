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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_BOARDRESET'			=> 'Remise à zéro du forum',
	'LOG_BRYXFR_BOARDRESET_START'	=> '<strong>Fermeture du forum et début de la sauvegarde avant sa remise à zéro</strong>',
	'LOG_BRYXFR_BOARDRESET_CANCEL'	=> '<strong>Annulation de la remise à zéro du forum</strong>',
));
