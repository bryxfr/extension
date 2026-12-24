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
	'ACP_BRYXFR_MTK_SETTINGS'	=> 'Paramètres',

	'ACP_BRYXFR_MTK_AVATARS'						=> 'Avatars',
	'ACP_BRYXFR_MTK_AVATARS_EXPLAIN'				=> 'Les avatars importés par les membres sont ramenés à la bonne taille et affichés dans les listes de membres.',
	'ACP_BRYXFR_MTK_RESIZE'							=> 'Redimensionnement des avatars',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED'					=> 'Redimensionner les avatars importés',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_EXPLAIN'			=> 'Un avatar trop grand est réduit aux dimensions maximales du forum (Général › Paramètres des avatars) au lieu d’être refusé, et remis à l’endroit. Si cette option est désactivée, phpBB contrôle les avatars comme d’habitude et les paramètres suivants sont sans effet.',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD'			=> 'Redimensionner les avatars importés',
	'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD_EXPLAIN'	=> 'L’extension PHP GD n’est pas installée sur ce serveur : les avatars importés ne sont pas redimensionnés, même si cette option est activée.',
	'ACP_BRYXFR_MTK_RESIZE_STRIP'					=> 'Retirer les informations cachées des photos',
	'ACP_BRYXFR_MTK_RESIZE_STRIP_EXPLAIN'			=> 'Retire de chaque avatar importé les informations enregistrées par l’appareil (position GPS, modèle, date de prise de vue, commentaires), sans perte de qualité. L’image n’est réencodée, à la qualité réglée ci-dessous, que si elle devient au moins 10 % plus légère. Si cette option est désactivée, seuls les avatars trop grands ou mal orientés sont traités.',
	'ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD'				=> 'Taille maximale d’un fichier importé',
	'ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD_EXPLAIN'		=> 'En Kio, de 0 à 102 400. L’avatar est réduit avant le contrôle de la taille maximale fixée par le forum. Indiquez 0 pour appliquer cette même limite au fichier importé. La limite d’import de PHP sur le serveur s’applique toujours.',
	'ACP_BRYXFR_MTK_RESIZE_QUALITY'					=> 'Qualité des images',
	'ACP_BRYXFR_MTK_RESIZE_QUALITY_EXPLAIN'			=> 'De 50 à 100, pour les avatars JPEG modifiés. Plus la valeur est élevée, plus l’image est nette et le fichier lourd.',
	'ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS'			=> 'Nombre maximal de mégapixels',
	'ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS_EXPLAIN'	=> 'De 1 à 100. Les images plus grandes ne sont pas traitées : phpBB les refuse si elles dépassent les dimensions maximales. Baissez cette valeur si le serveur manque de mémoire.',

	'ACP_BRYXFR_MTK_THUMBNAILS'					=> 'Avatars dans les listes',
	'ACP_BRYXFR_MTK_THUMBNAILS_ENABLED'			=> 'Afficher les avatars devant les noms',
	'ACP_BRYXFR_MTK_THUMBNAILS_ENABLED_EXPLAIN'	=> 'Affiche un petit avatar rond devant chaque nom d’utilisateur dans la liste des membres et sur la page de l’équipe. Les membres sans avatar ont la première lettre de leur nom. Le paramètre « Activer les avatars » du forum et la préférence de chaque membre sont respectés.',

	'ACP_BRYXFR_MTK_BADGES'							=> 'Niveaux et badges',
	'ACP_BRYXFR_MTK_BADGES_EXPLAIN'					=> 'Les membres gagnent des points grâce à leurs messages, à leurs sujets et aux réactions qu’ils reçoivent. Les points font monter leur niveau, et les badges récompensent les membres réguliers.',
	'ACP_BRYXFR_MTK_BADGES_ENABLED'					=> 'Activer les niveaux et les badges',
	'ACP_BRYXFR_MTK_BADGES_ENABLED_EXPLAIN'			=> 'Si cette option est désactivée, les niveaux, les badges et leur page sont masqués, et les membres n’en reçoivent plus les notifications. Les points continuent d’être comptés.',
	'ACP_BRYXFR_MTK_BADGES_POST_LEVEL'				=> 'Afficher le niveau sous le nom des auteurs dans les sujets',
	'ACP_BRYXFR_MTK_BADGES_POST_LEVEL_EXPLAIN'		=> 'Le niveau est toujours visible dans les profils et sur la page des niveaux.',
	'ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS'			=> 'Points par sujet créé',
	'ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS_EXPLAIN'	=> 'En plus du point gagné avec le premier message du sujet, dans les forums qui comptent les messages.',
	'ACP_BRYXFR_MTK_BADGES_REACTION_POINTS'			=> 'Points par réaction reçue',
	'ACP_BRYXFR_MTK_BADGES_REACTION_POINTS_EXPLAIN'	=> 'Les réactions déjà reçues comptent toujours, même si les réactions sont désactivées.',

	'ACP_BRYXFR_MTK_REACTIONS'						=> 'Réactions',
	'ACP_BRYXFR_MTK_REACTIONS_EXPLAIN'				=> 'Les membres réagissent en un clic aux messages des autres.',
	'ACP_BRYXFR_MTK_REACTIONS_ENABLED'				=> 'Activer les réactions',
	'ACP_BRYXFR_MTK_REACTIONS_ENABLED_EXPLAIN'		=> 'Si cette option est désactivée, les réactions sont masquées et les membres n’en reçoivent plus les notifications. Celles qui existent déjà sont conservées et réapparaissent quand vous réactivez l’option.',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS'			=> 'Afficher les messages les plus appréciés à partir de',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS_EXPLAIN'	=> 'Nombre de messages qu’un sujet doit contenir pour afficher, sur sa première page, la liste de ses messages les plus appréciés. Indiquez 0 pour masquer cette liste.',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT'			=> 'Nombre de messages les plus appréciés',
	'ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT_EXPLAIN'	=> 'Nombre de messages affichés dans cette liste.',
	'ACP_BRYXFR_MTK_REACTIONS_RATE'					=> 'Réactions par minute',
	'ACP_BRYXFR_MTK_REACTIONS_RATE_EXPLAIN'			=> 'Nombre maximal de réactions qu’un membre peut ajouter, changer ou retirer en une minute. Indiquez 0 pour ne pas fixer de limite.',
));
