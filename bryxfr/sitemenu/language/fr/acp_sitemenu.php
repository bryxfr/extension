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
	'ACP_BRYXFR_SITEMENU_MANAGE_EXPLAIN'	=> 'Liens affichés dans une barre sous l’en-tête du forum. La zone de gauche reçoit les liens et les sous-menus (trois niveaux au plus) ; la zone de droite reçoit des liens, boutons et icônes, sans sous-menu.',
	'ACP_BRYXFR_SITEMENU_EMPTY'				=> 'Aucun lien dans cette zone.',
	'ACP_BRYXFR_SITEMENU_ADD'				=> 'Ajouter un lien',
	'ACP_BRYXFR_SITEMENU_EDIT'				=> 'Modifier un lien',
	'ACP_BRYXFR_SITEMENU_ADDED'				=> 'Le lien a été ajouté.',
	'ACP_BRYXFR_SITEMENU_EDITED'			=> 'Le lien a été modifié.',
	'ACP_BRYXFR_SITEMENU_DELETED'			=> 'Le lien a été supprimé.',
	'ACP_BRYXFR_SITEMENU_DELETE_CONFIRM'	=> 'Supprimer le lien « %s » ?',
	'ACP_BRYXFR_SITEMENU_HAS_CHILDREN'		=> 'Ce lien a des sous-liens : déplacez-les ou supprimez-les d’abord.',
	'ACP_BRYXFR_SITEMENU_NOT_FOUND'			=> 'Ce lien n’existe pas.',
	'ACP_BRYXFR_SITEMENU_LIMIT'				=> 'Le menu compte %d liens au plus.',
	'ACP_BRYXFR_SITEMENU_HIDDEN'			=> 'masqué',
	'ACP_BRYXFR_SITEMENU_HIDE'				=> 'Masquer',
	'ACP_BRYXFR_SITEMENU_SHOW'				=> 'Afficher',
	'ACP_BRYXFR_SITEMENU_NO_URL'			=> 'Titre de sous-menu',

	'ACP_BRYXFR_SITEMENU_LINK'				=> 'Lien',
	'ACP_BRYXFR_SITEMENU_LABEL'				=> 'Libellé',
	'ACP_BRYXFR_SITEMENU_URL'				=> 'Adresse',
	'ACP_BRYXFR_SITEMENU_URL_EXPLAIN'		=> 'Adresse complète commençant par http:// ou https://, ou chemin du site commençant par /, comme /memberlist.php. Laissé vide, un lien de la zone de gauche n’est que le titre de son sous-menu.',
	'ACP_BRYXFR_SITEMENU_ICON'				=> 'Icône',
	'ACP_BRYXFR_SITEMENU_ICON_EXPLAIN'		=> 'Facultative. Nom d’une icône Font Awesome 4, comme home, envelope ou fa-book.',
	'ACP_BRYXFR_SITEMENU_NEW_WINDOW'		=> 'Ouvrir dans un nouvel onglet',
	'ACP_BRYXFR_SITEMENU_PLACE'				=> 'Emplacement',
	'ACP_BRYXFR_SITEMENU_PARENT'			=> 'Dans',
	'ACP_BRYXFR_SITEMENU_PARENT_EXPLAIN'	=> 'Un lien placé dans un autre fait partie de son sous-menu, dans la zone de gauche.',
	'ACP_BRYXFR_SITEMENU_PARENT_NONE'		=> 'Barre du menu',
	'ACP_BRYXFR_SITEMENU_ZONE'				=> 'Zone',
	'ACP_BRYXFR_SITEMENU_ZONE_EXPLAIN'		=> 'Seulement pour un lien de la barre : un sous-lien reste dans la zone de gauche.',
	'ACP_BRYXFR_SITEMENU_ZONE_0'			=> 'Gauche',
	'ACP_BRYXFR_SITEMENU_ZONE_1'			=> 'Droite',
	'ACP_BRYXFR_SITEMENU_STYLE'				=> 'Affiché en',
	'ACP_BRYXFR_SITEMENU_STYLE_0'			=> 'Lien',
	'ACP_BRYXFR_SITEMENU_STYLE_1'			=> 'Bouton',
	'ACP_BRYXFR_SITEMENU_STYLE_2'			=> 'Icône seule',
	'ACP_BRYXFR_SITEMENU_DISPLAY'			=> 'Affichage',
	'ACP_BRYXFR_SITEMENU_VISIBLE'			=> 'Affiché',
	'ACP_BRYXFR_SITEMENU_AUDIENCE'			=> 'Vu par',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_EXPLAIN'	=> 'Chaque niveau comprend les suivants. Un lien masqué masque ses sous-liens.',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_0'		=> 'Tout le monde, invités compris',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_1'		=> 'Membres',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_2'		=> 'Modérateurs',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_3'		=> 'Administrateurs',
	'ACP_BRYXFR_SITEMENU_AUDIENCE_4'		=> 'Fondateurs',

	'ACP_BRYXFR_SITEMENU_LABEL_INVALID'		=> 'Le libellé doit compter de 1 à %d caractères.',
	'ACP_BRYXFR_SITEMENU_URL_INVALID'		=> 'L’adresse doit commencer par http://, https:// ou un seul /, sans espace, et compter 255 caractères au plus.',
	'ACP_BRYXFR_SITEMENU_URL_REQUIRED'		=> 'Un lien de la zone de droite a besoin d’une adresse.',
	'ACP_BRYXFR_SITEMENU_ICON_INVALID'		=> 'Ce nom d’icône ne peut pas être utilisé.',
	'ACP_BRYXFR_SITEMENU_ICON_REQUIRED'		=> 'Un lien affiché en icône seule a besoin d’une icône.',
	'ACP_BRYXFR_SITEMENU_PARENT_INVALID'	=> 'Ce lien ne peut pas aller là : les sous-menus sont dans la zone de gauche et comptent %d niveaux au plus, et un lien ne peut pas aller dans lui-même.',
	'ACP_BRYXFR_SITEMENU_ZONE_RIGHT'		=> 'Un lien qui a des sous-liens reste dans la zone de gauche.',
));
