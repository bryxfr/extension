<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\avatarresize;

/**
 * Extension base.
 */
class ext extends \phpbb\extension\base
{
	/**
	 * Requires phpBB 3.3.0 or later and PHP 7.2 or later. The GD extension of PHP is only needed to resize the avatars
	 * that are sent: without it, this feature stays off and the thumbnails still work.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}
}
