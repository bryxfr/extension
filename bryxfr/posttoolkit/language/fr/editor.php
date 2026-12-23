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
	'BRYXFR_POSTTOOLKIT_ED_BOLD'			=> 'Gras',
	'BRYXFR_POSTTOOLKIT_ED_ITALIC'			=> 'Italique',
	'BRYXFR_POSTTOOLKIT_ED_UNDERLINE'		=> 'Souligné',
	'BRYXFR_POSTTOOLKIT_ED_STRIKE'			=> 'Barré',
	'BRYXFR_POSTTOOLKIT_ED_SUBSCRIPT'		=> 'Indice',
	'BRYXFR_POSTTOOLKIT_ED_SUPERSCRIPT'		=> 'Exposant',
	'BRYXFR_POSTTOOLKIT_ED_LEFT'			=> 'Aligner à gauche',
	'BRYXFR_POSTTOOLKIT_ED_CENTER'			=> 'Centrer',
	'BRYXFR_POSTTOOLKIT_ED_RIGHT'			=> 'Aligner à droite',
	'BRYXFR_POSTTOOLKIT_ED_JUSTIFY'			=> 'Justifier',
	'BRYXFR_POSTTOOLKIT_ED_FONT'			=> 'Police',
	'BRYXFR_POSTTOOLKIT_ED_SIZE'			=> 'Taille de la police',
	'BRYXFR_POSTTOOLKIT_ED_COLOR'			=> 'Couleur de la police',
	'BRYXFR_POSTTOOLKIT_ED_REMOVE_FORMAT'	=> 'Supprimer la mise en forme',
	'BRYXFR_POSTTOOLKIT_ED_BULLET_LIST'		=> 'Liste à puces',
	'BRYXFR_POSTTOOLKIT_ED_NUMBERED_LIST'	=> 'Liste numérotée',
	'BRYXFR_POSTTOOLKIT_ED_TABLE'			=> 'Insérer un tableau',
	'BRYXFR_POSTTOOLKIT_ED_ROWS'			=> 'Lignes :',
	'BRYXFR_POSTTOOLKIT_ED_COLS'			=> 'Colonnes :',
	'BRYXFR_POSTTOOLKIT_ED_HR'				=> 'Insérer une ligne horizontale',
	'BRYXFR_POSTTOOLKIT_ED_CODE'			=> 'Code',
	'BRYXFR_POSTTOOLKIT_ED_QUOTE'			=> 'Insérer une citation',
	'BRYXFR_POSTTOOLKIT_ED_IMAGE'			=> 'Insérer une image',
	'BRYXFR_POSTTOOLKIT_ED_WIDTH'			=> 'Largeur (facultatif) :',
	'BRYXFR_POSTTOOLKIT_ED_HEIGHT'			=> 'Hauteur (facultatif) :',
	'BRYXFR_POSTTOOLKIT_ED_LINK'			=> 'Insérer un lien',
	'BRYXFR_POSTTOOLKIT_ED_UNLINK'			=> 'Supprimer le lien',
	'BRYXFR_POSTTOOLKIT_ED_URL'				=> 'Adresse :',
	'BRYXFR_POSTTOOLKIT_ED_TEXT'			=> 'Texte affiché (facultatif) :',
	'BRYXFR_POSTTOOLKIT_ED_EMAIL'			=> 'Insérer une adresse e-mail',
	'BRYXFR_POSTTOOLKIT_ED_EMAIL_ADDRESS'	=> 'Adresse e-mail :',
	'BRYXFR_POSTTOOLKIT_ED_INSERT'			=> 'Insérer',
	'BRYXFR_POSTTOOLKIT_ED_SOURCE'			=> 'Passer de l’éditeur visuel au BBCode',
	'BRYXFR_POSTTOOLKIT_ED_MAXIMIZE'		=> 'Plein écran',
	'BRYXFR_POSTTOOLKIT_ED_MORE'			=> 'Plus',
	'BRYXFR_POSTTOOLKIT_ED_QUOTE_LABEL'		=> 'Citation',
	'BRYXFR_POSTTOOLKIT_ED_WROTE'			=> '%s a écrit :',
	'BRYXFR_POSTTOOLKIT_ED_MEANING'			=> 'Signification de l’abréviation',
	'BRYXFR_POSTTOOLKIT_ED_FX_GLOW'			=> 'Lueur',
	'BRYXFR_POSTTOOLKIT_ED_FX_SHADOW'		=> 'Ombre',
	'BRYXFR_POSTTOOLKIT_ED_FX_OUTLINE'		=> 'Contour',
	'BRYXFR_POSTTOOLKIT_ED_FX_BLUR'			=> 'Flou (net au survol)',
	'BRYXFR_POSTTOOLKIT_ED_FX_FADE'			=> 'Fondu',
	'BRYXFR_POSTTOOLKIT_ED_FX_FLIPH'		=> 'Miroir',
	'BRYXFR_POSTTOOLKIT_ED_FX_FLIPV'		=> 'À l’envers',
	'BRYXFR_POSTTOOLKIT_ED_SCROLL_LEFT'		=> 'Défilement de droite à gauche',
	'BRYXFR_POSTTOOLKIT_ED_SCROLL_UP'		=> 'Défilement vers le haut',
	'BRYXFR_POSTTOOLKIT_ED_FLOAT_LEFT'		=> 'Flottant à gauche',
	'BRYXFR_POSTTOOLKIT_ED_FLOAT_RIGHT'		=> 'Flottant à droite',
	'BRYXFR_POSTTOOLKIT_ED_DIR_LTR'			=> 'De gauche à droite',
	'BRYXFR_POSTTOOLKIT_ED_DIR_RTL'			=> 'De droite à gauche',
	'BRYXFR_POSTTOOLKIT_ED_BOX_INFO'		=> 'Information',
	'BRYXFR_POSTTOOLKIT_ED_BOX_SUCCESS'		=> 'Succès',
	'BRYXFR_POSTTOOLKIT_ED_BOX_WARNING'		=> 'Attention',
	'BRYXFR_POSTTOOLKIT_ED_BOX_ERROR'		=> 'Erreur',
));
