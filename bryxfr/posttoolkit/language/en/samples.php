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
	'BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_INTRODUCTION_TITLE'	=> 'Introduce yourself',
	'BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_INTRODUCTION'			=> "Hello everyone,\n\nMy name is {{First name}} and I live in {{Town}}.\nI found {SITE_NAME} through {{How you found us}}.\nMy interests: {{Interests}}.\n\nSee you soon!",
	'BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_ISSUE_TITLE'			=> 'Report a problem',
	'BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_ISSUE'				=> "[b]Page:[/b] {{Address of the page}}\n[b]What happens:[/b] {{What happens}}\n[b]What was expected:[/b] {{What was expected}}\n[b]Browser:[/b] {{Browser}}\n\nSeen on {DATE} at {TIME}.",
));
