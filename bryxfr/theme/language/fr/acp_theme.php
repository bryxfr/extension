<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_THEME_MANAGE_EXPLAIN'	=> 'Un thème personnalise prosilver et les styles qui en dérivent, sans modifier aucun fichier du style. Un seul thème est en service ; le thème principal ne peut pas être supprimé.',
	'ACP_BRYXFR_THEME_MANAGE_FOUNDERS'	=> 'Seuls les fondateurs peuvent créer, renommer, dupliquer, mettre en service ou supprimer des thèmes.',
	'ACP_BRYXFR_THEME_FOUNDERS_ONLY'	=> 'Seuls les fondateurs peuvent faire cela.',
	'ACP_BRYXFR_THEME_NOT_FOUND'		=> 'Ce thème n’existe pas.',
	'ACP_BRYXFR_THEME_NAME'				=> 'Nom',
	'ACP_BRYXFR_THEME_STATE'			=> 'État',
	'ACP_BRYXFR_THEME_PUBLISHED_ON'		=> 'Dernière publication',
	'ACP_BRYXFR_THEME_MAIN'				=> 'thème principal',
	'ACP_BRYXFR_THEME_IN_USE'			=> 'En service',
	'ACP_BRYXFR_THEME_NOT_IN_USE'		=> 'Pas en service',
	'ACP_BRYXFR_THEME_DRAFT'			=> 'Brouillon en attente',
	'ACP_BRYXFR_THEME_USE'				=> 'Utiliser',
	'ACP_BRYXFR_THEME_DUPLICATE'		=> 'Dupliquer',
	'ACP_BRYXFR_THEME_RENAME'			=> 'Renommer',
	'ACP_BRYXFR_THEME_CREATE'			=> 'Créer un thème',
	'ACP_BRYXFR_THEME_SOURCE'			=> 'Partir de',
	'ACP_BRYXFR_THEME_SOURCE_EXPLAIN'	=> 'prosilver tel quel, ou une copie des réglages publiés d’un thème.',
	'ACP_BRYXFR_THEME_SOURCE_PROSILVER'	=> 'prosilver',
	'ACP_BRYXFR_THEME_COPY_OF'			=> '%s (copie)',
	'ACP_BRYXFR_THEME_NAME_INVALID'		=> 'Le nom doit compter de 1 à %d caractères.',
	'ACP_BRYXFR_THEME_NAME_TAKEN'		=> 'Un autre thème porte déjà ce nom.',
	'ACP_BRYXFR_THEME_CREATED'			=> 'Le thème a été créé.',
	'ACP_BRYXFR_THEME_RENAMED'			=> 'Le thème a été renommé.',
	'ACP_BRYXFR_THEME_USED'				=> 'Le thème est maintenant en service.',
	'ACP_BRYXFR_THEME_DELETED'			=> 'Le thème a été supprimé.',
	'ACP_BRYXFR_THEME_DELETE_CONFIRM'	=> 'Supprimer le thème « %s » et les images qu’il est seul à utiliser ?',
	'ACP_BRYXFR_THEME_DELETE_REFUSED'	=> 'Le thème principal et le thème en service ne peuvent pas être supprimés.',

	'ACP_BRYXFR_THEME_EDIT'				=> 'Modifier un thème',
	'ACP_BRYXFR_THEME_EDITING'			=> 'Thème « %s »',
	'ACP_BRYXFR_THEME_EDIT_EXPLAIN'		=> 'Les changements sont gardés dans un brouillon. L’aperçu montre le brouillon sur le forum à vous seul ; Publier remplace le thème par le brouillon.',
	'ACP_BRYXFR_THEME_HAS_DRAFT'		=> 'Brouillon en attente, modifié en dernier par %s',
	'ACP_BRYXFR_THEME_NO_DRAFT'			=> 'Pas de brouillon : le formulaire montre le thème publié',
	'ACP_BRYXFR_THEME_PREVIEW_ON'		=> 'Vous voyez ce brouillon sur le forum.',
	'ACP_BRYXFR_THEME_OPEN_BOARD'		=> 'Ouvrir le forum',
	'ACP_BRYXFR_THEME_DRAFT_SAVED'		=> 'Le brouillon a été enregistré.',
	'ACP_BRYXFR_THEME_PUBLISHED'		=> 'Le brouillon a été publié.',
	'ACP_BRYXFR_THEME_DISCARDED'		=> 'Le brouillon a été abandonné.',
	'ACP_BRYXFR_THEME_SAVE_DRAFT'		=> 'Enregistrer le brouillon',
	'ACP_BRYXFR_THEME_PREVIEW'			=> 'Aperçu sur le forum',
	'ACP_BRYXFR_THEME_STOP_PREVIEW'		=> 'Arrêter l’aperçu',
	'ACP_BRYXFR_THEME_PUBLISH'			=> 'Publier',
	'ACP_BRYXFR_THEME_DISCARD'			=> 'Abandonner le brouillon',

	'ACP_BRYXFR_THEME_CONTRAST_TITLE'	=> 'Difficile à lire',
	'ACP_BRYXFR_THEME_CONTRAST_EXPLAIN'	=> 'Ces textes ont un contraste inférieur à 4,5 avec leur fond, le minimum conseillé par les règles d’accessibilité WCAG.',
	'ACP_BRYXFR_THEME_CONTRAST_LOW'		=> '%1$s sur %2$s : %3$s',

	'ACP_BRYXFR_THEME_PRESETS'			=> 'Ambiances',
	'ACP_BRYXFR_THEME_PRESETS_EXPLAIN'	=> 'Une ambiance remplace toutes les couleurs du brouillon. Polices, tailles et images ne changent pas.',
	'ACP_BRYXFR_THEME_PRESET_OCEAN'		=> 'Océan',
	'ACP_BRYXFR_THEME_PRESET_FOREST'	=> 'Forêt',
	'ACP_BRYXFR_THEME_PRESET_SUNSET'	=> 'Couchant',
	'ACP_BRYXFR_THEME_PRESET_BERRY'		=> 'Baies',
	'ACP_BRYXFR_THEME_PRESET_LAVENDER'	=> 'Lavande',
	'ACP_BRYXFR_THEME_PRESET_SLATE'		=> 'Ardoise',
	'ACP_BRYXFR_THEME_PRESET_SAND'		=> 'Sable',
	'ACP_BRYXFR_THEME_PRESET_GRAPHITE'	=> 'Graphite',

	'ACP_BRYXFR_THEME_PALETTE'			=> 'Palette rapide',
	'ACP_BRYXFR_THEME_PALETTE_MAIN'		=> 'Couleur principale',
	'ACP_BRYXFR_THEME_PALETTE_ACCENT'	=> 'Couleur d’accent',
	'ACP_BRYXFR_THEME_PALETTE_EXPLAIN'	=> 'Toutes les couleurs sont calculées à partir de ces deux-là : la principale pour l’en-tête, les catégories et les fonds, l’accent pour les liens et les boutons. Les textes restent lisibles.',
	'ACP_BRYXFR_THEME_PALETTE_APPLY'	=> 'Calculer la palette',
	'ACP_BRYXFR_THEME_COLOUR_INVALID'	=> 'Choisissez deux couleurs pour calculer une palette.',

	'ACP_BRYXFR_THEME_SECTION_PAGE'		=> 'Page',
	'ACP_BRYXFR_THEME_SECTION_HEADER'	=> 'En-tête',
	'ACP_BRYXFR_THEME_SECTION_LISTS'	=> 'Listes des forums et des sujets',
	'ACP_BRYXFR_THEME_SECTION_POSTS'	=> 'Messages',
	'ACP_BRYXFR_THEME_SECTION_FORMS'	=> 'Panneaux et formulaires',
	'ACP_BRYXFR_THEME_ORIGINAL'			=> 'prosilver : %s',
	'ACP_BRYXFR_THEME_RESET'			=> 'Revenir à prosilver',

	'ACP_BRYXFR_THEME_COLOUR_PAGE'			=> 'Fond de la page',
	'ACP_BRYXFR_THEME_COLOUR_WRAP'			=> 'Fond du contenu',
	'ACP_BRYXFR_THEME_COLOUR_TEXT'			=> 'Texte',
	'ACP_BRYXFR_THEME_COLOUR_LINK'			=> 'Liens',
	'ACP_BRYXFR_THEME_COLOUR_LINK_HOVER'	=> 'Liens au survol',
	'ACP_BRYXFR_THEME_COLOUR_HEADER'		=> 'Fond de l’en-tête',
	'ACP_BRYXFR_THEME_COLOUR_HEADER_TEXT'	=> 'Texte de l’en-tête',
	'ACP_BRYXFR_THEME_COLOUR_NAVBAR'		=> 'Barre de navigation',
	'ACP_BRYXFR_THEME_COLOUR_CATEGORY'		=> 'En-têtes de catégories',
	'ACP_BRYXFR_THEME_COLOUR_CATEGORY_TEXT'	=> 'Texte des en-têtes de catégories',
	'ACP_BRYXFR_THEME_COLOUR_ROW'			=> 'Fond des listes',
	'ACP_BRYXFR_THEME_COLOUR_ROW_HOVER'		=> 'Ligne de liste au survol',
	'ACP_BRYXFR_THEME_COLOUR_POST_ONE'		=> 'Messages et lignes impairs',
	'ACP_BRYXFR_THEME_COLOUR_POST_TWO'		=> 'Messages et lignes pairs',
	'ACP_BRYXFR_THEME_COLOUR_POST_TEXT'		=> 'Texte des messages',
	'ACP_BRYXFR_THEME_COLOUR_QUOTE'			=> 'Citations',
	'ACP_BRYXFR_THEME_COLOUR_QUOTE_BORDER'	=> 'Bordure des citations',
	'ACP_BRYXFR_THEME_COLOUR_CODE'			=> 'Blocs de code',
	'ACP_BRYXFR_THEME_COLOUR_PANEL'			=> 'Panneaux',
	'ACP_BRYXFR_THEME_COLOUR_PANEL_TEXT'	=> 'Texte des panneaux',
	'ACP_BRYXFR_THEME_COLOUR_INPUT'			=> 'Champs',
	'ACP_BRYXFR_THEME_COLOUR_INPUT_TEXT'	=> 'Texte des champs',
	'ACP_BRYXFR_THEME_COLOUR_BUTTON'		=> 'Boutons',
	'ACP_BRYXFR_THEME_COLOUR_BUTTON_TEXT'	=> 'Texte des boutons',

	'ACP_BRYXFR_THEME_TEXT'				=> 'Texte',
	'ACP_BRYXFR_THEME_FONT'				=> 'Police',
	'ACP_BRYXFR_THEME_FONT_ORIGINAL'	=> 'Polices de prosilver',
	'ACP_BRYXFR_THEME_FONT_SYSTEM'		=> 'Police de l’appareil',
	'ACP_BRYXFR_THEME_FONT_ARIAL'		=> 'Arial',
	'ACP_BRYXFR_THEME_FONT_VERDANA'		=> 'Verdana',
	'ACP_BRYXFR_THEME_FONT_TAHOMA'		=> 'Tahoma',
	'ACP_BRYXFR_THEME_FONT_TREBUCHET'	=> 'Trebuchet MS',
	'ACP_BRYXFR_THEME_FONT_GEORGIA'		=> 'Georgia',
	'ACP_BRYXFR_THEME_FONT_PALATINO'	=> 'Palatino',
	'ACP_BRYXFR_THEME_SIZE_BASE'		=> 'Taille de base des pages',
	'ACP_BRYXFR_THEME_SIZE_POST'		=> 'Taille du texte des messages',
	'ACP_BRYXFR_THEME_SIZE_EXPLAIN'		=> 'De %1$d à %2$d pixels ; prosilver : %3$d.',

	'ACP_BRYXFR_THEME_IMAGES'					=> 'Images',
	'ACP_BRYXFR_THEME_IMAGES_EXPLAIN'			=> 'PNG, JPEG, GIF ou WebP, jusqu’à %s chacune, envoyées telles quelles.',
	'ACP_BRYXFR_THEME_IMAGE_LOGO'				=> 'Logo',
	'ACP_BRYXFR_THEME_IMAGE_LOGO_EXPLAIN'		=> 'Remplace le logo de l’en-tête. Un logo de plus de 100 pixels de haut est affiché sur 100 pixels.',
	'ACP_BRYXFR_THEME_IMAGE_BACKGROUND'			=> 'Fond de la page',
	'ACP_BRYXFR_THEME_IMAGE_BACKGROUND_EXPLAIN'	=> 'Couvre la page derrière le contenu.',
	'ACP_BRYXFR_THEME_IMAGE_ICON'				=> 'Icône du site',
	'ACP_BRYXFR_THEME_IMAGE_ICON_EXPLAIN'		=> 'Icône de l’onglet du navigateur, carrée, 512 pixels au plus.',
	'ACP_BRYXFR_THEME_IMAGE_REMOVE'				=> 'Retirer',
	'ACP_BRYXFR_THEME_IMAGE_TOO_BIG'			=> '%s : le fichier est trop lourd.',
	'ACP_BRYXFR_THEME_IMAGE_FAILED'				=> '%s : le fichier n’a pas pu être reçu ou enregistré.',
	'ACP_BRYXFR_THEME_IMAGE_TYPE'				=> '%s : seules les images PNG, JPEG, GIF et WebP sont acceptées.',
	'ACP_BRYXFR_THEME_IMAGE_SIDE'				=> '%s : l’image est trop grande (4000 pixels par côté au plus, 512 pour l’icône).',

	'ACP_BRYXFR_THEME_CODE'				=> 'Code supplémentaire',
	'ACP_BRYXFR_THEME_CODE_EXPLAIN'		=> 'Ajouté après les règles du thème, sur toutes les pages de prosilver et des styles qui en dérivent.',
	'ACP_BRYXFR_THEME_CODE_FOUNDERS'	=> 'Seuls les fondateurs peuvent modifier le CSS et le JavaScript supplémentaires, qui sont du code. Ils sont gardés tels quels.',
	'ACP_BRYXFR_THEME_CSS'				=> 'CSS supplémentaire',
	'ACP_BRYXFR_THEME_JS'				=> 'JavaScript supplémentaire',
	'ACP_BRYXFR_THEME_JS_EXPLAIN'		=> 'S’exécute dans le navigateur de chaque visiteur : n’ajoutez que du code de confiance.',
));
