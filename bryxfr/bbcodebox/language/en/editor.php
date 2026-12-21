<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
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
	'BRYXFR_BBCB_ED_BOLD'			=> 'Bold',
	'BRYXFR_BBCB_ED_ITALIC'			=> 'Italic',
	'BRYXFR_BBCB_ED_UNDERLINE'		=> 'Underline',
	'BRYXFR_BBCB_ED_STRIKE'			=> 'Strikethrough',
	'BRYXFR_BBCB_ED_SUBSCRIPT'		=> 'Subscript',
	'BRYXFR_BBCB_ED_SUPERSCRIPT'	=> 'Superscript',
	'BRYXFR_BBCB_ED_LEFT'			=> 'Align left',
	'BRYXFR_BBCB_ED_CENTER'			=> 'Center',
	'BRYXFR_BBCB_ED_RIGHT'			=> 'Align right',
	'BRYXFR_BBCB_ED_JUSTIFY'		=> 'Justify',
	'BRYXFR_BBCB_ED_FONT'			=> 'Font',
	'BRYXFR_BBCB_ED_SIZE'			=> 'Font size',
	'BRYXFR_BBCB_ED_COLOR'			=> 'Font colour',
	'BRYXFR_BBCB_ED_REMOVE_FORMAT'	=> 'Remove formatting',
	'BRYXFR_BBCB_ED_BULLET_LIST'	=> 'Bullet list',
	'BRYXFR_BBCB_ED_NUMBERED_LIST'	=> 'Numbered list',
	'BRYXFR_BBCB_ED_TABLE'			=> 'Insert a table',
	'BRYXFR_BBCB_ED_ROWS'			=> 'Rows:',
	'BRYXFR_BBCB_ED_COLS'			=> 'Columns:',
	'BRYXFR_BBCB_ED_HR'				=> 'Insert a horizontal line',
	'BRYXFR_BBCB_ED_CODE'			=> 'Code',
	'BRYXFR_BBCB_ED_QUOTE'			=> 'Insert a quote',
	'BRYXFR_BBCB_ED_IMAGE'			=> 'Insert an image',
	'BRYXFR_BBCB_ED_WIDTH'			=> 'Width (optional):',
	'BRYXFR_BBCB_ED_HEIGHT'			=> 'Height (optional):',
	'BRYXFR_BBCB_ED_LINK'			=> 'Insert a link',
	'BRYXFR_BBCB_ED_UNLINK'			=> 'Remove the link',
	'BRYXFR_BBCB_ED_URL'			=> 'Address:',
	'BRYXFR_BBCB_ED_TEXT'			=> 'Text shown (optional):',
	'BRYXFR_BBCB_ED_EMAIL'			=> 'Insert an e-mail address',
	'BRYXFR_BBCB_ED_EMAIL_ADDRESS'	=> 'E-mail address:',
	'BRYXFR_BBCB_ED_INSERT'			=> 'Insert',
	'BRYXFR_BBCB_ED_SOURCE'			=> 'Switch between the visual editor and BBCode',
	'BRYXFR_BBCB_ED_MAXIMIZE'		=> 'Full screen',
	'BRYXFR_BBCB_ED_MORE'			=> 'More',
	'BRYXFR_BBCB_ED_QUOTE_LABEL'	=> 'Quote',
	'BRYXFR_BBCB_ED_WROTE'			=> '%s wrote:',
	'BRYXFR_BBCB_ED_FX_GLOW'		=> 'Glow',
	'BRYXFR_BBCB_ED_FX_SHADOW'		=> 'Shadow',
	'BRYXFR_BBCB_ED_FX_OUTLINE'		=> 'Outline',
	'BRYXFR_BBCB_ED_FX_BLUR'		=> 'Blur (shown on hover)',
	'BRYXFR_BBCB_ED_FX_FADE'		=> 'Fade in and out',
	'BRYXFR_BBCB_ED_FX_FLIPH'		=> 'Mirror (horizontal)',
	'BRYXFR_BBCB_ED_FX_FLIPV'		=> 'Upside down',
	'BRYXFR_BBCB_ED_SCROLL_LEFT'	=> 'Scrolling from right to left',
	'BRYXFR_BBCB_ED_SCROLL_UP'		=> 'Scrolling upwards',
	'BRYXFR_BBCB_ED_FLOAT_LEFT'		=> 'Float on the left',
	'BRYXFR_BBCB_ED_FLOAT_RIGHT'	=> 'Float on the right',
	'BRYXFR_BBCB_ED_DIR_LTR'		=> 'Left to right',
	'BRYXFR_BBCB_ED_DIR_RTL'		=> 'Right to left',
	'BRYXFR_BBCB_ED_BOX_INFO'		=> 'Information',
	'BRYXFR_BBCB_ED_BOX_SUCCESS'	=> 'Success',
	'BRYXFR_BBCB_ED_BOX_WARNING'	=> 'Warning',
	'BRYXFR_BBCB_ED_BOX_ERROR'		=> 'Error',
));
