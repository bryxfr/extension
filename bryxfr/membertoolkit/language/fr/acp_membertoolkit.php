<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_MTK_SETTINGS'	=> 'Réglages',

	'ACP_BRYXFR_MTK_AVATARS'						=> 'Avatars',
	'ACP_BRYXFR_MTK_AVATARS_EXPLAIN'				=> 'Les avatars envoyés par les membres sont ramenés à la bonne taille et affichés dans les listes de membres.',
	'ACP_BRYXFR_MTK_RESIZE'							=> 'Redimensionnement des avatars',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED'					=> 'Redimensionner les avatars envoyés',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_EXPLAIN'			=> 'Réduire un avatar trop grand aux dimensions maximales du forum (Général › Paramètres des avatars) au lieu de le refuser, et le redresser. Désactivé, phpBB contrôle les avatars comme d’habitude et les réglages suivants sont sans effet.',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD'			=> 'Redimensionner les avatars envoyés',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD_EXPLAIN'	=> 'L’extension GD de PHP manque sur ce serveur : les avatars envoyés ne sont pas redimensionnés, quel que soit ce réglage.',
	'ACP_BRYXFR_MTK_RESIZE_STRIP'					=> 'Retirer les informations des photos',
	'ACP_BRYXFR_MTK_RESIZE_STRIP_EXPLAIN'			=> 'Retirer de chaque avatar envoyé les informations enregistrées dans les photos (position GPS, appareil, date de prise de vue, commentaires) sans le réencoder, donc sans perte de qualité. Désactivé, seuls les avatars trop grands ou mal orientés sont traités.',
	'ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD'				=> 'Plus grande photo acceptée',
	'ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD_EXPLAIN'		=> 'Plus gros fichier accepté à l’envoi d’un avatar, en Kio (0 à 102 400). Il est réduit avant le contrôle de la taille maximale des avatars du forum. 0 garde la limite du forum pour le fichier envoyé. La limite d’envoi de PHP du serveur s’applique toujours.',
	'ACP_BRYXFR_MTK_RESIZE_QUALITY'					=> 'Qualité des images',
	'ACP_BRYXFR_MTK_RESIZE_QUALITY_EXPLAIN'			=> 'Qualité des avatars JPEG et WebP réécrits (50 à 100). Plus elle est élevée, plus l’image est nette et lourde.',
	'ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS'			=> 'Plus grande image traitée',
	'ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS_EXPLAIN'	=> 'En mégapixels (1 à 100). Les images plus grandes restent telles qu’envoyées : phpBB les refuse si elles dépassent les dimensions maximales. Baissez cette valeur si le serveur manque de mémoire.',

	'ACP_BRYXFR_MTK_THUMBNAILS'					=> 'Avatars dans les listes',
	'ACP_BRYXFR_MTK_THUMBNAILS_ENABLED'			=> 'Afficher les avatars devant les noms',
	'ACP_BRYXFR_MTK_THUMBNAILS_ENABLED_EXPLAIN'	=> 'Afficher un petit avatar rond devant chaque nom d’utilisateur dans la liste des membres et sur la page de l’équipe. Un membre sans avatar reçoit la première lettre de son nom. Le réglage « Activer les avatars » du forum et la préférence de chaque membre s’appliquent toujours.',

	'ACP_BRYXFR_MTK_BADGES'							=> 'Niveaux et badges',
	'ACP_BRYXFR_MTK_BADGES_EXPLAIN'					=> 'Les membres gagnent des points avec leurs messages, leurs sujets et les réactions reçues. Les points donnent des niveaux, et des badges récompensent les membres réguliers.',
	'ACP_BRYXFR_MTK_BADGES_ENABLED'					=> 'Niveaux et badges',
	'ACP_BRYXFR_MTK_BADGES_ENABLED_EXPLAIN'			=> 'Non masque les niveaux, les badges et leur page, et arrête leurs notifications. Les points restent comptés.',
	'ACP_BRYXFR_MTK_BADGES_POST_LEVEL'				=> 'Afficher le niveau sous les messages',
	'ACP_BRYXFR_MTK_BADGES_POST_LEVEL_EXPLAIN'		=> 'Le niveau reste toujours affiché dans les profils et sur la page des niveaux.',
	'ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS'			=> 'Points par sujet lancé',
	'ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS_EXPLAIN'	=> 'S’ajoutent au point gagné par le premier message du sujet.',
	'ACP_BRYXFR_MTK_BADGES_REACTION_POINTS'			=> 'Points par réaction reçue',
	'ACP_BRYXFR_MTK_BADGES_REACTION_POINTS_EXPLAIN'	=> 'Les réactions déjà reçues comptent toujours quand les réactions sont désactivées.',

	'ACP_BRYXFR_MTK_REACTIONS'						=> 'Réactions',
	'ACP_BRYXFR_MTK_REACTIONS_EXPLAIN'				=> 'Les membres réagissent en un clic aux messages des autres.',
	'ACP_BRYXFR_MTK_REACTIONS_ENABLED'				=> 'Réactions aux messages',
	'ACP_BRYXFR_MTK_REACTIONS_ENABLED_EXPLAIN'		=> 'Non masque les réactions et arrête leurs notifications. Celles déjà données sont gardées et réapparaissent en remettant Oui.',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS'			=> 'Messages les plus appréciés à partir de',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS_EXPLAIN'	=> 'Nombre de messages à partir duquel un sujet affiche ses messages les plus appréciés sur sa première page. 0 masque la liste.',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT'			=> 'Nombre de messages les plus appréciés',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT_EXPLAIN'	=> 'Nombre de messages dans la liste.',
	'ACP_BRYXFR_MTK_REACTIONS_RATE'					=> 'Réactions par minute',
	'ACP_BRYXFR_MTK_REACTIONS_RATE_EXPLAIN'			=> 'Nombre maximal de réactions qu’un membre peut ajouter, changer ou retirer en une minute. 0 supprime la limite.',
));
