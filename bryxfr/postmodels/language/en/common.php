<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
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
	'BRYXFR_POSTMODELS'				=> 'Post templates',
	'BRYXFR_POSTMODELS_CHOOSE'		=> 'Choose a template',
	'BRYXFR_POSTMODELS_INSERT'		=> 'Insert',
	'BRYXFR_POSTMODELS_INSERTED'	=> 'Template inserted.',
	'BRYXFR_POSTMODELS_FAILED'		=> 'The template could not be loaded.',
	'BRYXFR_POSTMODELS_FIELDS'		=> 'Fill in the template:',
	'BRYXFR_POSTMODELS_NOT_FOUND'	=> 'This template does not exist or is not available here.',
	'BRYXFR_POSTMODELS_DATE_FORMAT'	=> 'Y-m-d',
	'BRYXFR_POSTMODELS_SAMPLE_RECIPIENT'	=> 'Alex',

	'BRYXFR_POSTMODELS_LEVEL_MEMBERS'			=> 'Members',
	'BRYXFR_POSTMODELS_LEVEL_MODERATORS'		=> 'Moderators',
	'BRYXFR_POSTMODELS_LEVEL_ADMINISTRATORS'	=> 'Administrators',
	'BRYXFR_POSTMODELS_LEVEL_FOUNDERS'			=> 'Founders',
));
