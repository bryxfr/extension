<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\migrations;

/**
 * Post Toolkit 1.1.8: settings of the BBCodes and of the editor. The moderator message is kept for administrators and
 * global moderators.
 */
class v118_settings extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_posttoolkit_editor']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_posttoolkit_editor', 1)),
			array('config.add', array('bryxfr_posttoolkit_preview', 1)),
			array('config_text.add', array('bryxfr_posttoolkit_settings', '')),

			array('custom', array(array($this, 'keep_mod_for_staff'))),
		);
	}

	/**
	 * Default settings: [mod] for administrators and global moderators.
	 *
	 * @return void
	 */
	public function keep_mod_for_staff()
	{
		$group_ids = array();

		$sql = 'SELECT group_id
			FROM ' . GROUPS_TABLE . '
			WHERE ' . $this->db->sql_in_set('group_name', array('ADMINISTRATORS', 'GLOBAL_MODERATORS')) . '
				AND group_type = ' . GROUP_SPECIAL;
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$group_ids[] = (int) $row['group_id'];
		}
		$this->db->sql_freeresult($result);

		$settings = array(
			'disabled'	=> array(),
			'groups'	=> $group_ids ? array('mod' => $group_ids) : array(),
		);

		$sql = 'UPDATE ' . $this->table_prefix . "config_text
			SET config_value = '" . $this->db->sql_escape(json_encode($settings)) . "'
			WHERE config_name = 'bryxfr_posttoolkit_settings'";
		$this->db->sql_query($sql);
	}
}
