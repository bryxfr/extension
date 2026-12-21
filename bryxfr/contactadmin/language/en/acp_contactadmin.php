<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_CONTACTADMIN_SETTINGS_EXPLAIN'		=> 'Contact page for guests and members, which replaces the contact form of phpBB, and how the requests reach the team.',
	'ACP_BRYXFR_CONTACTADMIN_PAGE'					=> 'Contact page',
	'ACP_BRYXFR_CONTACTADMIN_ENABLED'				=> 'Use this contact page',
	'ACP_BRYXFR_CONTACTADMIN_ENABLED_EXPLAIN'		=> 'The “Contact us” link and the contact form of phpBB lead to this page.',
	'ACP_BRYXFR_CONTACTADMIN_REASONS'				=> 'Reasons',
	'ACP_BRYXFR_CONTACTADMIN_REASONS_EXPLAIN'		=> 'One reason per line, 50 at most. Leave empty to ask for no reason.',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA'				=> 'Visual confirmation',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_EXPLAIN'		=> 'Uses the anti-spam plugin set in Spambot countermeasures.',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_0'				=> 'Nobody',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_1'				=> 'Guests',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_2'				=> 'Everyone',
	'ACP_BRYXFR_CONTACTADMIN_CONSENT'				=> 'Ask for consent',
	'ACP_BRYXFR_CONTACTADMIN_CONSENT_EXPLAIN'		=> 'A box to tick, linked to the privacy policy of the board, before sending.',
	'ACP_BRYXFR_CONTACTADMIN_HOURLY_LIMIT'			=> 'Messages per hour',
	'ACP_BRYXFR_CONTACTADMIN_HOURLY_LIMIT_EXPLAIN'	=> 'Most messages sent in an hour from one IP address or by one member.',

	'ACP_BRYXFR_CONTACTADMIN_DELIVERY'				=> 'Delivery',
	'ACP_BRYXFR_CONTACTADMIN_METHOD'				=> 'Send requests by',
	'ACP_BRYXFR_CONTACTADMIN_METHOD_EXPLAIN'		=> 'A private message or a topic is sent by the account below. When it cannot be sent, the request goes by email and the error log says why, at most once an hour.',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS'			=> 'Recipients',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_EXPLAIN'	=> 'Who receives the emails and private messages. The board contact address only receives emails; private messages then go to the administrators.',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_ADMINS'		=> 'All administrators',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_CONTACT'	=> 'Board contact address',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_FOUNDERS'	=> 'Founders',
	'ACP_BRYXFR_CONTACTADMIN_BOT'					=> 'Sending account',
	'ACP_BRYXFR_CONTACTADMIN_BOT_EXPLAIN'			=> 'Username of the member account that sends the private messages and posts the topics, for example a dedicated “Contact” account.',
	'ACP_BRYXFR_CONTACTADMIN_BOT_UNKNOWN'			=> 'The sending account does not exist or is not an active member.',
	'ACP_BRYXFR_CONTACTADMIN_BOT_REQUIRED'			=> 'A sending account is needed to send requests by private message or as topics.',
	'ACP_BRYXFR_CONTACTADMIN_FORUM'					=> 'Forum of the topics',
	'ACP_BRYXFR_CONTACTADMIN_FORUM_EXPLAIN'			=> 'Forum where each request becomes a topic. Choose a forum only the team can read.',
	'ACP_BRYXFR_CONTACTADMIN_FORUM_NONE'			=> 'No forum',
	'ACP_BRYXFR_CONTACTADMIN_FORUM_REQUIRED'		=> 'Choose a forum to send requests as topics.',

	'ACP_BRYXFR_CONTACTADMIN_LOG'					=> 'Log of the requests',
	'ACP_BRYXFR_CONTACTADMIN_RETENTION'				=> 'Keep requests for',
	'ACP_BRYXFR_CONTACTADMIN_RETENTION_EXPLAIN'		=> 'Older requests are deleted once a day.',
	'ACP_BRYXFR_CONTACTADMIN_RETENTION_NOTE'		=> array(
		1	=> 'Requests are kept %d day.',
		2	=> 'Requests are kept %d days.',
	),
	'ACP_BRYXFR_CONTACTADMIN_TOTAL'					=> array(
		0	=> 'No request.',
		1	=> '%d request.',
		2	=> '%d requests.',
	),
	'ACP_BRYXFR_CONTACTADMIN_NO_REQUEST'			=> 'No request has been received.',
	'ACP_BRYXFR_CONTACTADMIN_REQUEST'				=> 'Request',
	'ACP_BRYXFR_CONTACTADMIN_SENDER'				=> 'Sender',
	'ACP_BRYXFR_CONTACTADMIN_DELIVERED'				=> 'Sent by',
	'ACP_BRYXFR_CONTACTADMIN_MESSAGE'				=> 'Message',
	'ACP_BRYXFR_CONTACTADMIN_NOT_DELIVERED'			=> 'Not delivered',
	'ACP_BRYXFR_CONTACTADMIN_DELETE_CONFIRM'		=> 'Delete the marked requests?',
	'ACP_BRYXFR_CONTACTADMIN_DELETED'				=> 'The marked requests have been deleted.',

	'ACP_BRYXFR_CONTACTADMIN_GUESTS'				=> 'Guests',
	'ACP_BRYXFR_CONTACTADMIN_CHECK_NAME'			=> 'Check the name of guests',
	'ACP_BRYXFR_CONTACTADMIN_CHECK_NAME_EXPLAIN'	=> 'The name follows the rules of usernames (length, characters) and must not belong to a member.',
	'ACP_BRYXFR_CONTACTADMIN_CHECK_EMAIL'			=> 'Check the email address of guests',
	'ACP_BRYXFR_CONTACTADMIN_CHECK_EMAIL_EXPLAIN'	=> 'The address must not belong to a member nor be banned. Guests always type it twice.',
	'ACP_BRYXFR_CONTACTADMIN_MAX_ATTEMPTS'			=> 'Attempts of the visual confirmation',
	'ACP_BRYXFR_CONTACTADMIN_MAX_ATTEMPTS_EXPLAIN'	=> 'Most attempts per session. 0 means no limit.',
	'ACP_BRYXFR_CONTACTADMIN_ATTACHMENTS'			=> 'Allow a file',
	'ACP_BRYXFR_CONTACTADMIN_ATTACHMENTS_EXPLAIN'	=> 'One file joined to a request sent by private message or as a topic, for users allowed to attach files there (forum and user permissions, or private message attachments). Not with emails.',

	'ACP_BRYXFR_CONTACTADMIN_STATUS'				=> 'Status',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_ALL'			=> 'All',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_OPEN'			=> 'Open',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_ANSWERED'		=> 'Answered',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_CLOSED'			=> 'Closed',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_INVALID'		=> 'Choose a status.',
	'ACP_BRYXFR_CONTACTADMIN_FOLLOW_UP'				=> 'Follow-up',
	'ACP_BRYXFR_CONTACTADMIN_NOTE'					=> 'Note of the team',
	'ACP_BRYXFR_CONTACTADMIN_NOTE_EXPLAIN'			=> 'Only shown in this page, %d characters at most.',
	'ACP_BRYXFR_CONTACTADMIN_NOTE_TOO_LONG'			=> 'The note must have %d characters at most.',
	'ACP_BRYXFR_CONTACTADMIN_URL'					=> 'Link to the answer',
	'ACP_BRYXFR_CONTACTADMIN_URL_EXPLAIN'			=> 'Address beginning with http:// or https://, or a path of the board beginning with /.',
	'ACP_BRYXFR_CONTACTADMIN_URL_INVALID'			=> 'The link to the answer is not valid.',
	'ACP_BRYXFR_CONTACTADMIN_HANDLED'				=> 'Followed up on %s',
	'ACP_BRYXFR_CONTACTADMIN_TOPIC'					=> 'Topic',
	'ACP_BRYXFR_CONTACTADMIN_EDIT'					=> 'Follow up',
	'ACP_BRYXFR_CONTACTADMIN_REQUEST_SAVED'			=> 'The follow-up of the request has been saved.',
	'ACP_BRYXFR_CONTACTADMIN_REQUEST_NOT_FOUND'		=> 'This request does not exist.',
));
