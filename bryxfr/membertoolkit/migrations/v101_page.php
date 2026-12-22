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

/**
 * Member Toolkit 1.0.1: ACP page in the Bryxfr category, shared by the bryxfr extensions.
 *
 * The first extension that needs the category creates it and the last one reverted deletes it, so that each
 * extension stays independent.
 */
class v101_page extends \phpbb\db\migration\container_aware_migration
{
	const SHARED_CATEGORY = 'ACP_CAT_BRYXFR';

	public static function depends_on()
	{
		return array('\bryxfr\membertoolkit\migrations\v100');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'add_category'))),
			array('module.add', array('acp', self::SHARED_CATEGORY, array(
				'module_basename'	=> '\bryxfr\membertoolkit\acp\main_module',
				'modes'				=> array('manage'),
			))),
		);
	}

	public function revert_data()
	{
		// phpBB reverts the module.add step of update_data() by itself, before this step.
		return array(
			array('custom', array(array($this, 'remove_category'))),
		);
	}

	/**
	 * Create the shared category when no other extension has done it.
	 *
	 * @return void
	 */
	public function add_category()
	{
		if (!$this->get_category(self::SHARED_CATEGORY))
		{
			$this->container->get('migrator.tool.module')->add('acp', 'ACP_CAT_DOT_MODS', self::SHARED_CATEGORY);
		}
	}

	/**
	 * Delete the shared category once it is empty.
	 *
	 * @return void
	 */
	public function remove_category()
	{
		$category = $this->get_category(self::SHARED_CATEGORY);

		if ($category && (int) $category['right_id'] === (int) $category['left_id'] + 1)
		{
			/** @var \phpbb\module\module_manager $module_manager */
			$module_manager = $this->container->get('module.manager');
			$module_manager->delete_module((int) $category['module_id'], 'acp');
			$module_manager->remove_cache_file('acp');
		}
	}

	/**
	 * Find an ACP category by its language key.
	 *
	 * @param string $langname	Language key of the category
	 * @return array|false		Module row (module_id, left_id, right_id), false when missing
	 */
	protected function get_category($langname)
	{
		$sql = 'SELECT module_id, left_id, right_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_basename = ''
				AND module_langname = '" . $this->db->sql_escape($langname) . "'
			ORDER BY left_id";
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row;
	}
}
