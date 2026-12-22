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
	'BRYXFR_POSTTOOLKIT_MODELS'						=> 'Post templates',
	'BRYXFR_POSTTOOLKIT_MODELS_CHOOSE'				=> 'Choose a template',
	'BRYXFR_POSTTOOLKIT_MODELS_INSERT'				=> 'Insert',
	'BRYXFR_POSTTOOLKIT_MODELS_INSERTED'			=> 'Template inserted.',
	'BRYXFR_POSTTOOLKIT_MODELS_FAILED'				=> 'The template could not be loaded.',
	'BRYXFR_POSTTOOLKIT_MODELS_FIELDS'				=> 'Fill in the template:',
	'BRYXFR_POSTTOOLKIT_MODELS_NOT_FOUND'			=> 'This template does not exist or is not available here.',
	'BRYXFR_POSTTOOLKIT_MODELS_DATE_FORMAT'			=> 'Y-m-d',
	'BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_RECIPIENT'	=> 'Alex',

	'BRYXFR_POSTTOOLKIT_MODELS_LEVEL_MEMBERS'			=> 'Members',
	'BRYXFR_POSTTOOLKIT_MODELS_LEVEL_MODERATORS'		=> 'Moderators',
	'BRYXFR_POSTTOOLKIT_MODELS_LEVEL_ADMINISTRATORS'	=> 'Administrators',
	'BRYXFR_POSTTOOLKIT_MODELS_LEVEL_FOUNDERS'			=> 'Founders',
));
