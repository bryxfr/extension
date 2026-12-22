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
	'BRYXFR_BOARDRESET_LANG'		=> 'en',
	'BRYXFR_BOARDRESET_DIRECTION'	=> 'ltr',
	'BRYXFR_BOARDRESET_TITLE'		=> 'Board reset',

	'BRYXFR_BOARDRESET_STEP_MEMBERS'	=> 'The new board is ready. The accounts of the members are being copied: %1$d of %2$d.',
	'BRYXFR_BOARDRESET_STEP_SWAP'	=> 'The new board is ready. It now replaces the former one.',
	'BRYXFR_BOARDRESET_STEP_FILES'	=> 'The new board is in place. The files added to the former one are being moved into the backup.',
	'BRYXFR_BOARDRESET_STEP_BUSY'	=> 'A step is still running.',
	'BRYXFR_BOARDRESET_WAIT'		=> 'Keep this page open: the next step starts automatically.',
	'BRYXFR_BOARDRESET_CONTINUE'	=> 'Continue',
	'BRYXFR_BOARDRESET_RETRY'		=> 'Try again',
	'BRYXFR_BOARDRESET_INDEX'		=> 'Go to the board',

	'BRYXFR_BOARDRESET_DONE'		=> 'The board is as good as new. Log in with your usual username and password.',
	'BRYXFR_BOARDRESET_DONE_BACKUP'	=> 'The backup of the tables, the former files and the way to restore them:',
	'BRYXFR_BOARDRESET_DONE_KEPT'	=> 'These items could not be moved and are still in place:',
	'BRYXFR_BOARDRESET_NOTICE'		=> "BACKUP MADE BEFORE A BOARD RESET\n\nTo bring the former board back:\n\n1. Files: move everything that is in\n   %1\$s\n   back to the root of the board, folder by folder, with FTP or the file manager of your host.\n   Include the hidden files, such as .htaccess if there is one.\n2. Tables: in the Administration Control Panel, open Maintenance › Database › Restore,\n   select the backup\n   %2\$s\n   by its date and start the restoration. Every table of the board is replaced by the one of the backup.\n3. Log in again with your former account, then purge the cache of phpBB.\n\nKeep this folder and the backup until you are happy with the new board. They hold personal data: delete them with FTP afterwards.\n\nTables in the backup, with their number of rows:\n%3\$s",

	'BRYXFR_BOARDRESET_UNTOUCHED'	=> 'Nothing has changed: the former board is still in place, closed. Try again, or cancel the reset in the Administration Control Panel.',
	'BRYXFR_BOARDRESET_RESUME'		=> 'The new board is already in place. Try again to finish the clean-up.',

	'BRYXFR_BOARDRESET_ERROR_TOKEN'		=> 'This link is not valid or has expired. Start the reset from the Administration Control Panel.',
	'BRYXFR_BOARDRESET_ERROR_LOCKED'	=> 'Another step of the reset is running. Try again in a moment.',
	'BRYXFR_BOARDRESET_ERROR_CONNECT'	=> 'The database does not respond.',
	'BRYXFR_BOARDRESET_ERROR_SQL'		=> 'The database refused a query: %1$s (%2$s)',
	'BRYXFR_BOARDRESET_ERROR_WRITE'		=> 'Writing failed: %s. Check the free disk space and the write permissions.',
	'BRYXFR_BOARDRESET_ERROR_PART'		=> 'The backup of %s is not identical to the original. The reset stops here, nothing was erased.',
	'BRYXFR_BOARDRESET_ERROR_BUSY'		=> '%s keeps changing while it is being backed up. Try again when the board is less busy.',
	'BRYXFR_BOARDRESET_ERROR_CHANGED'	=> 'The backup or the tables of the board have changed since the check. Cancel, then make a new backup.',
	'BRYXFR_BOARDRESET_ERROR_FOUNDER'	=> 'The founder account to keep was not found.',
	'BRYXFR_BOARDRESET_ERROR_BUILD'		=> 'phpBB’s installer could not build the new board: %s',
	'BRYXFR_BOARDRESET_ERROR_PHP'		=> '%1$s (%2$s, line %3$d)',
));
