<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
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
	'BRYXFR_MTK_RESIZE_REFUSED'	=> 'This image cannot be used as an avatar: it is damaged or holds hidden information that cannot be removed. Save it again with an image editor, then upload the new file.',

	'BRYXFR_MTK_RESIZE_CLI_DESCRIPTION'	=> 'Removes the hidden information of the avatars already uploaded and makes them lighter.',
	'BRYXFR_MTK_RESIZE_CLI_APPLY'		=> 'Write the cleaned avatars. Without this option, the space saved is only computed.',
	'BRYXFR_MTK_RESIZE_CLI_NO_FOLDER'	=> 'The avatar folder %s does not exist.',
	'BRYXFR_MTK_RESIZE_CLI_NO_GD'		=> 'The GD extension of PHP is not installed on this server: the avatars cannot be processed.',
	'BRYXFR_MTK_RESIZE_CLI_SKIPPED'		=> '%s left as it is: it cannot be processed.',
	'BRYXFR_MTK_RESIZE_CLI_SUMMARY'		=> 'Avatars read: %1$d; cleaned: %2$d; left as they are: %3$d. Space saved: %4$s.',
	'BRYXFR_MTK_RESIZE_CLI_DRY_RUN'		=> 'Nothing was written: run the command again with --apply.',
));
