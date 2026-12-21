<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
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
	'BRYXFR_POSTMODELS'				=> 'Modèles de messages',
	'BRYXFR_POSTMODELS_CHOOSE'		=> 'Choisir un modèle',
	'BRYXFR_POSTMODELS_INSERT'		=> 'Insérer',
	'BRYXFR_POSTMODELS_INSERTED'	=> 'Modèle inséré.',
	'BRYXFR_POSTMODELS_FAILED'		=> 'Le modèle n’a pas pu être chargé.',
	'BRYXFR_POSTMODELS_FIELDS'		=> 'Compléter le modèle :',
	'BRYXFR_POSTMODELS_NOT_FOUND'	=> 'Ce modèle n’existe pas ou n’est pas proposé ici.',
	'BRYXFR_POSTMODELS_DATE_FORMAT'	=> 'd/m/Y',
	'BRYXFR_POSTMODELS_SAMPLE_RECIPIENT'	=> 'Alex',

	'BRYXFR_POSTMODELS_LEVEL_MEMBERS'			=> 'Membres',
	'BRYXFR_POSTMODELS_LEVEL_MODERATORS'		=> 'Modérateurs',
	'BRYXFR_POSTMODELS_LEVEL_ADMINISTRATORS'	=> 'Administrateurs',
	'BRYXFR_POSTMODELS_LEVEL_FOUNDERS'			=> 'Fondateurs',
));
