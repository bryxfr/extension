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
	'ACP_BRYXFR_POSTTOOLKIT_IMAGES'				=> 'Images',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS'				=> 'Modèles',
	'ACP_BRYXFR_POSTTOOLKIT_SETTINGS'			=> 'Réglages',

	'ACP_BRYXFR_POSTTOOLKIT_EXPLAIN'			=> 'BBCodes ajoutés à ceux de phpBB. Leurs attributs ne prennent que des valeurs de listes fixes, des couleurs ou du texte simple : pas de style libre, pas d’adresse, pas de script. Un BBCode qui n’est plus proposé ne peut plus servir dans les nouveaux messages, mais s’affiche toujours dans les messages existants.',
	'ACP_BRYXFR_POSTTOOLKIT_EDITOR'				=> 'Éditeur',
	'ACP_BRYXFR_POSTTOOLKIT_WYSIWYG'			=> 'Éditeur visuel',
	'ACP_BRYXFR_POSTTOOLKIT_WYSIWYG_EXPLAIN'	=> 'Les membres écrivent dans un éditeur visuel (SCEditor) qui montre la mise en forme, avec un bouton pour passer au BBCode. Sans JavaScript, la zone de texte habituelle de phpBB reste.',
	'ACP_BRYXFR_POSTTOOLKIT_PREVIEW'			=> 'Aperçu en direct',
	'ACP_BRYXFR_POSTTOOLKIT_PREVIEW_EXPLAIN'	=> 'Les membres peuvent afficher, sous le message, un aperçu mis à jour pendant qu’ils écrivent.',
	'ACP_BRYXFR_POSTTOOLKIT_CODES'				=> 'BBCodes',
	'ACP_BRYXFR_POSTTOOLKIT_USAGE'				=> 'Utilisation',
	'ACP_BRYXFR_POSTTOOLKIT_OFFERED'			=> 'Proposé',
	'ACP_BRYXFR_POSTTOOLKIT_GROUPS'				=> 'Réservé à ces groupes',
	'ACP_BRYXFR_POSTTOOLKIT_GROUPS_EXPLAIN'		=> 'Ne sélectionnez aucun groupe pour proposer le BBCode à tous. Ctrl ou Maj pour en choisir plusieurs.',
	'ACP_BRYXFR_POSTTOOLKIT_EVERYONE'			=> 'Tout le monde',
	'ACP_BRYXFR_POSTTOOLKIT_TAKEN'				=> 'Le forum a son propre BBCode de ce nom : c’est lui qui est utilisé.',

	'BRYXFR_POSTTOOLKIT_EXPLAIN_S'			=> 'Texte barré.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SUB'		=> 'Indice, comme dans H₂O.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SUP'		=> 'Exposant, comme dans m².',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HIGHLIGHT'	=> 'Texte surligné.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_BGCOLOR'	=> 'Couleur de fond, par son nom ou son code #.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FONT'		=> 'Police parmi Arial, Arial Black, Comic Sans MS, Courier New, Georgia, Impact, Tahoma, Times New Roman, Trebuchet MS et Verdana.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FX'			=> 'Effet en CSS seul : lueur, ombre, contour, flou (net au survol), fondu, miroir ou à l’envers.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ICODE'		=> 'Code dans une phrase, affiché tel quel.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_KBD'		=> 'Touche du clavier, comme Ctrl.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ABBR'		=> 'Abréviation dont le sens s’affiche au survol.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H1'			=> 'Grand titre dans un message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H2'			=> 'Titre moyen dans un message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H3'			=> 'Petit titre dans un message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ALIGN'		=> 'Alignement : left, center, right ou justify.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FLOAT'		=> 'Bloc flottant à gauche ou à droite, le texte l’entoure.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_INDENT'		=> 'Paragraphe en retrait.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SCROLL'		=> 'Texte qui défile de droite à gauche ou vers le haut, arrêté au survol, immobile pour les visiteurs qui demandent moins d’animations.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_DIR'		=> 'Texte écrit de gauche à droite (ltr) ou de droite à gauche (rtl).',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HR'			=> 'Ligne horizontale, sans balise de fin.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_BOX'		=> 'Encadré de couleur : info, success, warning ou error.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SPOILER'	=> 'Contenu replié jusqu’à son ouverture, avec un titre facultatif.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HIDDEN'		=> 'Contenu réservé aux membres inscrits. Il est exclu de l’index de recherche, des citations et des textes à modifier pour les invités et les robots, et les pièces jointes placées dedans ne leur sont pas listées.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_OFFTOPIC'	=> 'Remarque hors sujet, affichée de façon plus discrète.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_MOD'		=> 'Message de la modération, avec un nom facultatif. Réservé aux administrateurs et aux modérateurs globaux à l’installation.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_TABLE'		=> 'Tableau fait de lignes [tr] contenant des cellules d’en-tête [th] et des cellules [td].',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_NOPARSE'	=> 'Texte affiché tel quel, BBCodes, émoticônes et liens compris.',

	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS'						=> 'Mentions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_EXPLAIN'				=> 'Les membres nommés dans un message, avec @nom, reçoivent une notification et un lien mène à leur profil.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED'				=> 'Activer les mentions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED_EXPLAIN'		=> 'Les membres autorisés à mentionner peuvent écrire @pseudo, ou @"pseudo avec espaces", pour faire un lien vers un membre et l’avertir. Désactivées, les mentions existantes restent des liens vers les profils, mais personne n’est averti.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS'				=> 'Caractères avant les suggestions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS_EXPLAIN'		=> 'Nombre de caractères à taper après @ avant de proposer des membres. À augmenter sur les grands forums.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS'			=> 'Suggestions affichées',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS_EXPLAIN'	=> 'Nombre maximal de membres proposés à la fois.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST'				=> 'Membres mentionnés par message',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST_EXPLAIN'		=> 'Au-delà, les @pseudo suivants restent du simple texte et n’avertissent personne.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR'				=> 'Membres avertis par heure',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR_EXPLAIN'		=> 'Nombre maximal de membres qu’un même auteur peut avertir en une heure. Au-delà, les mentions restent des liens mais n’avertissent personne jusqu’à la fin de l’heure.',

	'ACP_BRYXFR_POSTTOOLKIT_HISTORY'					=> 'Historique des modifications',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_EXPLAIN'			=> 'Versions précédentes des messages, avec ce qui a changé de l’une à l’autre.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED'			=> 'Garder l’historique des modifications',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED_EXPLAIN'	=> 'Chaque modification d’un message garde la version qu’elle remplace. Les modérateurs qui peuvent modifier les messages d’un forum peuvent lire et restaurer les versions précédentes ; les invités et les robots ne les voient jamais. Désactivé, les modifications ne sont plus gardées et personne ne peut lire l’historique, mais les versions déjà gardées restent dans la base.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR'				=> 'Les auteurs peuvent lire l’historique de leurs messages',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR_EXPLAIN'		=> 'Les auteurs peuvent seulement les lire, sans les restaurer.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX'				=> 'Versions conservées par message',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX_EXPLAIN'		=> 'Les versions les plus anciennes sont supprimées au-delà de ce nombre.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS'				=> 'Conserver les versions',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS_EXPLAIN'		=> 'Les versions remplacées depuis plus longtemps sont supprimées une fois par jour. 0 les conserve sans limite.',
));
