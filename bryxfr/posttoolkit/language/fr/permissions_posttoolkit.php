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
	'ACL_U_BRYXFR_POSTTOOLKIT_IMAGES'	=> 'Peut envoyer des images depuis l’éditeur',

	'ACL_U_BRYXFR_POSTTOOLKIT_MENTIONS'	=> 'Peut mentionner des membres avec @pseudo',

	'ACL_F_BRYXFR_POSTTOOLKIT_MODELS'		=> 'Peut insérer des modèles de messages',
	'ACL_U_BRYXFR_POSTTOOLKIT_MODELS_PM'	=> 'Peut insérer des modèles de messages dans les messages privés',
	'ACL_A_BRYXFR_POSTTOOLKIT_MODELS'		=> 'Peut gérer les modèles de messages',
));
