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
	'ACP_BRYXFR_HOMEPAGE_SETTINGS_EXPLAIN'			=> 'Le panneau d’accueil s’affiche au-dessus des forums de l’index. Choisissez ses blocs, leur ordre et leurs textes.',
	'ACP_BRYXFR_HOMEPAGE_PANEL'						=> 'Panneau',
	'ACP_BRYXFR_HOMEPAGE_ENABLED'					=> 'Afficher le panneau sur l’index du forum',
	'ACP_BRYXFR_HOMEPAGE_ENABLED_EXPLAIN'			=> 'L’aperçu ci-dessous reste disponible quand le panneau est masqué.',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT'					=> 'Mise en page',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_EXPLAIN'			=> 'La bannière de bienvenue et les liens rapides occupent toujours toute la largeur. Côte à côte, les autres blocs sont rangés deux par ligne et passent l’un sous l’autre sur les petits écrans.',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_GRID'				=> 'Blocs côte à côte',
	'ACP_BRYXFR_HOMEPAGE_LAYOUT_STACKED'			=> 'Pleine largeur, un bloc sous l’autre',
	'ACP_BRYXFR_HOMEPAGE_BLOCKS'					=> 'Blocs',
	'ACP_BRYXFR_HOMEPAGE_BLOCKS_EXPLAIN'			=> 'Les blocs s’affichent par ordre croissant. Un bloc sans contenu n’est pas affiché. Un titre vide affiche le titre par défaut.',
	'ACP_BRYXFR_HOMEPAGE_SHOW'						=> 'Afficher',
	'ACP_BRYXFR_HOMEPAGE_ORDER'						=> 'Ordre',
	'ACP_BRYXFR_HOMEPAGE_TITLE'						=> 'Titre',
	'ACP_BRYXFR_HOMEPAGE_TEXT'						=> 'Texte',
	'ACP_BRYXFR_HOMEPAGE_TEXT_EXPLAIN'				=> 'BBCode, émoticônes et liens autorisés. {SITENAME} est remplacé par le nom du forum, dans les textes et dans les titres.',
	'ACP_BRYXFR_HOMEPAGE_LINKS'						=> 'Liens',
	'ACP_BRYXFR_HOMEPAGE_LINKS_EXPLAIN'				=> 'Un lien par ligne : libellé | adresse. L’adresse commence par https:// ou http://, par / pour une adresse de ce site, ou par ./ pour une page du forum. 20 liens au plus.',
	'ACP_BRYXFR_HOMEPAGE_LINKS_PLACEHOLDER'			=> 'Règlement | ./viewtopic.php?t=1',
	'ACP_BRYXFR_HOMEPAGE_LINK_INVALID'				=> 'La ligne %d des liens n’est pas de la forme libellé | adresse.',
	'ACP_BRYXFR_HOMEPAGE_LINKS_TOO_MANY'			=> 'Le bloc des liens accepte %d liens au plus.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE'				=> 'Contenu',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_EXPLAIN'		=> 'Nouveaux sujets : les derniers sujets créés ; sujets actifs : les sujets aux réponses les plus récentes ; messages récents : les derniers messages, un par sujet.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_TOPICS'		=> 'Nouveaux sujets',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_ACTIVE'		=> 'Sujets actifs',
	'ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_POSTS'			=> 'Messages récents',
	'ACP_BRYXFR_HOMEPAGE_NEWS_FORUMS'				=> 'Forums à inclure',
	'ACP_BRYXFR_HOMEPAGE_NEWS_FORUMS_EXPLAIN'		=> 'Maintenez Ctrl (Cmd sur macOS) pour choisir plusieurs forums. Sans forum choisi, tous les forums sont inclus. Les droits de lecture s’appliquent toujours.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT'				=> 'Nombre d’éléments',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_EXPLAIN'		=> 'Pris dans les forums que chaque visiteur peut lire, sauf les forums protégés par un mot de passe et ceux exclus des flux. La liste est renouvelée toutes les cinq minutes.',
	'ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_INVALID'		=> 'Le nombre d’éléments doit être compris entre 1 et %d.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD'			=> 'Période',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD_EXPLAIN'	=> 'De 1 à 744, 31 jours au plus en tout. Chaque durée de période garde son propre record, pendant six semaines.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERIOD_INVALID'	=> 'La période de l’activité doit être comprise entre 1 et %d.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT'				=> 'Unité de la période',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_HOURS'		=> 'Heures',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_DAYS'		=> 'Jours',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_UNIT_WEEKS'		=> 'Semaines',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE'			=> 'Position',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_EXPLAIN'	=> 'Dans le panneau, le bloc suit son ordre. Sous les statistiques, en bas de l’index, il s’affiche aussi quand le panneau est masqué, et il ne fait pas partie de l’aperçu.',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_PANEL'		=> 'Dans le panneau',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PLACE_STATISTICS'	=> 'Sous les statistiques de l’index',
	'ACP_BRYXFR_HOMEPAGE_ACTIVITY_PERMISSION'		=> 'Seuls les utilisateurs qui ont la permission « Peut voir l’aperçu de l’activité sur l’index du forum » (onglet Divers des permissions utilisateur) voient ce bloc. Les visites ne sont enregistrées que lorsque le bloc est activé.',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW'					=> 'Aperçu',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_EXPLAIN'			=> 'Panneau tel qu’enregistré, avec vos permissions.',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_MOBILE'			=> 'Mobile',
	'ACP_BRYXFR_HOMEPAGE_PREVIEW_DESKTOP'			=> 'Ordinateur',
));
