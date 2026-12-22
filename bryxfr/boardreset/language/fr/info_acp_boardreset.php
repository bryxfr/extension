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
	'LOG_BRYXFR_BOARDRESET_START'	=> '<strong>Sauvegarde commencée avant une remise à zéro, forum fermé</strong>',
	'LOG_BRYXFR_BOARDRESET_CANCEL'	=> '<strong>Remise à zéro du forum annulée</strong>',
));
