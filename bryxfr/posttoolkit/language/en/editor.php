<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_POSTTOOLKIT_ED_BOLD'			=> 'Bold',
	'BRYXFR_POSTTOOLKIT_ED_ITALIC'			=> 'Italic',
	'BRYXFR_POSTTOOLKIT_ED_UNDERLINE'		=> 'Underline',
	'BRYXFR_POSTTOOLKIT_ED_STRIKE'			=> 'Strikethrough',
	'BRYXFR_POSTTOOLKIT_ED_SUBSCRIPT'		=> 'Subscript',
	'BRYXFR_POSTTOOLKIT_ED_SUPERSCRIPT'		=> 'Superscript',
	'BRYXFR_POSTTOOLKIT_ED_LEFT'			=> 'Align left',
	'BRYXFR_POSTTOOLKIT_ED_CENTER'			=> 'Center',
	'BRYXFR_POSTTOOLKIT_ED_RIGHT'			=> 'Align right',
	'BRYXFR_POSTTOOLKIT_ED_JUSTIFY'			=> 'Justify',
	'BRYXFR_POSTTOOLKIT_ED_FONT'			=> 'Font',
	'BRYXFR_POSTTOOLKIT_ED_SIZE'			=> 'Font size',
	'BRYXFR_POSTTOOLKIT_ED_COLOR'			=> 'Font colour',
	'BRYXFR_POSTTOOLKIT_ED_REMOVE_FORMAT'	=> 'Remove formatting',
	'BRYXFR_POSTTOOLKIT_ED_BULLET_LIST'		=> 'Bullet list',
	'BRYXFR_POSTTOOLKIT_ED_NUMBERED_LIST'	=> 'Numbered list',
	'BRYXFR_POSTTOOLKIT_ED_TABLE'			=> 'Insert a table',
	'BRYXFR_POSTTOOLKIT_ED_ROWS'			=> 'Rows:',
	'BRYXFR_POSTTOOLKIT_ED_COLS'			=> 'Columns:',
	'BRYXFR_POSTTOOLKIT_ED_HR'				=> 'Insert a horizontal line',
	'BRYXFR_POSTTOOLKIT_ED_CODE'			=> 'Code',
	'BRYXFR_POSTTOOLKIT_ED_QUOTE'			=> 'Insert a quote',
	'BRYXFR_POSTTOOLKIT_ED_IMAGE'			=> 'Insert an image',
	'BRYXFR_POSTTOOLKIT_ED_WIDTH'			=> 'Width (optional):',
	'BRYXFR_POSTTOOLKIT_ED_HEIGHT'			=> 'Height (optional):',
	'BRYXFR_POSTTOOLKIT_ED_LINK'			=> 'Insert a link',
	'BRYXFR_POSTTOOLKIT_ED_UNLINK'			=> 'Remove the link',
	'BRYXFR_POSTTOOLKIT_ED_URL'				=> 'Address:',
	'BRYXFR_POSTTOOLKIT_ED_TEXT'			=> 'Text shown (optional):',
	'BRYXFR_POSTTOOLKIT_ED_EMAIL'			=> 'Insert an email address',
	'BRYXFR_POSTTOOLKIT_ED_EMAIL_ADDRESS'	=> 'Email address:',
	'BRYXFR_POSTTOOLKIT_ED_INSERT'			=> 'Insert',
	'BRYXFR_POSTTOOLKIT_ED_SOURCE'			=> 'Switch between the visual editor and BBCode',
	'BRYXFR_POSTTOOLKIT_ED_MAXIMIZE'		=> 'Full screen',
	'BRYXFR_POSTTOOLKIT_ED_MORE'			=> 'More',
	'BRYXFR_POSTTOOLKIT_ED_QUOTE_LABEL'		=> 'Quote',
	'BRYXFR_POSTTOOLKIT_ED_WROTE'			=> '%s wrote:',
	'BRYXFR_POSTTOOLKIT_ED_MEANING'			=> 'Meaning of the abbreviation',
	'BRYXFR_POSTTOOLKIT_ED_FX_GLOW'			=> 'Glow',
	'BRYXFR_POSTTOOLKIT_ED_FX_SHADOW'		=> 'Shadow',
	'BRYXFR_POSTTOOLKIT_ED_FX_OUTLINE'		=> 'Outline',
	'BRYXFR_POSTTOOLKIT_ED_FX_BLUR'			=> 'Blur (sharp on hover)',
	'BRYXFR_POSTTOOLKIT_ED_FX_FADE'			=> 'Fade in and out',
	'BRYXFR_POSTTOOLKIT_ED_FX_FLIPH'		=> 'Mirror',
	'BRYXFR_POSTTOOLKIT_ED_FX_FLIPV'		=> 'Upside down',
	'BRYXFR_POSTTOOLKIT_ED_SCROLL_LEFT'		=> 'Scrolling from right to left',
	'BRYXFR_POSTTOOLKIT_ED_SCROLL_UP'		=> 'Scrolling upwards',
	'BRYXFR_POSTTOOLKIT_ED_FLOAT_LEFT'		=> 'Float on the left',
	'BRYXFR_POSTTOOLKIT_ED_FLOAT_RIGHT'		=> 'Float on the right',
	'BRYXFR_POSTTOOLKIT_ED_DIR_LTR'			=> 'Left to right',
	'BRYXFR_POSTTOOLKIT_ED_DIR_RTL'			=> 'Right to left',
	'BRYXFR_POSTTOOLKIT_ED_BOX_INFO'		=> 'Information',
	'BRYXFR_POSTTOOLKIT_ED_BOX_SUCCESS'		=> 'Success',
	'BRYXFR_POSTTOOLKIT_ED_BOX_WARNING'		=> 'Warning',
	'BRYXFR_POSTTOOLKIT_ED_BOX_ERROR'		=> 'Error',
));
