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
	'ACP_BRYXFR_SITEMENU_MANAGE_EXPLAIN'	=> 'Les liens s’affichent dans une barre sous l’en-tête du forum. La zone de gauche accepte des liens et des sous-menus (trois niveaux au maximum) ; la zone de droite accepte des liens, des boutons et des icônes, sans sous-menu.',
	'ACP_BRYXFR_SITEMENU_EMPTY'				=> 'Aucun lien dans cette zone.',
	'ACP_BRYXFR_SITEMENU_ADD'				=> 'Ajouter un lien',
	'ACP_BRYXFR_SITEMENU_EDIT'				=> 'Modifier un lien',
	'ACP_BRYXFR_SITEMENU_ADDED'				=> 'Le lien a été ajouté.',
	'ACP_BRYXFR_SITEMENU_EDITED'			=> 'Le lien a été modifié.',
	'ACP_BRYXFR_SITEMENU_DELETED'			=> 'Le lien a été supprimé.',
	'ACP_BRYXFR_SITEMENU_DELETE_CONFIRM'	=> 'Voulez-vous vraiment supprimer le lien « %s » ?',
	'ACP_BRYXFR_SITEMENU_HAS_CHILDREN'		=> 'Ce lien a des sous-liens : déplacez-les ou supprimez-les d’abord.',
	'ACP_BRYXFR_SITEMENU_NOT_FOUND'			=> 'Ce lien n’existe pas.',
	'ACP_BRYXFR_SITEMENU_LIMIT'				=> 'Le menu ne peut pas contenir plus de %d liens.',
	'ACP_BRYXFR_SITEMENU_HIDDEN'			=> 'masqué',
	'ACP_BRYXFR_SITEMENU_HIDE'				=> 'Masquer',
	'ACP_BRYXFR_SITEMENU_SHOW'				=> 'Afficher',
	'ACP_BRYXFR_SITEMENU_NO_URL'			=> 'Titre de sous-menu',

	'ACP_BRYXFR_SITEMENU_LINK'				=> 'Lien',
	'ACP_BRYXFR_SITEMENU_LABEL'				=> 'Libellé',
	'ACP_BRYXFR_SITEMENU_URL'				=> 'Adresse',
	'ACP_BRYXFR_SITEMENU_URL_EXPLAIN'		=> 'Adresse complète commençant par http:// ou https://, ou adresse de ce site commençant par /, comme /memberlist.php. Dans la zone de gauche, laissez ce champ vide pour créer un simple titre de sous-menu.',
	'ACP_BRYXFR_SITEMENU_ICON'				=> 'Icône',
	'ACP_BRYXFR_SITEMENU_ICON_EXPLAIN'		=> 'Facultatif. Nom d’une icône Font Awesome 4, comme home, envelope ou fa-book.',
	'ACP_BRYXFR_SITEMENU_NEW_WINDOW'		=> 'Ouvrir dans un nouvel onglet',
	'ACP_BRYXFR_SITEMENU_PLACE'				=> 'Emplacement',
	'ACP_BRYXFR_SITEMENU_PARENT'			=> 'Placer dans',
	'ACP_BRYXFR_SITEMENU_PARENT_EXPLAIN'	=> 'Un lien placé dans un autre devient un élément de son sous-menu, dans la zone de gauche.',
	'ACP_BRYXFR_SITEMENU_PARENT_NONE'		=> 'Barre du menu',
	'ACP_BRYXFR_SITEMENU_ZONE'				=> 'Zone',
	'ACP_BRYXFR_SITEMENU_ZONE_EXPLAIN'		=> 'Uniquement pour les liens placés dans la barre : un sous-lien est toujours dans la zone de gauche.',
	'ACP_BRYXFR_SITEMENU_ZONE_0'			=> 'Gauche',
	'ACP_BRYXFR_SITEMENU_ZONE_1'			=> 'Droite',
	'ACP_BRYXFR_SITEMENU_STYLE'				=> 'Apparence',
	'ACP_BRYXFR_SITEMENU_STYLE_0'			=> 'Lien',
	'ACP_BRYXFR_SITEMENU_STYLE_1'			=> 'Bouton',
	'ACP_BRYXFR_SITEMENU_STYLE_2'			=> 'Icône seule',
	'ACP_BRYXFR_SITEMENU_DISPLAY'			=> 'Affichage',
	'ACP_BRYXFR_SITEMENU_VISIBLE'			=> 'Afficher le lien',
	'ACP_BRYXFR_SITEMENU_AUDIENCE'			=> 'Visible par',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_EXPLAIN'	=> 'Chaque niveau inclut les suivants : par exemple, « Modérateurs » inclut les administrateurs et les fondateurs. Masquer un lien masque aussi ses sous-liens.',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_0'		=> 'Tout le monde, invités compris',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_1'		=> 'Membres',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_2'		=> 'Modérateurs',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_3'		=> 'Administrateurs',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_4'		=> 'Fondateurs',

	'ACP_BRYXFR_SITEMENU_LABEL_INVALID'		=> 'Le libellé doit contenir entre 1 et %d caractères.',
	'ACP_BRYXFR_SITEMENU_URL_INVALID'		=> 'L’adresse doit commencer par http://, https:// ou un seul /, ne pas contenir d’espace et ne pas dépasser 255 caractères.',
	'ACP_BRYXFR_SITEMENU_URL_REQUIRED'		=> 'Un lien de la zone de droite doit avoir une adresse.',
	'ACP_BRYXFR_SITEMENU_ICON_INVALID'		=> 'Ce nom d’icône n’est pas valide.',
	'ACP_BRYXFR_SITEMENU_ICON_REQUIRED'		=> 'Un lien affiché sous forme d’icône doit avoir une icône.',
	'ACP_BRYXFR_SITEMENU_PARENT_INVALID'	=> 'Ce lien ne peut pas être placé ici : les sous-menus se trouvent dans la zone de gauche, comptent %d niveaux au maximum, et un lien ne peut pas être placé dans lui-même.',
	'ACP_BRYXFR_SITEMENU_ZONE_RIGHT'		=> 'Un lien qui a des sous-liens doit rester dans la zone de gauche.',
));
