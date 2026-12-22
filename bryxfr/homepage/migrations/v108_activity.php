<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\migrations;

/**
 * Home Panel 1.0.8: period and permission of the activity block, index on the last visit of the members, unless the
 * former Activity Overview extension left them.
 */
class v108_activity extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_activity24hours_period']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\homepage\migrations\v104');
	}

	public function update_schema()
	{
		return array(
			'add_index'	=> array(
				$this->table_prefix . 'users'	=> array(
					'bryxfr_a24h_lastvisit'	=> array('user_lastvisit'),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_keys'	=> array(
				$this->table_prefix . 'users'	=> array(
					'bryxfr_a24h_lastvisit',
				),
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_activity24hours_period', 24)),
			array('config.add', array('bryxfr_activity24hours_unit', 'hours')),

			array('permission.add', array('u_bryxfr_activity24hours_view')),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_STANDARD')),
				array('permission.permission_set', array('ROLE_USER_STANDARD', 'u_bryxfr_activity24hours_view')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_FULL')),
				array('permission.permission_set', array('ROLE_USER_FULL', 'u_bryxfr_activity24hours_view')),
			)),
			array('permission.permission_set', array('REGISTERED', 'u_bryxfr_activity24hours_view', 'group')),
		);
	}
}
