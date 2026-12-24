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
	'BRYXFR_POSTTOOLKIT_SPOILER'			=> 'Spoiler',
	'BRYXFR_POSTTOOLKIT_HIDDEN'				=> 'Contenu masqué',
	'BRYXFR_POSTTOOLKIT_HIDDEN_LOCKED'		=> 'Ce contenu est réservé aux membres inscrits.',
	'BRYXFR_POSTTOOLKIT_HIDDEN_SHOWN'		=> 'Tout le monde lirait le contenu masqué de ce message : soit le BBCode est désactivé, soit [hidden] est mal fermé ou placé à un endroit où il ne fonctionne pas, par exemple entre les lignes d’un tableau. Activez le BBCode ou déplacez [hidden].',
	'BRYXFR_POSTTOOLKIT_OFFTOPIC'			=> 'Hors sujet',
	'BRYXFR_POSTTOOLKIT_MOD'				=> 'Message de la modération',

	'BRYXFR_POSTTOOLKIT_GROUP_TEXT'			=> 'Texte',
	'BRYXFR_POSTTOOLKIT_GROUP_LAYOUT'		=> 'Mise en page',
	'BRYXFR_POSTTOOLKIT_GROUP_BLOCKS'		=> 'Blocs',

	'BRYXFR_POSTTOOLKIT_LABEL_S'			=> 'Barré',
	'BRYXFR_POSTTOOLKIT_LABEL_SUB'			=> 'Indice',
	'BRYXFR_POSTTOOLKIT_LABEL_SUP'			=> 'Exposant',
	'BRYXFR_POSTTOOLKIT_LABEL_HIGHLIGHT'	=> 'Surligné',
	'BRYXFR_POSTTOOLKIT_LABEL_BGCOLOR'		=> 'Couleur de fond',
	'BRYXFR_POSTTOOLKIT_LABEL_FONT'			=> 'Police',
	'BRYXFR_POSTTOOLKIT_LABEL_FX'			=> 'Effet de texte',
	'BRYXFR_POSTTOOLKIT_LABEL_ICODE'		=> 'Code dans le texte',
	'BRYXFR_POSTTOOLKIT_LABEL_KBD'			=> 'Touche du clavier',
	'BRYXFR_POSTTOOLKIT_LABEL_ABBR'			=> 'Abréviation',
	'BRYXFR_POSTTOOLKIT_LABEL_H1'			=> 'Titre 1',
	'BRYXFR_POSTTOOLKIT_LABEL_H2'			=> 'Titre 2',
	'BRYXFR_POSTTOOLKIT_LABEL_H3'			=> 'Titre 3',
	'BRYXFR_POSTTOOLKIT_LABEL_ALIGN'		=> 'Alignement',
	'BRYXFR_POSTTOOLKIT_LABEL_FLOAT'		=> 'Bloc flottant',
	'BRYXFR_POSTTOOLKIT_LABEL_INDENT'		=> 'Retrait',
	'BRYXFR_POSTTOOLKIT_LABEL_SCROLL'		=> 'Texte défilant',
	'BRYXFR_POSTTOOLKIT_LABEL_DIR'			=> 'Sens du texte',
	'BRYXFR_POSTTOOLKIT_LABEL_HR'			=> 'Ligne horizontale',
	'BRYXFR_POSTTOOLKIT_LABEL_BOX'			=> 'Encadré',
	'BRYXFR_POSTTOOLKIT_LABEL_SPOILER'		=> 'Spoiler',
	'BRYXFR_POSTTOOLKIT_LABEL_HIDDEN'		=> 'Masqué aux invités',
	'BRYXFR_POSTTOOLKIT_LABEL_OFFTOPIC'		=> 'Hors sujet',
	'BRYXFR_POSTTOOLKIT_LABEL_MOD'			=> 'Message de la modération',
	'BRYXFR_POSTTOOLKIT_LABEL_TABLE'		=> 'Tableau',
	'BRYXFR_POSTTOOLKIT_LABEL_NOPARSE'		=> 'Sans BBCode',

	'BRYXFR_POSTTOOLKIT_PREVIEW'			=> 'Aperçu en direct',
	'BRYXFR_POSTTOOLKIT_PREVIEW_FAILED'		=> 'L’aperçu n’a pas pu être affiché.',
	'BRYXFR_POSTTOOLKIT_PREVIEW_TOO_FAST'	=> 'Trop d’aperçus demandés. Patientez une minute.',
));
