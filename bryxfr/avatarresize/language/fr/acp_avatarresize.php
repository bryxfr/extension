<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_AVATARRESIZE'						=> 'Redimensionnement des avatars',
	'ACP_BRYXFR_AVATARRESIZE_ENABLED'				=> 'Redimensionner les avatars envoyés',
	'ACP_BRYXFR_AVATARRESIZE_ENABLED_EXPLAIN'		=> 'Réduire un avatar trop grand aux dimensions maximales ci-dessus au lieu de le refuser, et le redresser. Désactivé, phpBB contrôle les avatars comme d’habitude et les réglages suivants sont sans effet.',
	'ACP_BRYXFR_AVATARRESIZE_ENABLED_NO_GD'			=> 'Redimensionner les avatars envoyés',
	'ACP_BRYXFR_AVATARRESIZE_ENABLED_NO_GD_EXPLAIN'	=> 'L’extension GD de PHP manque sur ce serveur : les avatars envoyés ne sont pas redimensionnés, quel que soit ce réglage.',
	'ACP_BRYXFR_AVATARRESIZE_STRIP'					=> 'Retirer les informations des photos',
	'ACP_BRYXFR_AVATARRESIZE_STRIP_EXPLAIN'			=> 'Retirer de chaque avatar envoyé les informations enregistrées dans les photos (position GPS, appareil, date de prise de vue, commentaires) sans le réencoder, donc sans perte de qualité. Désactivé, seuls les avatars trop grands ou mal orientés sont traités.',
	'ACP_BRYXFR_AVATARRESIZE_MAX_UPLOAD'			=> 'Plus grande photo acceptée',
	'ACP_BRYXFR_AVATARRESIZE_MAX_UPLOAD_EXPLAIN'	=> 'Plus gros fichier accepté à l’envoi d’un avatar, en Kio (0 à 102 400). Il est réduit avant le contrôle de la taille maximale des avatars du forum. 0 garde la limite du forum pour le fichier envoyé. La limite d’envoi de PHP du serveur s’applique toujours.',
	'ACP_BRYXFR_AVATARRESIZE_QUALITY'				=> 'Qualité des images',
	'ACP_BRYXFR_AVATARRESIZE_QUALITY_EXPLAIN'		=> 'Qualité des avatars JPEG et WebP réécrits (50 à 100). Plus elle est élevée, plus l’image est nette et lourde.',
	'ACP_BRYXFR_AVATARRESIZE_MAX_MEGAPIXELS'			=> 'Plus grande image traitée',
	'ACP_BRYXFR_AVATARRESIZE_MAX_MEGAPIXELS_EXPLAIN'	=> 'En mégapixels (1 à 100). Les images plus grandes restent telles qu’envoyées : phpBB les refuse si elles dépassent les dimensions maximales. Baissez cette valeur si le serveur manque de mémoire.',

	'ACP_BRYXFR_AVATARRESIZE_LISTS'					=> 'Avatars dans les listes',
	'ACP_BRYXFR_AVATARRESIZE_THUMBNAILS'			=> 'Afficher les avatars devant les noms',
	'ACP_BRYXFR_AVATARRESIZE_THUMBNAILS_EXPLAIN'	=> 'Afficher un petit avatar rond devant chaque nom d’utilisateur dans la liste des membres et sur la page de l’équipe. Un membre sans avatar reçoit la première lettre de son nom. Le réglage « Activer les avatars » du forum et la préférence de chaque membre s’appliquent toujours.',
));
