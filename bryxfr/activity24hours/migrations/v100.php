<?php
/**
 *
 * Activity Overview. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\activity24hours\migrations;

/**
 * Activity Overview 1.0.0: settings, record, permission and an index on the last visit of the members.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_activity24hours_period']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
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
			array('config.add', array('bryxfr_activity24hours_record', 0, true)),
			array('config.add', array('bryxfr_activity24hours_record_time', 0, true)),
			array('config.add', array('bryxfr_activity24hours_record_period', 0, true)),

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
