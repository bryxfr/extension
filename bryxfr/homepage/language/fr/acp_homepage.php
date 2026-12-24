<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_HOMEPAGE_SETTINGS_EXPLAIN'			=> 'Le panneau d’accueil s’affiche sur l’accueil du forum, au-dessus de la liste des forums. Choisissez ses blocs, leur ordre et leurs textes.',
	'ACP_BRYXFR_HOMEPAGE_PANEL'						=> 'Panneau',
	'ACP_BRYXFR_HOMEPAGE_ENABLED'					=> 'Afficher le panneau sur l’accueil du forum',
	'ACP_BRYXFR_HOMEPAGE_ENABLED_EXPLAIN'			=> 'L’aperçu ci-dessous reste disponible même si le panneau est masqué.',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT'					=> 'Mise en page',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_EXPLAIN'			=> 'La bannière de bienvenue et les liens rapides occupent toujours toute la largeur. Les autres blocs peuvent s’afficher deux par ligne ; sur les petits écrans, ils passent les uns sous les autres.',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_GRID'				=> 'Blocs côte à côte',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_STACKED'			=> 'Pleine largeur, un bloc sous l’autre',
	'ACP_BRYXFR_HOMEPAGE_BLOCKS'					=> 'Blocs',
	'ACP_BRYXFR_HOMEPAGE_BLOCKS_EXPLAIN'			=> 'Les blocs s’affichent du plus petit numéro d’ordre au plus grand. Les liens rapides et le bloc À propos du forum sont masqués quand ils sont vides. Si son titre est vide, un bloc prend son titre par défaut.',
	'ACP_BRYXFR_HOMEPAGE_SHOW'						=> 'Afficher',
	'ACP_BRYXFR_HOMEPAGE_ORDER'						=> 'Ordre',
	'ACP_BRYXFR_HOMEPAGE_TITLE'						=> 'Titre',
	'ACP_BRYXFR_HOMEPAGE_TEXT'						=> 'Texte',
	'ACP_BRYXFR_HOMEPAGE_TEXT_EXPLAIN'				=> 'Vous pouvez utiliser des BBCodes, des émoticônes et des liens. Dans les textes et les titres, {SITENAME} est remplacé par le nom du forum.',
	'ACP_BRYXFR_HOMEPAGE_LINKS'						=> 'Liens',
	'ACP_BRYXFR_HOMEPAGE_LINKS_EXPLAIN'				=> 'Un lien par ligne, sous la forme : libellé | adresse. L’adresse commence par https:// ou http://, par / pour une adresse de ce site, ou par ./ pour une page du forum. 20 liens au maximum.',
	'ACP_BRYXFR_HOMEPAGE_LINKS_PLACEHOLDER'			=> 'Règlement | ./viewtopic.php?t=1',
	'ACP_BRYXFR_HOMEPAGE_LINK_INVALID'				=> 'La ligne %d des liens n’est pas sous la forme « libellé | adresse ».',
	'ACP_BRYXFR_HOMEPAGE_LINKS_TOO_MANY'			=> 'Le bloc des liens rapides accepte %d liens au maximum.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE'				=> 'Contenu',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_EXPLAIN'		=> 'Nouveaux sujets : les derniers sujets créés. Sujets actifs : les sujets qui ont reçu les dernières réponses. Messages récents : les derniers messages, un seul par sujet.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_TOPICS'		=> 'Nouveaux sujets',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_ACTIVE'		=> 'Sujets actifs',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_POSTS'			=> 'Messages récents',
	'ACP_BRYXFR_HOMEPAGE_NEWS_FORUMS'				=> 'Forums à inclure',
	'ACP_BRYXFR_HOMEPAGE_NEWS_FORUMS_EXPLAIN'		=> 'Si vous ne sélectionnez aucun forum, tous les forums sont inclus. Maintenez Ctrl (Cmd sur Mac) pour sélectionner plusieurs forums. Les permissions de lecture sont toujours respectées.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT'				=> 'Nombre d’éléments',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_EXPLAIN'		=> 'Chaque visiteur ne voit que les éléments des forums qu’il peut lire. Les forums protégés par un mot de passe et ceux exclus des flux ne sont pas pris en compte. La liste est mise à jour toutes les cinq minutes.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_INVALID'		=> 'Le nombre d’éléments doit être compris entre 1 et %d.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD'			=> 'Période',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD_EXPLAIN'	=> '31 jours au maximum : 744 heures, 31 jours ou 4 semaines. Chaque durée a son propre record, conservé pendant six semaines.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD_INVALID'	=> 'La période d’activité doit être comprise entre 1 et %d.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT'				=> 'Unité de la période',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_HOURS'		=> 'Heures',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_DAYS'		=> 'Jours',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_WEEKS'		=> 'Semaines',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE'			=> 'Position',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_EXPLAIN'	=> 'Dans le panneau, le bloc suit son numéro d’ordre. Sous les statistiques, en bas de l’accueil du forum, il s’affiche même si le panneau est masqué et n’apparaît pas dans l’aperçu.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_PANEL'		=> 'Dans le panneau',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_STATISTICS'	=> 'Sous les statistiques de l’accueil du forum',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERMISSION'		=> 'Seuls les utilisateurs qui ont la permission « Peut voir l’aperçu de l’activité sur l’accueil du forum » (onglet « Divers » des permissions des utilisateurs) voient ce bloc. Les visites ne sont enregistrées que si le bloc est affiché.',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW'					=> 'Aperçu',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_EXPLAIN'			=> 'Le panneau tel qu’il est enregistré, vu avec vos permissions.',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_MOBILE'			=> 'Mobile',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_DESKTOP'			=> 'Ordinateur',
));
