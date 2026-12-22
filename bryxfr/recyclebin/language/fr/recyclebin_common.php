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
	'BRYXFR_RECYCLEBIN_FILES_FAILED'	=> 'Les pièces jointes n’ont pas pu être copiées dans la corbeille : la suppression a été annulée et rien n’a été effacé. Contactez un administrateur.',
));
