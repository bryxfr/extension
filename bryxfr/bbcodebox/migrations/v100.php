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
 * BBCode Box 1.0.0: settings and the ACP module. The moderator message is kept for administrators and global
 * moderators.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_bbcodebox_preview']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_bbcodebox_preview', 1)),
			array('config_text.add', array('bryxfr_bbcodebox_settings', '')),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_BBCB')),
			array('module.add', array('acp', 'ACP_BRYXFR_BBCB', array(
				'module_basename'	=> '\bryxfr\bbcodebox\acp\main_module',
				'modes'				=> array('manage'),
			))),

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
			WHERE config_name = 'bryxfr_bbcodebox_settings'";
		$this->db->sql_query($sql);
	}
}
