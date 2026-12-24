<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_SITEMENU_MANAGE_EXPLAIN'	=> 'Composez la barre affichée sous l’en-tête du forum : pages du forum, autres adresses, sous-menus et séparateurs, sur trois niveaux au maximum. Sur petit écran, la zone de gauche se replie dans un bouton « Menu » et la zone de droite reste visible. Une page dont le lien est masqué reste accessible par son adresse.',
	'ACP_BRYXFR_SITEMENU_LINKS'				=> 'Liens',
	'ACP_BRYXFR_SITEMENU_LOOK'				=> 'Apparence',

	'ACP_BRYXFR_SITEMENU_EMPTY'				=> 'Le menu est vide : il ne s’affiche pas sur le forum. Ajoutez un premier lien, ou les pages du forum en une fois.',
	'ACP_BRYXFR_SITEMENU_ADD'				=> 'Ajouter un lien',
	'ACP_BRYXFR_SITEMENU_ADD_SUB'			=> 'Ajouter un sous-lien',
	'ACP_BRYXFR_SITEMENU_EDIT'				=> 'Modifier un lien',
	'ACP_BRYXFR_SITEMENU_SAVED'				=> 'Le menu du forum a été enregistré.',
	'ACP_BRYXFR_SITEMENU_DELETE_CONFIRM'	=> 'Voulez-vous vraiment supprimer le lien « %s » ?',
	'ACP_BRYXFR_SITEMENU_DELETE_ALL'		=> 'Voulez-vous vraiment supprimer le lien « %2$s » et ses sous-liens (%1$d) ?',
	'ACP_BRYXFR_SITEMENU_NOT_FOUND'			=> 'Ce lien n’existe pas.',
	'ACP_BRYXFR_SITEMENU_LIMIT'				=> 'Le menu ne peut pas contenir plus de %d liens.',
	'ACP_BRYXFR_SITEMENU_STATE'				=> 'État',
	'ACP_BRYXFR_SITEMENU_SHOWN'				=> 'Affiché',
	'ACP_BRYXFR_SITEMENU_HIDDEN'			=> 'Masqué',
	'ACP_BRYXFR_SITEMENU_HIDE'				=> 'Masquer',
	'ACP_BRYXFR_SITEMENU_SHOW'				=> 'Afficher',

	'ACP_BRYXFR_SITEMENU_FULL'				=> 'Ajouter les pages du forum',
	'ACP_BRYXFR_SITEMENU_FULL_EXPLAIN'		=> 'Accueil, communauté, contact et espace membre, en une fois',
	'ACP_BRYXFR_SITEMENU_FULL_CONFIRM'		=> 'Voulez-vous vraiment ajouter les pages du forum au menu ? L’accueil, la communauté, le contact et l’espace membre s’ajoutent à la suite de vos liens. Les pages déjà ajoutées avec le type « Page du forum » ne sont pas répétées. Vous pourrez ensuite modifier, déplacer ou supprimer chaque lien.',
	'ACP_BRYXFR_SITEMENU_FULL_COMMUNITY'	=> 'Communauté',
	'ACP_BRYXFR_SITEMENU_FULL_ACCOUNT'		=> 'Espace membre',

	'ACP_BRYXFR_SITEMENU_LINK'				=> 'Lien',
	'ACP_BRYXFR_SITEMENU_TYPE'				=> 'Type de lien',
	'ACP_BRYXFR_SITEMENU_TYPE_EXPLAIN'		=> 'Pour une page du forum, phpBB donne l’adresse et le libellé, dans la langue du visiteur. Le lien ne s’affiche que si le visiteur peut ouvrir la page.',
	'ACP_BRYXFR_SITEMENU_TYPE_ADDRESS'		=> 'Adresse',
	'ACP_BRYXFR_SITEMENU_TYPE_PAGE'			=> 'Page du forum',
	'ACP_BRYXFR_SITEMENU_TYPE_TITLE'		=> 'Titre de sous-menu',
	'ACP_BRYXFR_SITEMENU_TYPE_SEPARATOR'	=> 'Séparateur',
	'ACP_BRYXFR_SITEMENU_PAGE'				=> 'Page',
	'ACP_BRYXFR_SITEMENU_PAGE_EXPLAIN'		=> 'La connexion et l’inscription s’affichent pour les invités, les pages du compte pour les membres connectés, et les panneaux de contrôle pour les membres qui y ont accès. La page Accueil mène au site principal : elle ne s’affiche que si son adresse est indiquée dans Général › Paramètres du forum.',
	'ACP_BRYXFR_SITEMENU_PAGES_BOARD'		=> 'Forum',
	'ACP_BRYXFR_SITEMENU_PAGES_SEARCH'		=> 'Recherche',
	'ACP_BRYXFR_SITEMENU_PAGES_COMMUNITY'	=> 'Communauté',
	'ACP_BRYXFR_SITEMENU_PAGES_ACCOUNT'		=> 'Compte',
	'ACP_BRYXFR_SITEMENU_LABEL'				=> 'Libellé',
	'ACP_BRYXFR_SITEMENU_LABEL_EXPLAIN'		=> 'Facultatif pour une page du forum, et pour un séparateur, dont il est le titre.',
	'ACP_BRYXFR_SITEMENU_URL'				=> 'Adresse',
	'ACP_BRYXFR_SITEMENU_URL_EXPLAIN'		=> 'Adresse complète commençant par http:// ou https://, ou adresse de ce site commençant par /, comme /app.php/badges.',
	'ACP_BRYXFR_SITEMENU_ICON'				=> 'Icône',
	'ACP_BRYXFR_SITEMENU_ICON_EXPLAIN'		=> 'Facultatif. Choisissez une icône Font Awesome 7 dans la liste, ou saisissez son nom (house), ses classes (fa-solid fa-house) ou le code copié de fontawesome.com. Les noms de Font Awesome 4 (home, star-o) sont convertis.',
	'ACP_BRYXFR_SITEMENU_ICON_LIST'			=> 'Voir toutes les icônes gratuites',
	'ACP_BRYXFR_SITEMENU_NEW_WINDOW'		=> 'Ouvrir dans un nouvel onglet',
	'ACP_BRYXFR_SITEMENU_PLACE'				=> 'Emplacement',
	'ACP_BRYXFR_SITEMENU_PARENT'			=> 'Placer dans',
	'ACP_BRYXFR_SITEMENU_PARENT_EXPLAIN'	=> 'Un lien placé dans un autre devient un élément de son sous-menu. Un séparateur se place toujours dans un sous-menu.',
	'ACP_BRYXFR_SITEMENU_PARENT_NONE'		=> 'Barre du menu',
	'ACP_BRYXFR_SITEMENU_ZONE'				=> 'Zone',
	'ACP_BRYXFR_SITEMENU_ZONE_EXPLAIN'		=> 'Uniquement pour les liens placés dans la barre : un sous-lien reste dans la zone du lien qui le contient.',
	'ACP_BRYXFR_SITEMENU_ZONE_0'			=> 'Gauche',
	'ACP_BRYXFR_SITEMENU_ZONE_1'			=> 'Droite',
	'ACP_BRYXFR_SITEMENU_STYLE'				=> 'Apparence',
	'ACP_BRYXFR_SITEMENU_STYLE_EXPLAIN'		=> 'Uniquement pour les liens placés dans la barre : dans un sous-menu, un lien garde toujours son libellé. Sur téléphone, un bouton ou un titre de sous-menu de la zone de droite est réduit à son icône, s’il en a une.',
	'ACP_BRYXFR_SITEMENU_STYLE_0'			=> 'Lien',
	'ACP_BRYXFR_SITEMENU_STYLE_1'			=> 'Bouton',
	'ACP_BRYXFR_SITEMENU_STYLE_2'			=> 'Icône seule',
	'ACP_BRYXFR_SITEMENU_STYLE_3'			=> 'Séparateur',
	'ACP_BRYXFR_SITEMENU_DISPLAY'			=> 'Affichage',
	'ACP_BRYXFR_SITEMENU_VISIBLE'			=> 'Afficher le lien',
	'ACP_BRYXFR_SITEMENU_AUDIENCE'			=> 'Visible par',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_EXPLAIN'	=> 'Chaque niveau inclut les suivants : par exemple, « Modérateurs » inclut les administrateurs et les fondateurs. « Invités uniquement » n’inclut personne d’autre. Masquer un lien masque aussi ses sous-liens.',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_0'		=> 'Tout le monde, invités compris',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_1'		=> 'Membres',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_2'		=> 'Modérateurs',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_3'		=> 'Administrateurs',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_4'		=> 'Fondateurs',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_5'		=> 'Invités uniquement',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_PAGE'		=> 'Qui peut ouvrir la page',

	'ACP_BRYXFR_SITEMENU_LABEL_INVALID'		=> 'Le libellé doit contenir entre 1 et %d caractères. Un émoji peut en prendre 9.',
	'ACP_BRYXFR_SITEMENU_URL_INVALID'		=> 'L’adresse doit commencer par http://, https:// ou un seul /, ne pas contenir d’espace et ne pas dépasser 255 caractères. Pour un lien sans adresse, choisissez le type « Titre de sous-menu ».',
	'ACP_BRYXFR_SITEMENU_PAGE_INVALID'		=> 'Choisissez une page du forum dans la liste.',
	'ACP_BRYXFR_SITEMENU_SEPARATOR_INVALID'	=> 'Un séparateur doit être placé dans un sous-menu et ne peut pas avoir de sous-liens.',
	'ACP_BRYXFR_SITEMENU_ICON_INVALID'		=> 'Cette icône ne fait pas partie des icônes gratuites de Font Awesome 7.',
	'ACP_BRYXFR_SITEMENU_ICON_REQUIRED'		=> 'Un lien affiché sous forme d’icône doit avoir une icône.',
	'ACP_BRYXFR_SITEMENU_PARENT_INVALID'	=> 'Ce lien ne peut pas être placé ici : le menu compte %d niveaux au maximum, et un lien ne peut être placé ni dans lui-même ni dans un séparateur.',

	'ACP_BRYXFR_SITEMENU_LOOK_EXPLAIN'		=> 'Présentation de la barre sur le forum. Les couleurs suivent l’Éditeur de thèmes du forum et le mode nuit.',
	'ACP_BRYXFR_SITEMENU_DARK'				=> 'Barre sombre',
	'ACP_BRYXFR_SITEMENU_DARK_EXPLAIN'		=> 'Le fond est presque noir, quel que soit le thème. Si cette option est désactivée, la barre prend la couleur des catégories du forum.',
	'ACP_BRYXFR_SITEMENU_UPPERCASE'			=> 'Libellés en capitales',
	'ACP_BRYXFR_SITEMENU_UPPERCASE_EXPLAIN'	=> 'Uniquement dans la barre : les libellés des sous-menus ne changent pas.',
	'ACP_BRYXFR_SITEMENU_NAME'				=> 'Nom du forum au début de la barre',
	'ACP_BRYXFR_SITEMENU_NAME_EXPLAIN'		=> 'Le nom mène à l’accueil du forum. Cette option est utile si votre en-tête ne montre pas le nom du forum.',
));
