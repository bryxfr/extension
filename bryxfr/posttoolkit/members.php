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

	/**
	 * Whether the current user may see the names of the members, by the rule of the member list of phpBB.
	 *
	 * @param \phpbb\auth\auth $auth
	 * @return bool
	 */
	public static function may_list(\phpbb\auth\auth $auth)
	{
		return (bool) $auth->acl_gets('u_viewprofile', 'a_user', 'a_useradd', 'a_userdel');
	}

	/**
	 * Whether phpBB works by itself, on the command line or in a scheduled task started by a page. The stored texts that
	 * it then parses again must not depend on the visitor of this page.
	 *
	 * @param \phpbb\user $user
	 * @return bool
	 */
	public static function is_system(\phpbb\user $user)
	{
		return PHP_SAPI === 'cli' || (isset($user->page['page_name']) && preg_match('#^app\.\w+/cron/#', $user->page['page_name']));
	}
}
