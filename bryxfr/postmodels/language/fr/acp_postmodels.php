<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_POSTMODELS_MANAGE_EXPLAIN'	=> 'Les modèles sont proposés au-dessus de l’éditeur de message, dans l’ordre de cette liste, aux membres autorisés à les utiliser. Insérer un modèle ne fait que remplir le message : le membre peut le modifier avant de l’envoyer.',
	'ACP_BRYXFR_POSTMODELS_SETTINGS'		=> 'Réglages',
	'ACP_BRYXFR_POSTMODELS_ENABLED'			=> 'Proposer les modèles de messages',
	'ACP_BRYXFR_POSTMODELS_ENABLED_EXPLAIN'	=> 'Qui peut les utiliser dépend de la permission de forum « Peut insérer des modèles de messages » et, pour les messages privés, de la permission d’utilisateur correspondante.',
	'ACP_BRYXFR_POSTMODELS_NONE'			=> 'Aucun modèle pour le moment.',
	'ACP_BRYXFR_POSTMODELS_PM_SHORT'		=> 'Messages privés',

	'ACP_BRYXFR_POSTMODELS_ADD'				=> 'Ajouter un modèle',
	'ACP_BRYXFR_POSTMODELS_EDIT'			=> 'Modifier un modèle',
	'ACP_BRYXFR_POSTMODELS_EDIT_EXPLAIN'	=> 'Rédigez le texte comme dans l’éditeur de message, avec BBCodes, émoticônes, variables et champs à remplir.',
	'ACP_BRYXFR_POSTMODELS_TEMPLATE'		=> 'Modèle',
	'ACP_BRYXFR_POSTMODELS_TITLE'			=> 'Titre',
	'ACP_BRYXFR_POSTMODELS_CONTENT'			=> 'Texte',
	'ACP_BRYXFR_POSTMODELS_CONTENT_EXPLAIN'	=> '<strong>Variables</strong>, remplacées à l’insertion du modèle, ou laissées vides quand elles ne s’appliquent pas :<br />
		<code>{USERNAME}</code> membre qui rédige, <code>{SITE_NAME}</code> et <code>{BOARD_URL}</code> nom et adresse du forum,<br />
		<code>{FORUM_NAME}</code> et <code>{FORUM_URL}</code> forum, <code>{TOPIC_TITLE}</code> et <code>{TOPIC_URL}</code> sujet auquel on répond,<br />
		<code>{DATE}</code> et <code>{TIME}</code> date et heure selon le fuseau horaire du membre.<br /><br />
		<strong>Champs à remplir</strong> : <code>{{Nom}}</code> demande une valeur au membre avant d’insérer le modèle (20 noms de 60 caractères au plus). Un nom utilisé deux fois reçoit la même valeur.',
	'ACP_BRYXFR_POSTMODELS_WHERE'			=> 'Pour qui et où',
	'ACP_BRYXFR_POSTMODELS_LEVEL'			=> 'Réservé aux',
	'ACP_BRYXFR_POSTMODELS_LEVEL_EXPLAIN'	=> 'Les modérateurs voient les modèles réservés aux modérateurs dans les forums qu’ils modèrent ; administrateurs et fondateurs voient tous les modèles jusqu’à leur niveau.',
	'ACP_BRYXFR_POSTMODELS_FORUMS'			=> 'Forums',
	'ACP_BRYXFR_POSTMODELS_FORUMS_EXPLAIN'	=> 'Ne sélectionnez rien pour proposer le modèle dans tous les forums. Ctrl ou Maj pour en choisir plusieurs.',
	'ACP_BRYXFR_POSTMODELS_FORUMS_ALL'		=> 'Tous les forums',
	'ACP_BRYXFR_POSTMODELS_FORUMS_GONE'		=> 'Forums supprimés uniquement',
	'ACP_BRYXFR_POSTMODELS_PM'				=> 'Proposer dans les messages privés',
	'ACP_BRYXFR_POSTMODELS_PM_EXPLAIN'		=> 'Les membres doivent aussi avoir la permission d’insérer des modèles dans les messages privés.',

	'ACP_BRYXFR_POSTMODELS_ADDED'			=> 'Le modèle a été ajouté.',
	'ACP_BRYXFR_POSTMODELS_EDITED'			=> 'Le modèle a été mis à jour.',
	'ACP_BRYXFR_POSTMODELS_DELETED'			=> 'Le modèle a été supprimé.',
	'ACP_BRYXFR_POSTMODELS_DELETE_CONFIRM'	=> 'Voulez-vous vraiment supprimer le modèle « %s » ?',
	'ACP_BRYXFR_POSTMODELS_EMPTY'			=> 'Indiquez un titre et un texte.',
	'ACP_BRYXFR_POSTMODELS_TITLE_TOO_LONG'	=> 'Le titre ne doit pas dépasser %d caractères.',
	'ACP_BRYXFR_POSTMODELS_CONTENT_TOO_LONG'	=> 'Le texte ne doit pas dépasser %d caractères.',
	'ACP_BRYXFR_POSTMODELS_TITLE_EXISTS'	=> 'Un autre modèle porte déjà ce titre.',
	'ACP_BRYXFR_POSTMODELS_FOUNDERS_ONLY'	=> 'Seul un fondateur peut gérer les modèles réservés aux fondateurs.',
));
