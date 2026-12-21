<?php
/**
 *
 * SEO Urls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls\migrations;

/**
 * SEO Urls 1.0.2: ACP module that checks the rules of the .htaccess file.
 */
class v102 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_langname = 'ACP_BRYXFR_SEOURLS'";
		$result = $this->db->sql_query($sql);
		$module_id = (int) $this->db->sql_fetchfield('module_id');
		$this->db->sql_freeresult($result);

		return $module_id > 0;
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_SEOURLS')),
			array('module.add', array('acp', 'ACP_BRYXFR_SEOURLS', array(
				'module_basename'	=> '\bryxfr\seourls\acp\main_module',
				'modes'				=> array('htaccess'),
			))),
		);
	}
}
