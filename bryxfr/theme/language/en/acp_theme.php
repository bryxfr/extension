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
	'ACP_BRYXFR_THEME_MANAGE_EXPLAIN'	=> 'A theme customises prosilver and the styles based on it, without editing any file of the style. One theme is in use; the main theme cannot be deleted.',
	'ACP_BRYXFR_THEME_MANAGE_FOUNDERS'	=> 'Only founders can create, rename, duplicate, put in use or delete themes.',
	'ACP_BRYXFR_THEME_FOUNDERS_ONLY'	=> 'Only founders can do this.',
	'ACP_BRYXFR_THEME_NOT_FOUND'		=> 'This theme does not exist.',
	'ACP_BRYXFR_THEME_NAME'				=> 'Name',
	'ACP_BRYXFR_THEME_STATE'			=> 'State',
	'ACP_BRYXFR_THEME_PUBLISHED_ON'		=> 'Last published',
	'ACP_BRYXFR_THEME_MAIN'				=> 'main theme',
	'ACP_BRYXFR_THEME_IN_USE'			=> 'In use',
	'ACP_BRYXFR_THEME_NOT_IN_USE'		=> 'Not in use',
	'ACP_BRYXFR_THEME_DRAFT'			=> 'Draft waiting',
	'ACP_BRYXFR_THEME_USE'				=> 'Use',
	'ACP_BRYXFR_THEME_DUPLICATE'		=> 'Duplicate',
	'ACP_BRYXFR_THEME_RENAME'			=> 'Rename',
	'ACP_BRYXFR_THEME_CREATE'			=> 'Create a theme',
	'ACP_BRYXFR_THEME_SOURCE'			=> 'Start from',
	'ACP_BRYXFR_THEME_SOURCE_EXPLAIN'	=> 'prosilver as it is, or a copy of the published settings of a theme.',
	'ACP_BRYXFR_THEME_SOURCE_PROSILVER'	=> 'prosilver',
	'ACP_BRYXFR_THEME_COPY_OF'			=> '%s (copy)',
	'ACP_BRYXFR_THEME_NAME_INVALID'		=> 'The name must have from 1 to %d characters.',
	'ACP_BRYXFR_THEME_NAME_TAKEN'		=> 'Another theme already has this name.',
	'ACP_BRYXFR_THEME_CREATED'			=> 'The theme has been created.',
	'ACP_BRYXFR_THEME_RENAMED'			=> 'The theme has been renamed.',
	'ACP_BRYXFR_THEME_USED'				=> 'The theme is now in use.',
	'ACP_BRYXFR_THEME_DELETED'			=> 'The theme has been deleted.',
	'ACP_BRYXFR_THEME_DELETE_CONFIRM'	=> 'Delete the theme “%s” and the images only it uses?',
	'ACP_BRYXFR_THEME_DELETE_REFUSED'	=> 'The main theme and the theme in use cannot be deleted.',

	'ACP_BRYXFR_THEME_EDIT'				=> 'Edit a theme',
	'ACP_BRYXFR_THEME_EDITING'			=> 'Theme “%s”',
	'ACP_BRYXFR_THEME_EDIT_EXPLAIN'		=> 'Changes are kept in a draft. Preview shows the draft on the board to you only; Publish replaces the theme with the draft.',
	'ACP_BRYXFR_THEME_HAS_DRAFT'		=> 'Draft waiting, last changed by %s',
	'ACP_BRYXFR_THEME_NO_DRAFT'			=> 'No draft: the form shows the published theme',
	'ACP_BRYXFR_THEME_PREVIEW_ON'		=> 'You preview this draft on the board.',
	'ACP_BRYXFR_THEME_OPEN_BOARD'		=> 'Open the board',
	'ACP_BRYXFR_THEME_DRAFT_SAVED'		=> 'The draft has been saved.',
	'ACP_BRYXFR_THEME_PUBLISHED'		=> 'The draft has been published.',
	'ACP_BRYXFR_THEME_DISCARDED'		=> 'The draft has been discarded.',
	'ACP_BRYXFR_THEME_SAVE_DRAFT'		=> 'Save the draft',
	'ACP_BRYXFR_THEME_PREVIEW'			=> 'Preview on the board',
	'ACP_BRYXFR_THEME_STOP_PREVIEW'		=> 'Stop the preview',
	'ACP_BRYXFR_THEME_PUBLISH'			=> 'Publish',
	'ACP_BRYXFR_THEME_DISCARD'			=> 'Discard the draft',

	'ACP_BRYXFR_THEME_CONTRAST_TITLE'	=> 'Hard to read',
	'ACP_BRYXFR_THEME_CONTRAST_EXPLAIN'	=> 'These texts have a contrast below 4.5 with their background, the minimum advised by the WCAG accessibility guidelines.',
	'ACP_BRYXFR_THEME_CONTRAST_LOW'		=> '%1$s on %2$s: %3$s',

	'ACP_BRYXFR_THEME_PRESETS'			=> 'Presets',
	'ACP_BRYXFR_THEME_PRESETS_EXPLAIN'	=> 'A preset replaces every colour of the draft. Fonts, sizes and images do not change.',
	'ACP_BRYXFR_THEME_PRESET_OCEAN'		=> 'Ocean',
	'ACP_BRYXFR_THEME_PRESET_FOREST'	=> 'Forest',
	'ACP_BRYXFR_THEME_PRESET_SUNSET'	=> 'Sunset',
	'ACP_BRYXFR_THEME_PRESET_BERRY'		=> 'Berry',
	'ACP_BRYXFR_THEME_PRESET_LAVENDER'	=> 'Lavender',
	'ACP_BRYXFR_THEME_PRESET_SLATE'		=> 'Slate',
	'ACP_BRYXFR_THEME_PRESET_SAND'		=> 'Sand',
	'ACP_BRYXFR_THEME_PRESET_GRAPHITE'	=> 'Graphite',

	'ACP_BRYXFR_THEME_PALETTE'			=> 'Quick palette',
	'ACP_BRYXFR_THEME_PALETTE_MAIN'		=> 'Main colour',
	'ACP_BRYXFR_THEME_PALETTE_ACCENT'	=> 'Accent colour',
	'ACP_BRYXFR_THEME_PALETTE_EXPLAIN'	=> 'Every colour is worked out from these two: the main colour for the header, categories and backgrounds, the accent colour for links and buttons. Texts are kept readable.',
	'ACP_BRYXFR_THEME_PALETTE_APPLY'	=> 'Make the palette',
	'ACP_BRYXFR_THEME_COLOUR_INVALID'	=> 'Choose two colours to make a palette.',

	'ACP_BRYXFR_THEME_SECTION_PAGE'		=> 'Page',
	'ACP_BRYXFR_THEME_SECTION_HEADER'	=> 'Header',
	'ACP_BRYXFR_THEME_SECTION_LISTS'	=> 'Forum and topic lists',
	'ACP_BRYXFR_THEME_SECTION_POSTS'	=> 'Posts',
	'ACP_BRYXFR_THEME_SECTION_FORMS'	=> 'Panels and forms',
	'ACP_BRYXFR_THEME_ORIGINAL'			=> 'prosilver: %s',
	'ACP_BRYXFR_THEME_RESET'			=> 'Back to prosilver',

	'ACP_BRYXFR_THEME_COLOUR_PAGE'			=> 'Page background',
	'ACP_BRYXFR_THEME_COLOUR_WRAP'			=> 'Content background',
	'ACP_BRYXFR_THEME_COLOUR_TEXT'			=> 'Text',
	'ACP_BRYXFR_THEME_COLOUR_LINK'			=> 'Links',
	'ACP_BRYXFR_THEME_COLOUR_LINK_HOVER'	=> 'Links on hover',
	'ACP_BRYXFR_THEME_COLOUR_HEADER'		=> 'Header background',
	'ACP_BRYXFR_THEME_COLOUR_HEADER_TEXT'	=> 'Header text',
	'ACP_BRYXFR_THEME_COLOUR_NAVBAR'		=> 'Navigation bar',
	'ACP_BRYXFR_THEME_COLOUR_CATEGORY'		=> 'Category headers',
	'ACP_BRYXFR_THEME_COLOUR_CATEGORY_TEXT'	=> 'Category header text',
	'ACP_BRYXFR_THEME_COLOUR_ROW'			=> 'List background',
	'ACP_BRYXFR_THEME_COLOUR_ROW_HOVER'		=> 'List row on hover',
	'ACP_BRYXFR_THEME_COLOUR_POST_ONE'		=> 'Odd posts and rows',
	'ACP_BRYXFR_THEME_COLOUR_POST_TWO'		=> 'Even posts and rows',
	'ACP_BRYXFR_THEME_COLOUR_POST_TEXT'		=> 'Post text',
	'ACP_BRYXFR_THEME_COLOUR_QUOTE'			=> 'Quotes',
	'ACP_BRYXFR_THEME_COLOUR_QUOTE_BORDER'	=> 'Quote border',
	'ACP_BRYXFR_THEME_COLOUR_CODE'			=> 'Code blocks',
	'ACP_BRYXFR_THEME_COLOUR_PANEL'			=> 'Panels',
	'ACP_BRYXFR_THEME_COLOUR_PANEL_TEXT'	=> 'Panel text',
	'ACP_BRYXFR_THEME_COLOUR_INPUT'			=> 'Fields',
	'ACP_BRYXFR_THEME_COLOUR_INPUT_TEXT'	=> 'Field text',
	'ACP_BRYXFR_THEME_COLOUR_BUTTON'		=> 'Buttons',
	'ACP_BRYXFR_THEME_COLOUR_BUTTON_TEXT'	=> 'Button text',

	'ACP_BRYXFR_THEME_TEXT'				=> 'Text',
	'ACP_BRYXFR_THEME_FONT'				=> 'Font',
	'ACP_BRYXFR_THEME_FONT_ORIGINAL'	=> 'prosilver fonts',
	'ACP_BRYXFR_THEME_FONT_SYSTEM'		=> 'Font of the device',
	'ACP_BRYXFR_THEME_FONT_ARIAL'		=> 'Arial',
	'ACP_BRYXFR_THEME_FONT_VERDANA'		=> 'Verdana',
	'ACP_BRYXFR_THEME_FONT_TAHOMA'		=> 'Tahoma',
	'ACP_BRYXFR_THEME_FONT_TREBUCHET'	=> 'Trebuchet MS',
	'ACP_BRYXFR_THEME_FONT_GEORGIA'		=> 'Georgia',
	'ACP_BRYXFR_THEME_FONT_PALATINO'	=> 'Palatino',
	'ACP_BRYXFR_THEME_SIZE_BASE'		=> 'Base size of the pages',
	'ACP_BRYXFR_THEME_SIZE_POST'		=> 'Size of the post text',
	'ACP_BRYXFR_THEME_SIZE_EXPLAIN'		=> 'From %1$d to %2$d pixels; prosilver: %3$d.',

	'ACP_BRYXFR_THEME_IMAGES'					=> 'Images',
	'ACP_BRYXFR_THEME_IMAGES_EXPLAIN'			=> 'PNG, JPEG, GIF or WebP, up to %s each, sent as they are.',
	'ACP_BRYXFR_THEME_IMAGE_LOGO'				=> 'Logo',
	'ACP_BRYXFR_THEME_IMAGE_LOGO_EXPLAIN'		=> 'Replaces the logo of the header. A logo higher than 100 pixels is shown 100 pixels high.',
	'ACP_BRYXFR_THEME_IMAGE_BACKGROUND'			=> 'Page background',
	'ACP_BRYXFR_THEME_IMAGE_BACKGROUND_EXPLAIN'	=> 'Covers the page behind the content.',
	'ACP_BRYXFR_THEME_IMAGE_ICON'				=> 'Site icon',
	'ACP_BRYXFR_THEME_IMAGE_ICON_EXPLAIN'		=> 'Icon of the browser tab, square, at most 512 pixels.',
	'ACP_BRYXFR_THEME_IMAGE_REMOVE'				=> 'Remove',
	'ACP_BRYXFR_THEME_IMAGE_TOO_BIG'			=> '%s: the file is too big.',
	'ACP_BRYXFR_THEME_IMAGE_FAILED'				=> '%s: the file could not be received or saved.',
	'ACP_BRYXFR_THEME_IMAGE_TYPE'				=> '%s: only PNG, JPEG, GIF and WebP images are accepted.',
	'ACP_BRYXFR_THEME_IMAGE_SIDE'				=> '%s: the image is too large (at most 4000 pixels per side, 512 for the icon).',

	'ACP_BRYXFR_THEME_CODE'				=> 'Extra code',
	'ACP_BRYXFR_THEME_CODE_EXPLAIN'		=> 'Added after the rules of the theme, on every page of prosilver and its child styles.',
	'ACP_BRYXFR_THEME_CODE_FOUNDERS'	=> 'Only founders can change the extra CSS and JavaScript, which are code. They are kept as they are.',
	'ACP_BRYXFR_THEME_CSS'				=> 'Extra CSS',
	'ACP_BRYXFR_THEME_JS'				=> 'Extra JavaScript',
	'ACP_BRYXFR_THEME_JS_EXPLAIN'		=> 'Runs in the browser of every visitor: add only code you trust.',
));
