<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

/**
 * Runs a reset confirmed in the ACP.
 *
 * This page works without the board: it replaces its tables, its extensions and this very file. It only obeys the
 * single-use key that the ACP gives to a founder, checked by the runner before anything else.
 */

/**
 * @ignore
 */
define('IN_PHPBB', true);

// Always true in a page called by the browser: phpBB's extension validator asks for this check in every file.
if (!defined('IN_PHPBB'))
{
	exit;
}

$phpbb_root_path = (defined('PHPBB_ROOT_PATH')) ? PHPBB_ROOT_PATH : './../../../';

// Absolute path: the folder of this page, from which a relative path starts, moves at the end of the reset.
$phpbb_root_path = str_replace('\\', '/', realpath($phpbb_root_path)) . '/';
$phpEx = substr(strrchr(__FILE__, '.'), 1);

require($phpbb_root_path . 'includes/startup.' . $phpEx);
require($phpbb_root_path . 'phpbb/class_loader.' . $phpEx);

$phpbb_class_loader = new \phpbb\class_loader('phpbb\\', "{$phpbb_root_path}phpbb/", $phpEx);
$phpbb_class_loader->register();
$phpbb_class_loader_ext = new \phpbb\class_loader('\\', "{$phpbb_root_path}ext/", $phpEx);
$phpbb_class_loader_ext->register();

require($phpbb_root_path . 'includes/functions.' . $phpEx);
require($phpbb_root_path . 'includes/functions_content.' . $phpEx);
require($phpbb_root_path . 'includes/functions_compatibility.' . $phpEx);
require($phpbb_root_path . 'includes/functions_user.' . $phpEx);
require($phpbb_root_path . 'includes/utf/utf_tools.' . $phpEx);

$phpbb_request = new \phpbb\request\request(new \phpbb\request\type_cast_helper(), false);

$runner = new \bryxfr\boardreset\runner($phpbb_root_path, $phpEx);
$runner->run($phpbb_request->variable('job', ''), $phpbb_request->variable('token', ''));
