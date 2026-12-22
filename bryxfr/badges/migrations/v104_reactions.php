<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\badges\migrations;

/**
 * Badges and Levels 1.0.4: reactions. Table, settings and permission, unless the former Reactions extension left them.
 */
class v104_reactions extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_reactions');
	}

	public static function depends_on()
	{
		return array('\bryxfr\badges\migrations\v101');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_reactions'	=> array(
					'COLUMNS'		=> array(
						'post_id'			=> array('ULINT', 0),
						'user_id'			=> array('ULINT', 0),
						'reaction_type'		=> array('VCHAR:16', ''),
						'reaction_time'		=> array('TIMESTAMP', 0),
					),
					'PRIMARY_KEY'	=> array('post_id', 'user_id'),
					'KEYS'			=> array(
						'user_id'		=> array('INDEX', 'user_id'),
						'post_time'		=> array('INDEX', array('post_id', 'reaction_time')),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_reactions',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_reactions_rate', 30)),
			array('config.add', array('bryxfr_reactions_top_count', 3)),
			array('config.add', array('bryxfr_reactions_top_posts', 20)),

			array('permission.add', array('u_bryxfr_reactions')),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_STANDARD')),
				array('permission.permission_set', array('ROLE_USER_STANDARD', 'u_bryxfr_reactions')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_FULL')),
				array('permission.permission_set', array('ROLE_USER_FULL', 'u_bryxfr_reactions')),
			)),
			array('permission.permission_set', array('REGISTERED', 'u_bryxfr_reactions', 'group')),
		);
	}
}
