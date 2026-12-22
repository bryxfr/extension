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
	'ACL_U_BRYXFR_POSTTOOLKIT_IMAGES'	=> 'Can upload images from the editor',

	'ACL_U_BRYXFR_POSTTOOLKIT_MENTIONS'	=> 'Can mention members with @name',

	'ACL_F_BRYXFR_POSTTOOLKIT_MODELS'		=> 'Can insert post templates',
	'ACL_U_BRYXFR_POSTTOOLKIT_MODELS_PM'	=> 'Can insert post templates in private messages',
	'ACL_A_BRYXFR_POSTTOOLKIT_MODELS'		=> 'Can manage post templates',
));
