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
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_MANAGE_EXPLAIN'	=> 'Les modèles sont proposés dans la barre d’outils de l’éditeur, et au-dessus de la réponse rapide, aux membres autorisés à les utiliser, dans l’ordre de cette liste. Un modèle ne fait que remplir le message : le membre peut le modifier avant de l’envoyer.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_ENABLED'			=> 'Activer les modèles de messages',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_ENABLED_EXPLAIN'	=> 'Deux permissions déterminent qui peut les utiliser : « Peut insérer des modèles de messages » dans les permissions des forums et « Peut insérer des modèles de messages dans les messages privés » dans les permissions des utilisateurs.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_NONE'			=> 'Aucun modèle pour le moment.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_PM_SHORT'		=> 'Messages privés',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_DUPLICATE'		=> 'Dupliquer',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_COPY_OF'			=> 'Copie de %s',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_PREVIEW_EXPLAIN'	=> 'Les variables et les champs sont remplis avec des valeurs d’exemple.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_SAMPLE'			=> 'Exemple %d',

	'ACP_BRYXFR_POSTTOOLKIT_MODELS_ADD'				=> 'Ajouter un modèle',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_EDIT'			=> 'Modifier un modèle',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_EDIT_EXPLAIN'	=> 'Rédigez le texte comme dans l’éditeur d’un message, avec des BBCodes, des émoticônes, des variables et des champs à remplir.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_TITLE'			=> 'Titre',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_CONTENT'			=> 'Texte',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_CONTENT_EXPLAIN'	=> '<strong>Variables</strong>, remplacées à l’insertion du modèle, ou laissées vides quand elles ne s’appliquent pas :<br />
		<code>{RECIPIENT_USERNAME}</code> membre à qui l’on répond : auteur du message cité, du dernier message du sujet ou destinataire du message privé,<br />
		<code>{POSTER_USERNAME}</code> ou <code>{USERNAME}</code> membre qui rédige,<br />
		<code>{BOARD_NAME}</code> ou <code>{SITE_NAME}</code>, et <code>{BOARD_URL}</code> nom et adresse du forum,<br />
		<code>{FORUM_NAME}</code>, <code>{TOPIC_TITLE}</code> forum et sujet,<br />
		<code>{FORUM_URL}</code>, <code>{TOPIC_URL}</code>, <code>{POST_URL}</code> adresses du forum, du sujet et du message auquel on répond,<br />
		<code>{FORUM_LINK}</code>, <code>{TOPIC_LINK}</code>, <code>{POST_LINK}</code> les mêmes en liens BBCode prêts à l’emploi,<br />
		<code>{CURRENT_DATE}</code> ou <code>{DATE}</code>, <code>{CURRENT_TIME}</code> ou <code>{TIME}</code> date et heure selon le fuseau horaire du membre.<br /><br />
		<strong>Champs à remplir</strong> : <code>{{Nom}}</code> demande une valeur au membre avant d’insérer le modèle (20 noms de 60 caractères au maximum). Un nom utilisé deux fois reçoit la même valeur. Les valeurs sont insérées comme du texte : elles ne peuvent ni ouvrir ni fermer un BBCode. Dans un attribut, comme <code>[url={{Adresse}}]{{Titre}}[/url]</code>, la valeur est mise entre guillemets si besoin.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_WHERE'				=> 'Pour qui et où',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_LEVEL'				=> 'Réservé aux',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_LEVEL_EXPLAIN'		=> 'Les modérateurs voient les modèles réservés aux modérateurs dans les forums qu’ils modèrent. Les administrateurs et les fondateurs voient tous les modèles jusqu’à leur niveau.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_PM'					=> 'Proposer dans les messages privés',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_PM_EXPLAIN'			=> 'Les membres doivent aussi avoir la permission « Peut insérer des modèles de messages dans les messages privés ».',

	'ACP_BRYXFR_POSTTOOLKIT_MODELS_ADDED'				=> 'Le modèle a été ajouté.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_EDITED'				=> 'Le modèle a été mis à jour.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_DELETED'				=> 'Le modèle a été supprimé.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_DELETE_CONFIRM'		=> 'Voulez-vous vraiment supprimer le modèle « %s » ?',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_EMPTY'				=> 'Indiquez un titre et un texte.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_TITLE_TOO_LONG'		=> 'Le titre ne doit pas dépasser %d caractères. Un guillemet droit, une esperluette ou un chevron en compte 4 à 6, un émoji 9.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_CONTENT_TOO_LONG'	=> 'Le texte ne doit pas dépasser %d caractères.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_TITLE_EXISTS'		=> 'Un autre modèle porte déjà ce titre.',
	'ACP_BRYXFR_POSTTOOLKIT_MODELS_FOUNDERS_ONLY'		=> 'Seul un fondateur peut gérer les modèles réservés aux fondateurs.',
));
