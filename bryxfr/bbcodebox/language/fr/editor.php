<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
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
	'BRYXFR_BBCB_ED_BOLD'			=> 'Gras',
	'BRYXFR_BBCB_ED_ITALIC'			=> 'Italique',
	'BRYXFR_BBCB_ED_UNDERLINE'		=> 'Souligné',
	'BRYXFR_BBCB_ED_STRIKE'			=> 'Barré',
	'BRYXFR_BBCB_ED_SUBSCRIPT'		=> 'Indice',
	'BRYXFR_BBCB_ED_SUPERSCRIPT'	=> 'Exposant',
	'BRYXFR_BBCB_ED_LEFT'			=> 'Aligner à gauche',
	'BRYXFR_BBCB_ED_CENTER'			=> 'Centrer',
	'BRYXFR_BBCB_ED_RIGHT'			=> 'Aligner à droite',
	'BRYXFR_BBCB_ED_JUSTIFY'		=> 'Justifier',
	'BRYXFR_BBCB_ED_FONT'			=> 'Police',
	'BRYXFR_BBCB_ED_SIZE'			=> 'Taille du texte',
	'BRYXFR_BBCB_ED_COLOR'			=> 'Couleur du texte',
	'BRYXFR_BBCB_ED_REMOVE_FORMAT'	=> 'Retirer la mise en forme',
	'BRYXFR_BBCB_ED_BULLET_LIST'	=> 'Liste à puces',
	'BRYXFR_BBCB_ED_NUMBERED_LIST'	=> 'Liste numérotée',
	'BRYXFR_BBCB_ED_TABLE'			=> 'Insérer un tableau',
	'BRYXFR_BBCB_ED_ROWS'			=> 'Lignes :',
	'BRYXFR_BBCB_ED_COLS'			=> 'Colonnes :',
	'BRYXFR_BBCB_ED_HR'				=> 'Insérer une ligne horizontale',
	'BRYXFR_BBCB_ED_CODE'			=> 'Code',
	'BRYXFR_BBCB_ED_QUOTE'			=> 'Insérer une citation',
	'BRYXFR_BBCB_ED_IMAGE'			=> 'Insérer une image',
	'BRYXFR_BBCB_ED_WIDTH'			=> 'Largeur (facultatif) :',
	'BRYXFR_BBCB_ED_HEIGHT'			=> 'Hauteur (facultatif) :',
	'BRYXFR_BBCB_ED_LINK'			=> 'Insérer un lien',
	'BRYXFR_BBCB_ED_UNLINK'			=> 'Retirer le lien',
	'BRYXFR_BBCB_ED_URL'			=> 'Adresse :',
	'BRYXFR_BBCB_ED_TEXT'			=> 'Texte affiché (facultatif) :',
	'BRYXFR_BBCB_ED_EMAIL'			=> 'Insérer une adresse e-mail',
	'BRYXFR_BBCB_ED_EMAIL_ADDRESS'	=> 'Adresse e-mail :',
	'BRYXFR_BBCB_ED_INSERT'			=> 'Insérer',
	'BRYXFR_BBCB_ED_SOURCE'			=> 'Passer de l’éditeur visuel au BBCode',
	'BRYXFR_BBCB_ED_MAXIMIZE'		=> 'Plein écran',
	'BRYXFR_BBCB_ED_MORE'			=> 'Plus',
	'BRYXFR_BBCB_ED_QUOTE_LABEL'	=> 'Citation',
	'BRYXFR_BBCB_ED_WROTE'			=> '%s a écrit :',
	'BRYXFR_BBCB_ED_FX_GLOW'		=> 'Lueur',
	'BRYXFR_BBCB_ED_FX_SHADOW'		=> 'Ombre',
	'BRYXFR_BBCB_ED_FX_OUTLINE'		=> 'Contour',
	'BRYXFR_BBCB_ED_FX_BLUR'		=> 'Flou (net au survol)',
	'BRYXFR_BBCB_ED_FX_FADE'		=> 'Fondu',
	'BRYXFR_BBCB_ED_FX_FLIPH'		=> 'Miroir (horizontal)',
	'BRYXFR_BBCB_ED_FX_FLIPV'		=> 'À l’envers',
	'BRYXFR_BBCB_ED_SCROLL_LEFT'	=> 'Défilement de droite à gauche',
	'BRYXFR_BBCB_ED_SCROLL_UP'		=> 'Défilement vers le haut',
	'BRYXFR_BBCB_ED_FLOAT_LEFT'		=> 'Flottant à gauche',
	'BRYXFR_BBCB_ED_FLOAT_RIGHT'	=> 'Flottant à droite',
	'BRYXFR_BBCB_ED_DIR_LTR'		=> 'De gauche à droite',
	'BRYXFR_BBCB_ED_DIR_RTL'		=> 'De droite à gauche',
	'BRYXFR_BBCB_ED_BOX_INFO'		=> 'Information',
	'BRYXFR_BBCB_ED_BOX_SUCCESS'	=> 'Succès',
	'BRYXFR_BBCB_ED_BOX_WARNING'	=> 'Attention',
	'BRYXFR_BBCB_ED_BOX_ERROR'		=> 'Erreur',
));
