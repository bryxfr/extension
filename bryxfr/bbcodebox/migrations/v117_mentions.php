<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\bbcodebox\migrations;

/**
 * BBCode Box 1.1.7: permission to mention, unless the former Mentions extension left it.
 */
class v117_mentions extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_mentions_enabled']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\bbcodebox\migrations\v117_models_forums');
	}

	public function update_data()
	{
		return array(
			array('permission.add', array('u_bryxfr_mentions')),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_STANDARD')),
				array('permission.permission_set', array('ROLE_USER_STANDARD', 'u_bryxfr_mentions')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_FULL')),
				array('permission.permission_set', array('ROLE_USER_FULL', 'u_bryxfr_mentions')),
			)),
			array('permission.permission_set', array('REGISTERED', 'u_bryxfr_mentions', 'group')),
		);
	}
}
