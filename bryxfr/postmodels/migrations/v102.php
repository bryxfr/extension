<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\postmodels\migrations;

/**
 * Post Templates 1.0.2: templates are no longer limited to chosen forums, the forum list of each template goes.
 */
class v102 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return !$this->db_tools->sql_column_exists($this->table_prefix . 'bryxfr_postmodels', 'model_forums');
	}

	public static function depends_on()
	{
		return array('\bryxfr\postmodels\migrations\v100');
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
