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
	'BRYXFR_THEME_PREVIEWING'				=> 'Preview of the draft of the theme “%s”: nobody else sees it.',
	'BRYXFR_THEME_BACK_TO_EDITOR'			=> 'Back to the editor',
	'BRYXFR_THEME_PREVIEW_STOPPED'			=> 'This page cannot be shown with the draft',
	'BRYXFR_THEME_PREVIEW_STOPPED_EXPLAIN'	=> 'Visitors see nothing of this error, but it would happen on the board if the draft were published. Correct the template, then wait until it is saved.',
	'BRYXFR_THEME_PREVIEW_FAILED'			=> 'Error: %1$s',
	'BRYXFR_THEME_PREVIEW_FAILED_AT'		=> 'Template “%2$s”, line %3$d: %1$s',
));
