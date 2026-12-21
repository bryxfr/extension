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
	'BRYXFR_CONTACTADMIN'					=> 'Contact the administrators',
	'BRYXFR_CONTACTADMIN_EXPLAIN'			=> 'Use this form to write to the board team. Every field is required.',
	'BRYXFR_CONTACTADMIN_DISABLED'			=> 'The contact page is not available.',
	'BRYXFR_CONTACTADMIN_SENT'				=> 'Your message has been sent to the board team. Thank you.',
	'BRYXFR_CONTACTADMIN_NAME'				=> 'Your name',
	'BRYXFR_CONTACTADMIN_EMAIL'				=> 'Your email address',
	'BRYXFR_CONTACTADMIN_EMAIL_EXPLAIN'		=> 'The answer will be sent to this address.',
	'BRYXFR_CONTACTADMIN_REASON'			=> 'Reason',
	'BRYXFR_CONTACTADMIN_REASON_CHOOSE'		=> 'Choose a reason',
	'BRYXFR_CONTACTADMIN_CONSENT'			=> 'I agree that the board team keeps my name, my email address, my IP address and this message to answer me (see the <a href="%s">privacy policy</a>).',
	'BRYXFR_CONTACTADMIN_FROM'				=> 'From',

	'BRYXFR_CONTACTADMIN_EMAIL_CONFIRM'		=> 'Confirm your email address',
	'BRYXFR_CONTACTADMIN_EMAIL_MISMATCH'	=> 'The two email addresses are not the same.',
	'BRYXFR_CONTACTADMIN_EMAIL_INVALID_EMAIL'	=> 'Enter a valid email address.',
	'BRYXFR_CONTACTADMIN_EMAIL_TAKEN_EMAIL'	=> 'This email address belongs to a member: log in to write to the team.',
	'BRYXFR_CONTACTADMIN_USERNAME_TAKEN_USERNAME'	=> 'This name belongs to a member: choose another one, or log in.',
	'BRYXFR_CONTACTADMIN_TOO_MANY_ATTEMPTS'	=> 'You have exceeded the number of attempts of the visual confirmation.',
	'BRYXFR_CONTACTADMIN_FILE'				=> 'File',
	'BRYXFR_CONTACTADMIN_FILE_EXPLAIN'		=> 'Optional. One file, %s at most, of a type allowed on the board.',
	'BRYXFR_CONTACTADMIN_COPY'				=> 'Send me a copy of this email',

	'BRYXFR_CONTACTADMIN_NAME_LENGTH'		=> 'Your name must have between %1$d and %2$d characters.',
	'BRYXFR_CONTACTADMIN_SUBJECT_LENGTH'	=> 'The subject must have between %1$d and %2$d characters.',
	'BRYXFR_CONTACTADMIN_MESSAGE_LENGTH'	=> 'The message must have between %1$d and %2$d characters.',
	'BRYXFR_CONTACTADMIN_REASON_MISSING'	=> 'Choose a reason from the list.',
	'BRYXFR_CONTACTADMIN_CONSENT_MISSING'	=> 'Tick the box to agree that your message and your details are kept.',
	'BRYXFR_CONTACTADMIN_LIMIT'				=> array(
		1	=> 'You can send %d message per hour. Try again later.',
		2	=> 'You can send %d messages per hour. Try again later.',
	),

	'BRYXFR_CONTACTADMIN_METHOD_EMAIL'		=> 'Email',
	'BRYXFR_CONTACTADMIN_METHOD_PM'			=> 'Private message',
	'BRYXFR_CONTACTADMIN_METHOD_TOPIC'		=> 'Topic',
	'BRYXFR_CONTACTADMIN_PROBLEM_PM_OFF'	=> 'private messages are disabled on the board',
	'BRYXFR_CONTACTADMIN_PROBLEM_SENDER'	=> 'the sending account is missing or not valid',
	'BRYXFR_CONTACTADMIN_PROBLEM_RECIPIENT'	=> 'there is no recipient',
	'BRYXFR_CONTACTADMIN_PROBLEM_FORUM'		=> 'the forum is missing or does not accept posts',
));
