<?php
/**
 *
 * Automatic Polls. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_AUTOPOLLS_EXPLAIN'			=> 'Automatically adds a poll when a topic is created. The question uses the topic title and the choices are configured below.',
	'BRYXFR_AUTOPOLLS_ENABLED'				=> 'Enable automatic polls',
	'BRYXFR_AUTOPOLLS_ENABLED_EXPLAIN'		=> 'The poll is added when a new topic is saved. In applicable forums, the Poll tab is hidden and the poll cannot be edited manually.',
	'BRYXFR_AUTOPOLLS_FORUMS'				=> 'Applicable forums',
	'BRYXFR_AUTOPOLLS_FORUMS_EXPLAIN'		=> 'Explicitly select the applicable forums. If no forum is selected, the system is automatically disabled as a safety measure. Hold Ctrl (or Cmd) to select several forums.',
	'BRYXFR_AUTOPOLLS_FORUM_INVALID'		=> 'The selection contains a forum in which topics cannot be posted.',
	'BRYXFR_AUTOPOLLS_FORUM_MODELS'			=> 'Per-forum choices',
	'BRYXFR_AUTOPOLLS_FORUM_MODELS_EXPLAIN'	=> 'Save the forum selection first. Enter one choice per line, or leave empty to use the shared template.',
	'BRYXFR_AUTOPOLLS_MAX_ALLOWED'			=> 'Maximum allowed',
	'BRYXFR_AUTOPOLLS_MAX_OPTIONS_INVALID'	=> 'The number of choices per voter exceeds the available choices.',
	'BRYXFR_AUTOPOLLS_NO_FORUM_DISABLED'	=> 'No forum is selected: automatic polls have been disabled.',
	'BRYXFR_AUTOPOLLS_OPTIONS_COUNT'		=> 'The poll must contain between 2 and %d choices.',
	'BRYXFR_AUTOPOLLS_POLL'					=> 'Poll configuration',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH'			=> 'Poll duration in days',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH_EXPLAIN'	=> 'From 0 to 365 days; 0 means unlimited.',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH_INVALID'	=> 'The poll duration must be between 0 and 365 days.',
	'BRYXFR_AUTOPOLLS_POLL_MAX_OPTIONS'		=> 'Maximum choices per voter',
	'BRYXFR_AUTOPOLLS_POLL_OPTIONS'			=> 'Available choices',
	'BRYXFR_AUTOPOLLS_POLL_OPTIONS_EXPLAIN'	=> 'One choice per line, at least two. Choices are treated as plain text.',
	'BRYXFR_AUTOPOLLS_POLL_TITLE'			=> 'Poll question',
	'BRYXFR_AUTOPOLLS_POLL_TITLE_EXPLAIN'	=> 'The question is not entered here: it is set automatically when the topic is saved.',
	'BRYXFR_AUTOPOLLS_SETTINGS_SAVED'		=> 'The automatic poll configuration has been saved.',
	'BRYXFR_AUTOPOLLS_TOPIC_TITLE_VALUE'	=> 'New topic title',
	'BRYXFR_AUTOPOLLS_VOTE_CHANGE'			=> 'Allow vote changes',
));
