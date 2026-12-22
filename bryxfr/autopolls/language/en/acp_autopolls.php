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
	'ACP_BRYXFR_AUTOPOLLS_EXPLAIN'			=> 'A poll is added automatically to each new topic. Its question is the title of the topic; its options are set below.',
	'BRYXFR_AUTOPOLLS_ENABLED'				=> 'Enable automatic polls',
	'BRYXFR_AUTOPOLLS_ENABLED_EXPLAIN'		=> 'The poll is added when a new topic is submitted. In the forums concerned, the “Poll creation” tab is hidden and the poll cannot be edited by hand.',
	'BRYXFR_AUTOPOLLS_FORUMS'				=> 'Forums concerned',
	'BRYXFR_AUTOPOLLS_FORUMS_EXPLAIN'		=> 'Select the forums where a poll is added. If no forum is selected, automatic polls are disabled. Hold Ctrl (Cmd on a Mac) to select several forums.',
	'BRYXFR_AUTOPOLLS_FORUM_INVALID'		=> 'One of the selected forums cannot hold topics.',
	'BRYXFR_AUTOPOLLS_FORUM_MODELS'			=> 'Options per forum',
	'BRYXFR_AUTOPOLLS_FORUM_MODELS_EXPLAIN'	=> 'Submit the forum selection first: each forum then has its own field here. Enter one option per line, or leave the field empty to use the poll options set above.',
	'BRYXFR_AUTOPOLLS_MAX_ALLOWED'			=> 'Maximum allowed',
	'BRYXFR_AUTOPOLLS_MAX_OPTIONS_INVALID'	=> 'The number of options per user cannot be higher than the number of poll options.',
	'BRYXFR_AUTOPOLLS_NO_FORUM_DISABLED'	=> 'No forum is selected: automatic polls have been disabled.',
	'BRYXFR_AUTOPOLLS_OPTIONS_COUNT'		=> 'The poll must have between 2 and %d options.',
	'BRYXFR_AUTOPOLLS_POLL'					=> 'Poll settings',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH'			=> 'Poll duration in days',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH_EXPLAIN'	=> 'From 0 to 365 days. Set to 0 for a poll that never ends.',
	'BRYXFR_AUTOPOLLS_POLL_LENGTH_INVALID'	=> 'The poll duration must be between 0 and 365 days.',
	'BRYXFR_AUTOPOLLS_POLL_MAX_OPTIONS'		=> 'Options per user',
	'BRYXFR_AUTOPOLLS_POLL_OPTIONS'			=> 'Poll options',
	'BRYXFR_AUTOPOLLS_POLL_OPTIONS_EXPLAIN'	=> 'One option per line, at least two. Plain text only.',
	'BRYXFR_AUTOPOLLS_POLL_TITLE'			=> 'Poll question',
	'BRYXFR_AUTOPOLLS_POLL_TITLE_EXPLAIN'	=> 'The question is not entered here: it is always the title of the topic.',
	'BRYXFR_AUTOPOLLS_TOPIC_TITLE_VALUE'	=> 'Title of the new topic',
	'BRYXFR_AUTOPOLLS_VOTE_CHANGE'			=> 'Allow re-voting',
));
