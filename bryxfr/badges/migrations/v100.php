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
 * Badges and Levels 1.0.0: counters of the members and settings. The counters are filled by the first recount.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_column_exists($this->table_prefix . 'users', 'user_bryxfr_badges_level');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array(
			'add_columns'	=> array(
				$this->table_prefix . 'users'	=> array(
					'user_bryxfr_badges_topics'		=> array('UINT', 0),
					'user_bryxfr_badges_reactions'	=> array('UINT', 0),
					'user_bryxfr_badges_level'		=> array('TINT:4', -1),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_columns'	=> array(
				$this->table_prefix . 'users'	=> array(
					'user_bryxfr_badges_topics',
					'user_bryxfr_badges_reactions',
					'user_bryxfr_badges_level',
				),
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_badges_post_level', 1)),
			array('config.add', array('bryxfr_badges_topic_points', 2)),
			array('config.add', array('bryxfr_badges_reaction_points', 1)),
			array('config.add', array('bryxfr_badges_ready', 0)),
			array('config.add', array('bryxfr_badges_resync_from', 0, true)),
			array('config.add', array('bryxfr_badges_resync_last', 0, true)),
		);
	}
}
