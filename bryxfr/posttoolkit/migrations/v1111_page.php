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
 * Post Toolkit 1.1.11: one ACP page for the whole extension, instead of one for each feature.
 */
class v1111_page extends v118_pages
{
	public static function depends_on()
	{
		return array('\bryxfr\posttoolkit\migrations\v119_history');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'gather_pages'))),
		);
	}

	public function revert_data()
	{
		return array();
	}

	/**
	 * Delete the other pages, and open the one kept to the administrators who may open one of its tabs.
	 *
	 * @return void
	 */
	public function gather_pages()
	{
		$this->delete_pages(self::MODE);

		$info = new \bryxfr\posttoolkit\acp\main_info();
		$page = $info->module()['modes'][self::MODE];

		$sql = 'UPDATE ' . $this->table_prefix . "modules
			SET module_auth = '" . $this->db->sql_escape($page['auth']) . "'
			WHERE module_class = 'acp'
				AND module_basename = '" . $this->db->sql_escape(self::MODULE) . "'
				AND module_mode = '" . $this->db->sql_escape(self::MODE) . "'";
		$this->sql_query($sql);
	}
}
