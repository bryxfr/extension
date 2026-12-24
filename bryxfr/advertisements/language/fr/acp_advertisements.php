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
	'ACP_BRYXFR_ADVERTISEMENTS_SETTINGS_EXPLAIN'	=> 'Choisissez un bloc d’annonces Google AdSense ou une image pour chaque emplacement. Les publicités ne s’affichent jamais sur les pages de connexion, dans le panneau de contrôle d’administration ni sur la version imprimable des sujets. AdSense n’est chargé qu’après l’accord du visiteur dans le message de consentement de Google, à configurer dans votre compte AdSense (Confidentialité et messages).',
	'ACP_BRYXFR_ADVERTISEMENTS_GENERAL'				=> 'Général',
	'ACP_BRYXFR_ADVERTISEMENTS_ENABLED'				=> 'Afficher les publicités',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT'				=> 'Identifiant d’éditeur AdSense',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT_EXPLAIN'		=> 'ca-pub- suivi de 16 chiffres, comme indiqué dans votre compte AdSense. Nécessaire uniquement pour les blocs d’annonces AdSense.',
	'ACP_BRYXFR_ADVERTISEMENTS_CLIENT_INVALID'		=> 'L’identifiant d’éditeur doit être ca-pub- suivi de 16 chiffres.',
	'ACP_BRYXFR_ADVERTISEMENTS_MEMBERS'				=> 'Afficher aux membres',
	'ACP_BRYXFR_ADVERTISEMENTS_MEMBERS_EXPLAIN'		=> 'Si cette option est désactivée, seuls les invités voient les publicités.',
	'ACP_BRYXFR_ADVERTISEMENTS_HIDE_GROUPS'			=> 'Masquer pour ces groupes',
	'ACP_BRYXFR_ADVERTISEMENTS_HIDE_GROUPS_EXPLAIN'	=> 'Les membres d’un groupe sélectionné ne voient jamais de publicité. Maintenez Ctrl (Cmd sur Mac) pour sélectionner plusieurs groupes.',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY'			=> 'Fréquence dans les listes de sujets',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY_EXPLAIN'	=> 'Nombre de sujets entre deux publicités, de 1 à 50.',
	'ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY_INVALID'	=> 'La fréquence dans les listes de sujets doit être comprise entre 1 et 50.',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS'				=> 'Compter les affichages et les clics des images',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_EXPLAIN'		=> 'Un affichage est compté quand la moitié de l’image est apparue à l’écran, un clic quand son lien est suivi. Seuls des totaux par emplacement sont enregistrés : aucune information sur les visiteurs n’est conservée, et les robots ne sont pas comptés.',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_TITLE'			=> 'Affichages et clics des images',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_TITLE_EXPLAIN'	=> 'Uniquement pour les publicités en image, quand le comptage est activé. Les chiffres d’AdSense se trouvent dans votre compte AdSense.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE'				=> 'Emplacement',
	'ACP_BRYXFR_ADVERTISEMENTS_VIEWS'				=> 'Affichages',
	'ACP_BRYXFR_ADVERTISEMENTS_CLICKS'				=> 'Clics',
	'ACP_BRYXFR_ADVERTISEMENTS_CTR'					=> 'Taux de clics',
	'ACP_BRYXFR_ADVERTISEMENTS_RATE'				=> '%s %%',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_RESET'			=> 'Remettre les compteurs à zéro',
	'ACP_BRYXFR_ADVERTISEMENTS_STATS_RESET_DONE'	=> 'Les compteurs ont été remis à zéro.',

	'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS_EXPLAIN'		=> 'Un test fait dans le navigateur du visiteur vérifie si vos publicités sont bloquées. Si c’est le cas, un bandeau s’affiche en haut de chaque page du forum et les emplacements bloqués sont masqués. Le forum reste entièrement utilisable. Le résultat du test n’est pas envoyé au serveur ; seule la fermeture du bandeau est conservée, pendant 7 jours, dans le navigateur.',
	'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS_NONE'			=> 'Le message ne peut pas encore s’afficher : les publicités sont désactivées, ou aucun emplacement n’en contient. Configurez-les dans l’onglet « Affichage ».',
	'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS_MESSAGE'		=> 'Message aux visiteurs',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK'					=> 'Afficher un message aux visiteurs qui bloquent la publicité',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK_EXPLAIN'			=> 'Jamais aux robots, sur les pages de connexion, ni aux membres et aux groupes qui ne voient pas les publicités. Une image hébergée par le forum est rarement bloquée : quand elle s’affiche, il n’y a pas de message.',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK_MEMBERS'			=> 'Afficher aussi aux membres',
	'ACP_BRYXFR_ADVERTISEMENTS_ADBLOCK_MEMBERS_EXPLAIN'	=> 'Si cette option est désactivée, seuls les invités voient le message.',
	'ACP_BRYXFR_ADVERTISEMENTS_MESSAGE'					=> 'Message',
	'ACP_BRYXFR_ADVERTISEMENTS_MESSAGE_EXPLAIN'			=> 'Texte simple, %d caractères au maximum. Laissez vide pour le message par défaut, dans la langue du visiteur. Un lien « Pourquoi de la publicité ? » vers la politique de confidentialité le suit.',
	'ACP_BRYXFR_ADVERTISEMENTS_MESSAGE_LONG'			=> 'Le message ne doit pas dépasser %d caractères.',
	'ACP_BRYXFR_ADVERTISEMENTS_PREVIEW'					=> 'Aperçu',
	'ACP_BRYXFR_ADVERTISEMENTS_PREVIEW_EXPLAIN'			=> 'Affiche le message enregistré en haut de l’accueil du forum, pour vous seul.',
	'ACP_BRYXFR_ADVERTISEMENTS_PREVIEW_OPEN'			=> 'Voir le message sur le forum',
	'ACP_BRYXFR_ADVERTISEMENTS_PRIVACY'					=> 'Politique de confidentialité',
	'ACP_BRYXFR_ADVERTISEMENTS_PRIVACY_SECTION'			=> 'Expliquer la publicité dans la politique de confidentialité',
	'ACP_BRYXFR_ADVERTISEMENTS_PRIVACY_SECTION_EXPLAIN'	=> 'Ajoute une partie « Publicité » en bas de la politique de confidentialité du forum, selon vos paramètres : AdSense, images, compteurs, bloqueurs. Désactivez cette option si votre politique de confidentialité en parle déjà.',

	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_TOP'			=> 'Haut de page',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_TOP_EXPLAIN'	=> 'Accueil du forum, forums et sujets.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_BOTTOM'		=> 'Bas de page',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_BOTTOM_EXPLAIN'	=> 'Accueil du forum, forums et sujets.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_POST'			=> 'Après le premier message',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_POST_EXPLAIN'	=> 'Dans les sujets, après le premier message de chaque page, s’il est suivi d’un autre message.',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_LIST'			=> 'Dans les listes de sujets',
	'ACP_BRYXFR_ADVERTISEMENTS_PLACE_LIST_EXPLAIN'	=> 'Dans les forums, entre les sujets, à la fréquence choisie ci-dessus.',

	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE'				=> 'Publicité',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_NONE'			=> 'Aucune',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_ADSENSE'		=> 'Bloc d’annonces Google AdSense',
	'ACP_BRYXFR_ADVERTISEMENTS_SOURCE_IMAGE'		=> 'Image',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT'				=> 'Identifiant du bloc d’annonces',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT_EXPLAIN'		=> 'Uniquement des chiffres : l’identifiant d’un bloc d’annonces display de votre compte AdSense.',
	'ACP_BRYXFR_ADVERTISEMENTS_UNIT_INVALID'		=> '%s : l’identifiant du bloc d’annonces ne doit contenir que des chiffres.',
	'ACP_BRYXFR_ADVERTISEMENTS_DESKTOP'				=> 'Image',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_EXPLAIN'		=> 'Fichier PNG, JPEG, GIF ou WebP de %1$s au maximum, %2$d pixels de côté au maximum. Un nouveau fichier remplace l’image affichée.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_DELETE'		=> 'Supprimer cette image',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_MISSING'		=> '%s : choisissez un fichier image.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_REFUSED'		=> '%1$s : %2$s',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_UNREADABLE'	=> 'Ce fichier n’est pas une image lisible.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_FOLDER'		=> 'Le dossier %s ne peut pas être créé ou n’est pas accessible en écriture : vérifiez ses droits sur le serveur.',
	'ACP_BRYXFR_ADVERTISEMENTS_IMAGE_POST_SIZE'		=> 'Le formulaire dépasse la taille acceptée par le serveur (post_max_size) : rien n’a été enregistré. Importez moins d’images à la fois.',
	'ACP_BRYXFR_ADVERTISEMENTS_MOBILE'				=> 'Image pour les petits écrans',
	'ACP_BRYXFR_ADVERTISEMENTS_MOBILE_EXPLAIN'		=> 'Facultatif. Remplace l’image sur les écrans de 700 pixels de large au maximum.',
	'ACP_BRYXFR_ADVERTISEMENTS_LINK'				=> 'Lien',
	'ACP_BRYXFR_ADVERTISEMENTS_LINK_INVALID'		=> '%s : le lien doit commencer par https://, http:// ou /.',
	'ACP_BRYXFR_ADVERTISEMENTS_ALT'					=> 'Description de l’image',
));
