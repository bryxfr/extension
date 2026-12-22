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
 * BBCode Box 1.1.7: list of forums of each template, left by versions of Post Templates before 1.0.2.
 */
class v117_models_forums extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return !$this->db_tools->sql_column_exists($this->table_prefix . 'bryxfr_postmodels', 'model_forums');
	}

	public static function depends_on()
	{
		return array('\bryxfr\bbcodebox\migrations\v117_models');
	}

	public function update_schema()
	{
		return array(
			'drop_columns'	=> array(
				$this->table_prefix . 'bryxfr_postmodels'	=> array(
					'model_forums',
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'add_columns'	=> array(
				$this->table_prefix . 'bryxfr_postmodels'	=> array(
					'model_forums'	=> array('TEXT_UNI', ''),
				),
			),
		);
	}
}
