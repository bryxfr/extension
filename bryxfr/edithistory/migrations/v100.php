<?php
/**
 *
 * Edit History. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\edithistory\migrations;

/**
 * Edit History 1.0.0: versions table and settings.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_edithistory');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_edithistory'	=> array(
					'COLUMNS'		=> array(
						'version_id'		=> array('UINT', null, 'auto_increment'),
						'post_id'			=> array('ULINT', 0),
						'version_time'		=> array('TIMESTAMP', 0),
						'version_reason'	=> array('STEXT_UNI', ''),
						'version_user_id'	=> array('ULINT', 0),
						'replaced_time'		=> array('TIMESTAMP', 0),
						'replaced_user_id'	=> array('ULINT', 0),
						'post_subject'		=> array('STEXT_UNI', ''),
						'post_text'			=> array('MTEXT_UNI', ''),
						'bbcode_uid'		=> array('VCHAR:8', ''),
						'bbcode_bitfield'	=> array('VCHAR:255', ''),
						'text_options'		=> array('TINT:4', 7),
					),
					'PRIMARY_KEY'	=> 'version_id',
					'KEYS'			=> array(
						'post_id'		=> array('INDEX', 'post_id'),
						'replaced_time'	=> array('INDEX', 'replaced_time'),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_edithistory',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_edithistory_author', 0)),
			array('config.add', array('bryxfr_edithistory_days', 0)),
			array('config.add', array('bryxfr_edithistory_max', 25)),
			array('config.add', array('bryxfr_edithistory_purge_last', 0, true)),
		);
	}
}
