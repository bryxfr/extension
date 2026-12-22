<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_BOARDRESET_EXPLAIN'		=> 'Puts the board back into the state of a new phpBB installation. Nothing is erased on this page: a backup is made first, then a confirmation is asked.',
	'ACP_BRYXFR_BOARDRESET_FOUNDERS'	=> 'Only founders can reset the board.',

	'ACP_BRYXFR_BOARDRESET_OBSTACLES'	=> 'The reset cannot start',
	'ACP_BRYXFR_BOARDRESET_NO_VERSION'	=> 'This version of the extension does not know phpBB %1$s, or its database was not updated. Known versions: %2$s.',
	'ACP_BRYXFR_BOARDRESET_NO_PREFIX'	=> 'The tables of the board have no prefix: nothing tells them from the other tables of the database.',
	'ACP_BRYXFR_BOARDRESET_NO_VIEW'		=> '%s is not an ordinary table: phpBB cannot save it.',
	'ACP_BRYXFR_BOARDRESET_NO_WRITE'	=> 'The folder %s is not writable, or is a link to another place.',
	'ACP_BRYXFR_BOARDRESET_NO_HTACCESS'	=> 'The file store/.htaccess is missing: the backup would not be protected. Put back the one delivered with phpBB.',

	'ACP_BRYXFR_BOARDRESET_ERASED'			=> 'What the reset takes away',
	'ACP_BRYXFR_BOARDRESET_CONTENT'			=> 'Forums, topics, private messages, settings, permissions and members: every table of the board',
	'ACP_BRYXFR_BOARDRESET_CONTENT_SIZE'	=> '%1$d tables, %2$s',
	'ACP_BRYXFR_BOARDRESET_SHOW_TABLES'		=> 'Show the tables',
	'ACP_BRYXFR_BOARDRESET_FOLDERS'			=> 'Files added to the board',
	'ACP_BRYXFR_BOARDRESET_FOLDERS_EXPLAIN'	=> 'Attachments, avatars, smilies, ranks… They are moved into the backup, not erased.',
	'ACP_BRYXFR_BOARDRESET_ITEMS'			=> 'Number of items: %d',

	'ACP_BRYXFR_BOARDRESET_LEFT'					=> 'What stays',
	'ACP_BRYXFR_BOARDRESET_LEFT_ACCOUNT'			=> 'Your account',
	'ACP_BRYXFR_BOARDRESET_LEFT_ACCOUNT_TEXT'		=> 'Its name, password and e-mail address. It becomes the only administrator.',
	'ACP_BRYXFR_BOARDRESET_LEFT_MEMBERS_TEXT'		=> 'Kept or not, as you choose when you confirm the reset.',
	'ACP_BRYXFR_BOARDRESET_LEFT_SERVER'				=> 'Settings of the server',
	'ACP_BRYXFR_BOARDRESET_LEFT_SERVER_TEXT'		=> 'config.php, address of the board, cookies and sending of e-mails.',
	'ACP_BRYXFR_BOARDRESET_LEFT_EXTENSIONS'			=> 'Extensions, styles and languages',
	'ACP_BRYXFR_BOARDRESET_LEFT_EXTENSIONS_TEXT'	=> 'Their files stay in place. Their data and settings go with the tables: enable or install them again on the new board.',
	'ACP_BRYXFR_BOARDRESET_LEFT_OTHERS'				=> 'Other boards of the database',
	'ACP_BRYXFR_BOARDRESET_LEFT_OTHERS_EXPLAIN'		=> 'Prefixes of tables that are neither saved nor erased.',
	'ACP_BRYXFR_BOARDRESET_LEFT_UNKNOWN'			=> 'Unknown files and folders',
	'ACP_BRYXFR_BOARDRESET_LEFT_UNKNOWN_EXPLAIN'	=> 'They are not part of phpBB: neither saved nor moved.',

	'ACP_BRYXFR_BOARDRESET_BACKUP'			=> 'Backup',
	'ACP_BRYXFR_BOARDRESET_BACKUP_EXPLAIN'	=> 'The board is closed to members, then each table is saved by phpBB, loaded back and compared with the original.',
	'ACP_BRYXFR_BOARDRESET_START'			=> 'Close the board and make the backup',
	'ACP_BRYXFR_BOARDRESET_PROGRESS'		=> 'Backup in progress: %1$d of %2$d tables saved and checked.',
	'ACP_BRYXFR_BOARDRESET_NEXT'			=> 'Continue the backup',
	'ACP_BRYXFR_BOARDRESET_SAVED'			=> 'The backup is complete and checked. The board is closed.',
	'ACP_BRYXFR_BOARDRESET_FILE'			=> 'Backup of the tables',
	'ACP_BRYXFR_BOARDRESET_CHECKED'			=> '%1$d tables and %2$d rows, same as the originals',
	'ACP_BRYXFR_BOARDRESET_CREATED'			=> 'Made on',
	'ACP_BRYXFR_BOARDRESET_CANCEL'			=> 'Cancel and open the board again',
	'ACP_BRYXFR_BOARDRESET_CANCELLED'		=> 'The reset is cancelled. The board is back as it was; a finished backup stays in Maintenance » Restore.',

	'ACP_BRYXFR_BOARDRESET_CONFIRM'				=> 'Reset the board',
	'ACP_BRYXFR_BOARDRESET_CONFIRM_EXPLAIN'		=> 'The board becomes a new one, in English, without any of its messages. The only way back is to restore the backup.',
	'ACP_BRYXFR_BOARDRESET_MEMBERS'				=> 'Accounts of the members',
	'ACP_BRYXFR_BOARDRESET_MEMBERS_EXPLAIN'		=> 'Name, password, e-mail address and registration date, with the creation date of the board. Every other account becomes an ordinary member with no post, former administrators included. Inactive accounts stay inactive, and current bans stay in force.',
	'ACP_BRYXFR_BOARDRESET_MEMBERS_KEEP'		=> 'Keep them (%d besides yours). Without this box, the board starts with your account only.',
	'ACP_BRYXFR_BOARDRESET_PHRASE'				=> 'RESET THE BOARD',
	'ACP_BRYXFR_BOARDRESET_PHRASE_LABEL'		=> 'Type this phrase',
	'ACP_BRYXFR_BOARDRESET_PHRASE_WRONG'		=> 'The phrase typed is not the expected one. Nothing has changed.',
	'ACP_BRYXFR_BOARDRESET_PASSWORD'			=> 'Your password',
	'ACP_BRYXFR_BOARDRESET_PASSWORD_EXPLAIN'	=> 'Password of the account %s, which stays the same after the reset.',
	'ACP_BRYXFR_BOARDRESET_PASSWORD_WRONG'		=> 'The password is wrong. Nothing has changed.',
	'ACP_BRYXFR_BOARDRESET_SUBMIT'				=> 'Reset the board now',
	'ACP_BRYXFR_BOARDRESET_EXPIRED'				=> 'The backup is more than one hour old, or the board was opened or changed since then. Cancel, then make a new one.',
));
