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
	'BRYXFR_BBCB_SPOILER'			=> 'Spoiler',
	'BRYXFR_BBCB_HIDDEN'			=> 'Contenu masqué',
	'BRYXFR_BBCB_HIDDEN_LOCKED'		=> 'Ce contenu est réservé aux membres inscrits.',
	'BRYXFR_BBCB_OFFTOPIC'			=> 'Hors sujet',
	'BRYXFR_BBCB_MOD'				=> 'Message de la modération',

	'BRYXFR_BBCB_GROUP_TEXT'		=> 'Texte',
	'BRYXFR_BBCB_GROUP_LAYOUT'		=> 'Mise en page',
	'BRYXFR_BBCB_GROUP_BLOCKS'		=> 'Blocs',

	'BRYXFR_BBCB_LABEL_S'			=> 'Barré',
	'BRYXFR_BBCB_LABEL_SUB'			=> 'Indice',
	'BRYXFR_BBCB_LABEL_SUP'			=> 'Exposant',
	'BRYXFR_BBCB_LABEL_HIGHLIGHT'	=> 'Surligné',
	'BRYXFR_BBCB_LABEL_BGCOLOR'		=> 'Couleur de fond',
	'BRYXFR_BBCB_LABEL_FONT'		=> 'Police',
	'BRYXFR_BBCB_LABEL_FX'			=> 'Effet de texte',
	'BRYXFR_BBCB_LABEL_ICODE'		=> 'Code en ligne',
	'BRYXFR_BBCB_LABEL_KBD'			=> 'Touche du clavier',
	'BRYXFR_BBCB_LABEL_ABBR'		=> 'Abréviation',
	'BRYXFR_BBCB_LABEL_H1'			=> 'Titre 1',
	'BRYXFR_BBCB_LABEL_H2'			=> 'Titre 2',
	'BRYXFR_BBCB_LABEL_H3'			=> 'Titre 3',
	'BRYXFR_BBCB_LABEL_ALIGN'		=> 'Alignement',
	'BRYXFR_BBCB_LABEL_FLOAT'		=> 'Flottant',
	'BRYXFR_BBCB_LABEL_INDENT'		=> 'Retrait',
	'BRYXFR_BBCB_LABEL_SCROLL'		=> 'Texte défilant',
	'BRYXFR_BBCB_LABEL_DIR'			=> 'Sens du texte',
	'BRYXFR_BBCB_LABEL_HR'			=> 'Ligne horizontale',
	'BRYXFR_BBCB_LABEL_BOX'			=> 'Encadré',
	'BRYXFR_BBCB_LABEL_SPOILER'		=> 'Spoiler',
	'BRYXFR_BBCB_LABEL_HIDDEN'		=> 'Masqué aux invités',
	'BRYXFR_BBCB_LABEL_OFFTOPIC'	=> 'Hors sujet',
	'BRYXFR_BBCB_LABEL_MOD'			=> 'Message de la modération',
	'BRYXFR_BBCB_LABEL_TABLE'		=> 'Tableau',
	'BRYXFR_BBCB_LABEL_NOPARSE'		=> 'Sans BBCode',

	'BRYXFR_BBCB_PREVIEW'			=> 'Aperçu en direct',
	'BRYXFR_BBCB_PREVIEW_FAILED'	=> 'L’aperçu n’a pas pu être affiché.',
	'BRYXFR_BBCB_PREVIEW_TOO_FAST'	=> 'Trop d’aperçus. Patientez une minute.',
));
