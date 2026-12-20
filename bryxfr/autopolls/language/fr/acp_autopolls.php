<?php
/**
 *
 * Automatic Polls. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_AUTOPOLLS_EXPLAIN'			=> 'Ajoute automatiquement un sondage lors de la création d’un sujet. La question reprend le titre du sujet et les choix sont définis ci-dessous.',
	'BRYXFR_AUTOPOLLS_ENABLED'				=> 'Activer les sondages automatiques',
	'BRYXFR_AUTOPOLLS_ENABLED_EXPLAIN'		=> 'Le sondage est ajouté au moment où un nouveau sujet est enregistré. Dans les forums concernés, l’onglet Sondage est masqué et le sondage ne peut pas être modifié manuellement.',
	'BRYXFR_AUTOPOLLS_FORUMS'				=> 'Forums concernés',
	'BRYXFR_AUTOPOLLS_FORUMS_EXPLAIN'		=> 'Sélectionnez explicitement les forums concernés. Si aucun forum n’est sélectionné, le système est automatiquement désactivé par sécurité. Maintenez Ctrl (ou Cmd) pour en sélectionner plusieurs.',
	'BRYXFR_AUTOPOLLS_FORUM_INVALID'		=> 'La sélection contient un forum dans lequel les sujets ne peuvent pas être publiés.',
	'BRYXFR_AUTOPOLLS_FORUM_MODELS'			=> 'Options par forum',
	'BRYXFR_AUTOPOLLS_FORUM_MODELS_EXPLAIN'	=> 'Enregistrez d’abord la sélection de forums. Un choix par ligne. Laissez vide pour utiliser le modèle commun.',
	'BRYXFR_AUTOPOLLS_MAX_ALLOWED'			=> 'Maximum autorisé',
	'BRYXFR_AUTOPOLLS_MAX_OPTIONS_INVALID'	=> 'Le nombre de choix par votant dépasse le nombre de choix proposés.',
	'BRYXFR_AUTOPOLLS_NO_FORUM_DISABLED'	=> 'Aucun forum n’est sélectionné : les sondages automatiques ont été désactivés.',
	'BRYXFR_AUTOPOLLS_OPTIONS_COUNT'		=> 'Le sondage doit contenir entre 2 et %d choix.',
	'BRYXFR_AUTOPOLLS_POLL'					=> 'Configuration du sondage',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH'			=> 'Durée du sondage en jours',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH_EXPLAIN'	=> 'De 0 à 365 jours ; 0 signifie sans limite de durée.',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH_INVALID'	=> 'La durée du sondage doit être comprise entre 0 et 365 jours.',
	'BRYXFR_AUTOPOLLS_POLL_MAX_OPTIONS'		=> 'Nombre maximal de choix par votant',
	'BRYXFR_AUTOPOLLS_POLL_OPTIONS'			=> 'Choix proposés',
	'BRYXFR_AUTOPOLLS_POLL_OPTIONS_EXPLAIN'	=> 'Un choix par ligne, au minimum deux. Le texte est traité comme du texte simple.',
	'BRYXFR_AUTOPOLLS_POLL_TITLE'			=> 'Question du sondage',
	'BRYXFR_AUTOPOLLS_POLL_TITLE_EXPLAIN'	=> 'La question n’est pas saisie ici : elle est définie automatiquement lors de l’enregistrement.',
	'BRYXFR_AUTOPOLLS_SETTINGS_SAVED'		=> 'La configuration des sondages automatiques a été enregistrée.',
	'BRYXFR_AUTOPOLLS_TOPIC_TITLE_VALUE'	=> 'Titre du nouveau sujet',
	'BRYXFR_AUTOPOLLS_VOTE_CHANGE'			=> 'Autoriser la modification du vote',
));
