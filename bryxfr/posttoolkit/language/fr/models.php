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
	'BRYXFR_POSTTOOLKIT_MODELS'						=> 'Modèles de messages',
	'BRYXFR_POSTTOOLKIT_MODELS_CHOOSE'				=> 'Choisir un modèle',
	'BRYXFR_POSTTOOLKIT_MODELS_INSERT'				=> 'Insérer',
	'BRYXFR_POSTTOOLKIT_MODELS_INSERTED'			=> 'Modèle inséré.',
	'BRYXFR_POSTTOOLKIT_MODELS_FAILED'				=> 'Le modèle n’a pas pu être chargé.',
	'BRYXFR_POSTTOOLKIT_MODELS_FIELDS'				=> 'Complétez le modèle :',
	'BRYXFR_POSTTOOLKIT_MODELS_NOT_FOUND'			=> 'Ce modèle n’existe pas ou n’est pas disponible ici.',
	'BRYXFR_POSTTOOLKIT_MODELS_DATE_FORMAT'			=> 'd/m/Y',
	'BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_RECIPIENT'	=> 'Alex',

	'BRYXFR_POSTTOOLKIT_MODELS_LEVEL_MEMBERS'			=> 'Membres',
	'BRYXFR_POSTTOOLKIT_MODELS_LEVEL_MODERATORS'		=> 'Modérateurs',
	'BRYXFR_POSTTOOLKIT_MODELS_LEVEL_ADMINISTRATORS'	=> 'Administrateurs',
	'BRYXFR_POSTTOOLKIT_MODELS_LEVEL_FOUNDERS'			=> 'Fondateurs',
));
