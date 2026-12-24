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
	'ACP_BRYXFR_POSTTOOLKIT_SETTINGS'			=> 'Paramètres',

	'ACP_BRYXFR_POSTTOOLKIT_EXPLAIN'			=> 'Ces BBCodes s’ajoutent à ceux de phpBB. Leurs attributs n’acceptent que des valeurs prédéfinies, des couleurs ou du texte simple, jamais de style libre, d’adresse ou de script. Un BBCode qui n’est plus proposé ne peut plus servir dans les nouveaux messages, mais s’affiche toujours dans les messages existants.',
	'ACP_BRYXFR_POSTTOOLKIT_EDITOR'				=> 'Éditeur',
	'ACP_BRYXFR_POSTTOOLKIT_WYSIWYG'			=> 'Éditeur visuel',
	'ACP_BRYXFR_POSTTOOLKIT_WYSIWYG_EXPLAIN'	=> 'Les membres voient la mise en forme pendant qu’ils écrivent (SCEditor), avec un bouton pour passer au BBCode. Sans JavaScript, la zone de texte habituelle de phpBB s’affiche.',
	'ACP_BRYXFR_POSTTOOLKIT_PREVIEW'			=> 'Aperçu en direct',
	'ACP_BRYXFR_POSTTOOLKIT_PREVIEW_EXPLAIN'	=> 'Les membres peuvent afficher, sous leur message, un aperçu mis à jour pendant qu’ils écrivent.',
	'ACP_BRYXFR_POSTTOOLKIT_CODES'				=> 'BBCodes',
	'ACP_BRYXFR_POSTTOOLKIT_USAGE'				=> 'Utilisation',
	'ACP_BRYXFR_POSTTOOLKIT_OFFERED'			=> 'Proposé',
	'ACP_BRYXFR_POSTTOOLKIT_GROUPS'				=> 'Réservé à ces groupes',
	'ACP_BRYXFR_POSTTOOLKIT_GROUPS_EXPLAIN'		=> 'Ne sélectionnez aucun groupe pour proposer le BBCode à tout le monde. Maintenez Ctrl (Cmd sur Mac) pour sélectionner plusieurs groupes.',
	'ACP_BRYXFR_POSTTOOLKIT_EVERYONE'			=> 'Tout le monde',
	'ACP_BRYXFR_POSTTOOLKIT_TAKEN'				=> 'Le forum a déjà son propre BBCode de ce nom : c’est lui qui est utilisé.',

	'BRYXFR_POSTTOOLKIT_EXPLAIN_S'			=> 'Texte barré.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SUB'		=> 'Indice, comme dans H₂O.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SUP'		=> 'Exposant, comme dans m².',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HIGHLIGHT'	=> 'Texte surligné.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_BGCOLOR'	=> 'Couleur de fond, indiquée par son nom anglais ou par un code comme #ffcc00.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FONT'		=> 'Police parmi Arial, Arial Black, Comic Sans MS, Courier New, Georgia, Impact, Tahoma, Times New Roman, Trebuchet MS et Verdana.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FX'			=> 'Effet de texte : lueur, ombre, contour, flou (net au survol), fondu, miroir ou texte à l’envers.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ICODE'		=> 'Code à l’intérieur d’une phrase, affiché tel quel.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_KBD'		=> 'Touche du clavier, comme Ctrl.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ABBR'		=> 'Abréviation dont le sens s’affiche au survol.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H1'			=> 'Grand titre dans un message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H2'			=> 'Titre moyen dans un message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_H3'			=> 'Petit titre dans un message.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_ALIGN'		=> 'Alignement : left, center, right ou justify.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_FLOAT'		=> 'Bloc placé à gauche ou à droite, entouré par le texte.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_INDENT'		=> 'Paragraphe en retrait.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SCROLL'		=> 'Texte qui défile vers la gauche ou vers le haut. Il s’arrête au survol et reste immobile pour les visiteurs qui ont réduit les animations de leur appareil.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_DIR'		=> 'Texte écrit de gauche à droite (ltr) ou de droite à gauche (rtl).',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HR'			=> 'Ligne horizontale, sans balise de fermeture.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_BOX'		=> 'Encadré de couleur : info, success, warning ou error.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_SPOILER'	=> 'Contenu masqué jusqu’à ce qu’on l’ouvre, avec un titre facultatif.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_HIDDEN'		=> 'Contenu réservé aux membres inscrits. Les invités et les robots ne le voient pas non plus dans les citations et les textes à modifier ; s’il contient une pièce jointe, aucune pièce jointe du message ne leur est affichée. L’index de recherche natif de phpBB l’ignore.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_OFFTOPIC'	=> 'Remarque hors sujet, affichée de façon plus discrète.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_MOD'		=> 'Message de la modération, avec un nom facultatif. À l’installation, il est réservé aux administrateurs et aux modérateurs généraux.',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_TABLE'		=> 'Tableau composé de lignes [tr], qui contiennent des cellules d’en-tête [th] et des cellules [td].',
	'BRYXFR_POSTTOOLKIT_EXPLAIN_NOPARSE'	=> 'Texte affiché tel quel, BBCodes, émoticônes et liens compris.',

	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS'						=> 'Mentions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_EXPLAIN'				=> 'Un membre nommé dans un message avec @nom reçoit une notification, et son nom devient un lien vers son profil.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED'				=> 'Activer les mentions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED_EXPLAIN'		=> 'Les membres autorisés peuvent écrire @nom, ou @"nom avec espaces", pour mentionner un membre et lui envoyer une notification. Si cette option est désactivée, les mentions existantes restent des liens vers les profils, mais n’envoient plus de notifications.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS'				=> 'Caractères à saisir avant les suggestions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS_EXPLAIN'		=> 'Nombre de caractères à saisir après @ avant que des membres soient suggérés. Augmentez-le sur les grands forums.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS'			=> 'Nombre de suggestions',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS_EXPLAIN'	=> 'Nombre maximal de membres suggérés à la fois.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST'				=> 'Membres mentionnés par message',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST_EXPLAIN'		=> 'Au-delà, les noms suivants restent du texte simple et n’envoient pas de notification.',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR'				=> 'Membres notifiés par heure',
	'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR_EXPLAIN'		=> 'Nombre maximal de membres à qui un même auteur peut envoyer une notification en une heure. Au-delà, les mentions restent des liens, mais n’envoient plus de notifications jusqu’à la fin de l’heure.',

	'ACP_BRYXFR_POSTTOOLKIT_HISTORY'					=> 'Historique des modifications',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_EXPLAIN'			=> 'Versions précédentes des messages, avec les changements de l’une à l’autre.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED'			=> 'Conserver l’historique des modifications',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED_EXPLAIN'	=> 'À chaque modification d’un message, la version remplacée est conservée. Les modérateurs qui peuvent modifier les messages d’un forum peuvent lire et restaurer les versions précédentes ; les invités et les robots ne les voient jamais. Si cette option est désactivée, les nouvelles modifications ne sont plus conservées et personne ne peut lire l’historique, mais les versions déjà conservées restent dans la base de données.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR'				=> 'Permettre aux auteurs de lire l’historique de leurs messages',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR_EXPLAIN'		=> 'Les auteurs peuvent lire les versions précédentes, mais pas les restaurer.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX'				=> 'Versions conservées par message',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX_EXPLAIN'		=> 'Au-delà, les versions les plus anciennes sont supprimées.',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS'				=> 'Durée de conservation',
	'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS_EXPLAIN'		=> 'Les versions remplacées depuis plus longtemps sont supprimées une fois par jour. Indiquez 0 pour ne pas fixer de limite.',
));
