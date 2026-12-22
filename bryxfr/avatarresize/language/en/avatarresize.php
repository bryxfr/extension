<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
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
	'BRYXFR_AVATARRESIZE_REFUSED'			=> 'This image cannot be used as avatar: its structure is damaged or it hides information that cannot be removed. Save it again with an image editor and send the new file.',

	'BRYXFR_AVATARRESIZE_CLI_DESCRIPTION'	=> 'Removes the metadata of the avatars already uploaded and makes them lighter.',
	'BRYXFR_AVATARRESIZE_CLI_APPLY'			=> 'Write the cleaned avatars. Without this option, the gain is only computed.',
	'BRYXFR_AVATARRESIZE_CLI_NO_FOLDER'		=> 'The avatar folder %s does not exist.',
	'BRYXFR_AVATARRESIZE_CLI_NO_GD'			=> 'The GD extension of PHP is missing on this server: the avatars cannot be processed.',
	'BRYXFR_AVATARRESIZE_CLI_SKIPPED'		=> '%s left as it is: it cannot be processed.',
	'BRYXFR_AVATARRESIZE_CLI_SUMMARY'		=> '%1$d avatar(s) read, %2$d cleaned, %3$d left as they are. Space saved: %4$s.',
	'BRYXFR_AVATARRESIZE_CLI_DRY_RUN'		=> 'Nothing was written: run the command again with --apply.',
));
