<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Extension base: keeps permanently deleted content so that administrators can restore it.
 */
class ext extends \phpbb\extension\base
{
	/**
	 * Requires phpBB 3.3.19 or later and PHP 7.2 or later.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.19', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}
}
