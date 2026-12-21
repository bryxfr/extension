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
	'ACP_BRYXFR_BBCB_EXPLAIN'			=> 'BBCodes ajoutés à ceux de phpBB. Leurs attributs ne prennent que des valeurs de listes fixes, des couleurs ou du texte simple : pas de style libre, pas d’adresse, pas de script. Un BBCode qui n’est plus proposé ne peut plus servir dans les nouveaux messages, mais s’affiche toujours dans les messages existants.',
	'ACP_BRYXFR_BBCB_EDITOR'			=> 'Éditeur',
	'ACP_BRYXFR_BBCB_WYSIWYG'			=> 'Éditeur visuel',
	'ACP_BRYXFR_BBCB_WYSIWYG_EXPLAIN'	=> 'Les membres écrivent dans un éditeur visuel (SCEditor) qui montre la mise en forme, avec un bouton pour passer au BBCode. Sans JavaScript, la zone de texte habituelle de phpBB reste.',
	'ACP_BRYXFR_BBCB_PREVIEW'			=> 'Aperçu en direct',
	'ACP_BRYXFR_BBCB_PREVIEW_EXPLAIN'	=> 'Les membres peuvent afficher, sous le message, un aperçu mis à jour pendant qu’ils écrivent.',
	'ACP_BRYXFR_BBCB_CODES'				=> 'BBCodes',
	'ACP_BRYXFR_BBCB_USAGE'				=> 'Utilisation',
	'ACP_BRYXFR_BBCB_OFFERED'			=> 'Proposé',
	'ACP_BRYXFR_BBCB_GROUPS'			=> 'Réservé à ces groupes',
	'ACP_BRYXFR_BBCB_GROUPS_EXPLAIN'	=> 'Ne sélectionnez aucun groupe pour proposer le BBCode à tous. Ctrl ou Maj pour en choisir plusieurs.',
	'ACP_BRYXFR_BBCB_TAKEN'				=> 'Le forum a son propre BBCode de ce nom : c’est lui qui est utilisé.',

	'BRYXFR_BBCB_EXPLAIN_S'			=> 'Texte barré.',
	'BRYXFR_BBCB_EXPLAIN_SUB'		=> 'Indice, comme dans H₂O.',
	'BRYXFR_BBCB_EXPLAIN_SUP'		=> 'Exposant, comme dans m².',
	'BRYXFR_BBCB_EXPLAIN_HIGHLIGHT'	=> 'Texte surligné.',
	'BRYXFR_BBCB_EXPLAIN_BGCOLOR'	=> 'Couleur de fond, par son nom ou son code #.',
	'BRYXFR_BBCB_EXPLAIN_FONT'		=> 'Police parmi Arial, Arial Black, Comic Sans MS, Courier New, Georgia, Impact, Tahoma, Times New Roman, Trebuchet MS et Verdana.',
	'BRYXFR_BBCB_EXPLAIN_FX'		=> 'Effet en CSS seul : lueur, ombre, contour, flou (net au survol), fondu, miroir ou à l’envers.',
	'BRYXFR_BBCB_EXPLAIN_ICODE'		=> 'Code dans une phrase, affiché tel quel.',
	'BRYXFR_BBCB_EXPLAIN_KBD'		=> 'Touche du clavier, comme Ctrl.',
	'BRYXFR_BBCB_EXPLAIN_ABBR'		=> 'Abréviation dont le sens s’affiche au survol.',
	'BRYXFR_BBCB_EXPLAIN_H1'		=> 'Grand titre dans un message.',
	'BRYXFR_BBCB_EXPLAIN_H2'		=> 'Titre moyen dans un message.',
	'BRYXFR_BBCB_EXPLAIN_H3'		=> 'Petit titre dans un message.',
	'BRYXFR_BBCB_EXPLAIN_ALIGN'		=> 'Alignement : left, center, right ou justify.',
	'BRYXFR_BBCB_EXPLAIN_FLOAT'		=> 'Bloc flottant à gauche ou à droite, le texte l’entoure.',
	'BRYXFR_BBCB_EXPLAIN_INDENT'	=> 'Paragraphe en retrait.',
	'BRYXFR_BBCB_EXPLAIN_SCROLL'	=> 'Texte qui défile de droite à gauche ou vers le haut, arrêté au survol, immobile pour les visiteurs qui demandent moins d’animations.',
	'BRYXFR_BBCB_EXPLAIN_DIR'		=> 'Texte écrit de gauche à droite (ltr) ou de droite à gauche (rtl).',
	'BRYXFR_BBCB_EXPLAIN_HR'		=> 'Ligne horizontale, sans balise de fin.',
	'BRYXFR_BBCB_EXPLAIN_BOX'		=> 'Encadré de couleur : info, success, warning ou error.',
	'BRYXFR_BBCB_EXPLAIN_SPOILER'	=> 'Contenu replié jusqu’à son ouverture, avec un titre facultatif.',
	'BRYXFR_BBCB_EXPLAIN_HIDDEN'	=> 'Contenu réservé aux membres inscrits. Il est exclu de l’index de recherche, des citations et des textes à modifier pour les invités et les robots, et les pièces jointes placées dedans ne leur sont pas listées.',
	'BRYXFR_BBCB_EXPLAIN_OFFTOPIC'	=> 'Remarque hors sujet, affichée de façon plus discrète.',
	'BRYXFR_BBCB_EXPLAIN_MOD'		=> 'Message de la modération, avec un nom facultatif. Réservé aux administrateurs et aux modérateurs globaux à l’installation.',
	'BRYXFR_BBCB_EXPLAIN_TABLE'		=> 'Tableau fait de lignes [tr] contenant des cellules d’en-tête [th] et des cellules [td].',
	'BRYXFR_BBCB_EXPLAIN_NOPARSE'	=> 'Texte affiché tel quel, BBCodes, émoticônes et liens compris.',
));
