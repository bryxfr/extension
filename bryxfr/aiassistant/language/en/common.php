<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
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
	'BRYXFR_AIASSISTANT_ABOUT'			=> 'About the AI assistant',
	'BRYXFR_AIASSISTANT_BADGE'			=> 'AI',
	'BRYXFR_AIASSISTANT_BADGE_EXPLAIN'	=> 'Message written by an artificial intelligence',
	'BRYXFR_AIASSISTANT_NOTICE_TALK'	=> 'In this forum, an artificial intelligence answers the messages of members aged 18 or over.',
	'BRYXFR_AIASSISTANT_NOTICE_ANSWERS'	=> 'In this forum, an artificial intelligence can answer members aged 18 or over: write %s in your message to call it.',

	'BRYXFR_AIASSISTANT_WRITING'			=> 'The assistant is writing its answer. You can leave this page: the answer will be posted in this topic.',
	'BRYXFR_AIASSISTANT_READING'			=> 'The assistant is reading this topic. If it can help you, its answer will be posted here.',
	'BRYXFR_AIASSISTANT_LATER'				=> 'The assistant is not available at the moment. Its answer will be posted in this topic as soon as possible.',
	'BRYXFR_AIASSISTANT_FAILED'				=> 'The assistant could not answer this message. To try again, write a new message.',
	'BRYXFR_AIASSISTANT_BUDGET'				=> 'The assistant reached its limit for the month before it could answer this message.',
	'BRYXFR_AIASSISTANT_READY'				=> 'The assistant has answered.',
	'BRYXFR_AIASSISTANT_SHOW_ANSWER'		=> 'Show the answer',
	'BRYXFR_AIASSISTANT_READ_CONDITIONS'	=> 'Read the conditions',

	'BRYXFR_AIASSISTANT_OBJECTION_PERMISSION'	=> 'You are not authorised to talk with the assistant.',
	'BRYXFR_AIASSISTANT_OBJECTION_MINOR'		=> 'The assistant is reserved for people aged 18 or over: it cannot answer you.',
	'BRYXFR_AIASSISTANT_OBJECTION_CONDITIONS'	=> 'The assistant cannot answer you yet: you have to accept its conditions first.',
	'BRYXFR_AIASSISTANT_OBJECTION_OFFER'		=> 'The assistant can answer your topic if you accept its conditions.',
	'BRYXFR_AIASSISTANT_OBJECTION_LIMIT'		=> array(
		1	=> 'You have reached the limit of one message per day for the assistant. Try again later.',
		2	=> 'You have reached the limit of %d messages per day for the assistant. Try again later.',
	),

	'BRYXFR_AIASSISTANT_ANSWER_NOTE'	=> 'Answer written by an artificial intelligence: check it before you rely on it.',
	'BRYXFR_AIASSISTANT_TOPIC_NOTE'		=> 'Topic written by an artificial intelligence.',
	'BRYXFR_AIASSISTANT_SOURCES'		=> 'Sources',
	'BRYXFR_AIASSISTANT_UNUSABLE'		=> 'The answer does not have the expected form.',
	'BRYXFR_AIASSISTANT_NO_ACCOUNT'		=> 'The account of the assistant no longer exists.',

	'BRYXFR_AIASSISTANT_WHAT'			=> 'What the assistant does',
	'BRYXFR_AIASSISTANT_WHAT_EXPLAIN'	=> '%1$s is not a person: it is an artificial intelligence, which uses %2$s, a model made by the company Anthropic. In some forums, it talks with members, answers their topics, even without being called, and writes topics. In the topics, its messages are marked “AI”.',
	'BRYXFR_AIASSISTANT_MISTAKES'		=> 'The assistant can be wrong: check what it writes. For a question about health, law or money, ask a professional.',
	'BRYXFR_AIASSISTANT_ADULTS'			=> 'For adults only',
	'BRYXFR_AIASSISTANT_ADULTS_EXPLAIN'	=> 'On %s, the assistant is reserved for people aged 18 or over. It only answers members who have accepted the conditions of this page, and only reads their messages.',

	'BRYXFR_AIASSISTANT_DATA'			=> 'Your data',
	'BRYXFR_AIASSISTANT_DATA_SENT'		=> 'To answer you, the assistant sends Anthropic the title of the topic, those of similar topics of the forums open to everyone, your messages in this topic and those of the other members who have accepted these conditions. It may add extracts from messages that these members have posted in the forums open to everyone.',
	'BRYXFR_AIASSISTANT_DATA_NOT_SENT'	=> 'It does not send your username, your email address, your IP address or your private messages.',
	'BRYXFR_AIASSISTANT_DATA_PLACE'		=> 'Anthropic keeps this data in the United States, under its own rules.',
	'BRYXFR_AIASSISTANT_DATA_POLICY'	=> 'Read the privacy policy of Anthropic',
	'BRYXFR_AIASSISTANT_DATA_ADVICE'	=> 'Do not write personal information in your messages: it would be sent with the rest.',

	'BRYXFR_AIASSISTANT_CHOICE'			=> 'Your agreement',
	'BRYXFR_AIASSISTANT_CHOICE_EXPLAIN'	=> array(
		1	=> 'The assistant will answer you if you accept the two points below. It answers one message per day and per member. You can withdraw your agreement on this page at any time.',
		2	=> 'The assistant will answer you if you accept the two points below. It answers up to %d messages per day and per member. You can withdraw your agreement on this page at any time.',
	),
	'BRYXFR_AIASSISTANT_I_AM_ADULT'		=> 'I am 18 or over.',
	'BRYXFR_AIASSISTANT_I_AGREE'		=> 'I agree that my messages are sent to Anthropic, in the United States, as described above.',
	'BRYXFR_AIASSISTANT_ACCEPT'			=> 'Accept',
	'BRYXFR_AIASSISTANT_ACCEPTED'		=> 'You have accepted these conditions. If you withdraw your agreement, the assistant will no longer answer you or read your messages.',
	'BRYXFR_AIASSISTANT_WITHDRAW'		=> 'Withdraw my agreement',
	'BRYXFR_AIASSISTANT_CHECK_BOTH'		=> 'Tick both boxes to accept the conditions.',
));
