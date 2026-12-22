<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\migrations;

use bryxfr\membertoolkit\features;

/**
 * Member Toolkit 1.0.0: counters of the members, table of the reactions, settings and permission.
 *
 * Every name is new: tables, columns and settings that a former extension may have left on the board are neither read
 * nor changed. The counters are filled by the first recount.
 */
class v100 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array(
			'add_columns'	=> array(
				$this->table_prefix . 'users'	=> array(
					'user_bryxfr_mtk_topics'	=> array('UINT', 0),
					'user_bryxfr_mtk_reactions'	=> array('UINT', 0),
					'user_bryxfr_mtk_level'		=> array('TINT:4', -1),
				),
			),
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_mtk_reactions'	=> array(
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
			'drop_columns'	=> array(
				$this->table_prefix . 'users'	=> array(
					'user_bryxfr_mtk_topics',
					'user_bryxfr_mtk_reactions',
					'user_bryxfr_mtk_level',
				),
			),
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_mtk_reactions',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array(features::RESIZE, 1)),
			array('config.add', array(features::RESIZE . '_quality', 85)),
			array('config.add', array(features::RESIZE . '_strip', 1)),
			array('config.add', array(features::RESIZE . '_max_megapixels', 40)),
			array('config.add', array(features::RESIZE . '_max_upload', 8192)),

			array('config.add', array(features::THUMBNAILS, 1)),

			array('config.add', array(features::BADGES, 1)),
			array('config.add', array(features::BADGES . '_post_level', 1)),
			array('config.add', array(features::BADGES . '_topic_points', 2)),
			array('config.add', array(features::BADGES . '_reaction_points', 1)),
			array('config.add', array(features::BADGES . '_ready', 0)),
			array('config.add', array(features::BADGES . '_resync_from', 0, true)),
			array('config.add', array(features::BADGES . '_resync_last', 0, true)),

			array('config.add', array(features::REACTIONS, 1)),
			array('config.add', array(features::REACTIONS . '_rate', 30)),
			array('config.add', array(features::REACTIONS . '_top_count', 3)),
			array('config.add', array(features::REACTIONS . '_top_posts', 20)),

			array('permission.add', array('u_bryxfr_membertoolkit_react')),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_STANDARD')),
				array('permission.permission_set', array('ROLE_USER_STANDARD', 'u_bryxfr_membertoolkit_react')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_FULL')),
				array('permission.permission_set', array('ROLE_USER_FULL', 'u_bryxfr_membertoolkit_react')),
			)),
			array('permission.permission_set', array('REGISTERED', 'u_bryxfr_membertoolkit_react', 'group')),
		);
	}
}
