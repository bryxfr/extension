<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_ADVERTISEMENTS_SETTINGS_EXPLAIN'	=> 'Choisissez un bloc d’annonces Google AdSense ou une image pour chaque emplacement. Les publicités ne s’affichent jamais sur les pages de connexion, dans l’ACP, dans les réponses AJAX ni dans les sujets imprimés. AdSense ne se charge qu’après l’accord du visiteur dans le message de consentement de Google, réglé dans votre compte AdSense (Confidentialité et messages).',
	'ACP_BRYXFR_ADVERTISEMENTS_GENERAL'				=> 'Général',
	'ACP_BRYXFR_ADVERTISEMENTS_ENABLED'				=> 'Afficher les publicités',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT'				=> 'Identifiant d’éditeur AdSense',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT_EXPLAIN'		=> 'ca-pub- suivi de 16 chiffres, dans votre compte AdSense. Nécessaire seulement pour les blocs AdSense.',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT_INVALID'		=> 'L’identifiant d’éditeur doit être ca-pub- suivi de 16 chiffres.',
	'ACP_BRYXFR_ADVERTISEMENTS_MEMBERS'				=> 'Afficher aux membres',
	'ACP_BRYXFR_ADVERTISEMENTS_MEMBERS_EXPLAIN'		=> 'Non : seuls les invités voient les publicités.',
	'ACP_BRYXFR_ADVERTISEMENTS_HIDE_GROUPS'			=> 'Masquer pour ces groupes',
	'ACP_BRYXFR_ADVERTISEMENTS_HIDE_GROUPS_EXPLAIN'	=> 'Les membres d’un groupe sélectionné ne voient jamais de publicité. Maintenez Ctrl (Cmd sur Mac) pour sélectionner plusieurs groupes.',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY'			=> 'Fréquence dans les listes de sujets',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY_EXPLAIN'	=> 'La publicité de la liste des sujets s’affiche tous les tant de sujets (de 1 à 50).',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY_INVALID'	=> 'La fréquence dans les listes de sujets doit être comprise entre 1 et 50.',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK'				=> 'Avis aux bloqueurs de publicité',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK_EXPLAIN'		=> 'Quand AdSense est bloqué, un petit avis invite le visiteur à autoriser la publicité. Fermé, il ne revient pas avant une semaine.',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS'				=> 'Compter les affichages et les clics des images',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_EXPLAIN'		=> 'Un affichage est compté quand la moitié de l’image a été à l’écran, un clic quand son lien est suivi. Seul un nombre par emplacement augmente : rien n’est gardé sur le visiteur, les robots sont écartés.',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_TITLE'			=> 'Affichages et clics des images',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_TITLE_EXPLAIN'	=> 'Publicités image seulement, tant que le comptage est activé. AdSense garde ses propres chiffres dans votre compte AdSense.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE'				=> 'Emplacement',
	'ACP_BRYXFR_ADVERTISEMENTS_VIEWS'				=> 'Affichages',
	'ACP_BRYXFR_ADVERTISEMENTS_CLICKS'				=> 'Clics',
	'ACP_BRYXFR_ADVERTISEMENTS_CTR'					=> 'Taux de clics',
	'ACP_BRYXFR_ADVERTISEMENTS_RATE'				=> '%s %%',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_RESET'			=> 'Remettre les compteurs à zéro',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_RESET_DONE'	=> 'Les compteurs ont été remis à zéro.',

	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_TOP'			=> 'Haut de page',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_TOP_EXPLAIN'	=> 'Index, forums et sujets.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_BOTTOM'		=> 'Bas de page',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_BOTTOM_EXPLAIN'	=> 'Index, forums et sujets.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_POST'			=> 'Après le premier message',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_POST_EXPLAIN'	=> 'Sujets, après le premier message de chaque page quand un autre message suit.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_LIST'			=> 'Dans les listes de sujets',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_LIST_EXPLAIN'	=> 'Forums, entre les sujets, à la fréquence choisie.',

	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE'				=> 'Publicité',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_NONE'			=> 'Aucune',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_ADSENSE'		=> 'Bloc d’annonces Google AdSense',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_IMAGE'		=> 'Image',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT'				=> 'Identifiant du bloc AdSense',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT_EXPLAIN'		=> 'Chiffres seulement : l’identifiant d’un bloc d’annonces display de votre compte AdSense.',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT_INVALID'		=> '%s : l’identifiant du bloc AdSense ne doit contenir que des chiffres.',
	'ACP_BRYXFR_ADVERTISEMENTS_DESKTOP'				=> 'Image',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_EXPLAIN'		=> 'Fichier PNG, JPEG, GIF ou WebP de %1$s au plus, %2$d pixels par côté au plus. Un nouveau fichier remplace l’image affichée.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_DELETE'		=> 'Supprimer cette image',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_MISSING'		=> '%s : choisissez un fichier image.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_REFUSED'		=> '%1$s : %2$s',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_UNREADABLE'	=> 'Ce fichier n’est pas une image lisible.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_FOLDER'		=> 'Le dossier %s ne peut pas être créé ou écrit : vérifiez ses droits sur le serveur.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_POST_SIZE'		=> 'Le formulaire dépasse la taille acceptée par le serveur (post_max_size) : rien n’a été enregistré. Envoyez moins d’images à la fois.',
	'ACP_BRYXFR_ADVERTISEMENTS_MOBILE'				=> 'Image sur petit écran',
	'ACP_BRYXFR_ADVERTISEMENTS_MOBILE_EXPLAIN'		=> 'Facultatif : affichée à la place de l’image sur les écrans de 700 pixels de large au plus.',
	'ACP_BRYXFR_ADVERTISEMENTS_LINK'				=> 'Lien',
	'ACP_BRYXFR_ADVERTISEMENTS_LINK_INVALID'		=> '%s : le lien doit commencer par https://, http:// ou /.',
	'ACP_BRYXFR_ADVERTISEMENTS_ALT'					=> 'Description de l’image',
));
