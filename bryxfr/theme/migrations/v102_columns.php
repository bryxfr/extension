<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\migrations;

/**
 * Theme Editor 1.0.2: the settings, the draft and the preview of a theme have moved to its
 * resources; their columns go.
 */
class v102_columns extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return !$this->db_tools->sql_column_exists($this->table_prefix . 'bryxfr_theme', 'theme_settings');
	}

	public static function depends_on()
	{
		return array('\bryxfr\theme\migrations\v102');
	}

	public function update_schema()
	{
		return array(
			'drop_keys'		=> array(
				$this->table_prefix . 'bryxfr_theme'	=> array('preview_user_id'),
			),
			'drop_columns'	=> array(
				$this->table_prefix . 'bryxfr_theme'	=> array('theme_settings', 'theme_draft', 'draft_user_id', 'preview_user_id'),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'add_columns'	=> array(
				$this->table_prefix . 'bryxfr_theme'	=> array(
					'theme_settings'	=> array('MTEXT_UNI', ''),
					'theme_draft'		=> array('MTEXT_UNI', ''),
					'draft_user_id'		=> array('UINT', 0),
					'preview_user_id'	=> array('UINT', 0),
				),
			),
		);
	}
}
