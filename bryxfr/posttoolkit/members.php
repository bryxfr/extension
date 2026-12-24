<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit;

/**
 * Tells members from guests and bots, the same way everywhere in the extension.
 */
class members
{
	/**
	 * Registered member, not a bot.
	 *
	 * @param \phpbb\user $user
	 * @return bool
	 */
	public static function is_member(\phpbb\user $user)
	{
		return !empty($user->data['is_registered']) && empty($user->data['is_bot']);
	}
}
