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
	'ACP_BRYXFR_AUTOPOLLS_EXPLAIN'			=> 'Un sondage est ajouté automatiquement à chaque nouveau sujet. Sa question est le titre du sujet ; ses options sont définies ci-dessous.',
	'BRYXFR_AUTOPOLLS_ENABLED'				=> 'Activer les sondages automatiques',
	'BRYXFR_AUTOPOLLS_ENABLED_EXPLAIN'		=> 'Le sondage est ajouté à l’enregistrement d’un nouveau sujet. Dans les forums concernés, l’onglet « Créer un sondage » est masqué et le sondage ne peut pas être modifié à la main.',
	'BRYXFR_AUTOPOLLS_FORUMS'				=> 'Forums concernés',
	'BRYXFR_AUTOPOLLS_FORUMS_EXPLAIN'		=> 'Sélectionnez les forums où ajouter un sondage. Si aucun forum n’est sélectionné, les sondages automatiques sont désactivés. Maintenez Ctrl (Cmd sur Mac) pour sélectionner plusieurs forums.',
	'BRYXFR_AUTOPOLLS_FORUM_INVALID'		=> 'Un des forums sélectionnés ne peut pas contenir de sujets.',
	'BRYXFR_AUTOPOLLS_FORUM_MODELS'			=> 'Options par forum',
	'BRYXFR_AUTOPOLLS_FORUM_MODELS_EXPLAIN'	=> 'Enregistrez d’abord la sélection des forums : chaque forum a ensuite son propre champ ici. Saisissez une option par ligne, ou laissez le champ vide pour utiliser les options du sondage définies ci-dessus.',
	'BRYXFR_AUTOPOLLS_MAX_ALLOWED'			=> 'Maximum autorisé',
	'BRYXFR_AUTOPOLLS_MAX_OPTIONS_INVALID'	=> 'Le nombre d’options par utilisateur ne peut pas dépasser le nombre d’options du sondage.',
	'BRYXFR_AUTOPOLLS_NO_FORUM_DISABLED'	=> 'Aucun forum n’est sélectionné : les sondages automatiques ont été désactivés.',
	'BRYXFR_AUTOPOLLS_OPTIONS_COUNT'		=> 'Le sondage doit contenir entre 2 et %d options.',
	'BRYXFR_AUTOPOLLS_POLL'					=> 'Paramètres du sondage',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH'			=> 'Durée du sondage en jours',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH_EXPLAIN'	=> 'De 0 à 365 jours. Indiquez 0 pour un sondage sans limite de durée.',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH_INVALID'	=> 'La durée du sondage doit être comprise entre 0 et 365 jours.',
	'BRYXFR_AUTOPOLLS_POLL_MAX_OPTIONS'		=> 'Options par utilisateur',
	'BRYXFR_AUTOPOLLS_POLL_OPTIONS'			=> 'Options du sondage',
	'BRYXFR_AUTOPOLLS_POLL_OPTIONS_EXPLAIN'	=> 'Une option par ligne, deux au minimum. Texte simple uniquement.',
	'BRYXFR_AUTOPOLLS_POLL_TITLE'			=> 'Question du sondage',
	'BRYXFR_AUTOPOLLS_POLL_TITLE_EXPLAIN'	=> 'La question ne se saisit pas ici : elle reprend toujours le titre du sujet.',
	'BRYXFR_AUTOPOLLS_TOPIC_TITLE_VALUE'	=> 'Titre du nouveau sujet',
	'BRYXFR_AUTOPOLLS_VOTE_CHANGE'			=> 'Autoriser la modification du vote',
));
