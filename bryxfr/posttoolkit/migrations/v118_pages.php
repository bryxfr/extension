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
 * Post Toolkit 1.1.8: ACP page in the Bryxfr category, shared by the bryxfr extensions.
 *
 * The first extension that needs the category creates it and the last one reverted deletes it, so that each
 * extension stays independent.
 */
class v118_pages extends \phpbb\db\migration\container_aware_migration
{
	const SHARED_CATEGORY = 'ACP_CAT_BRYXFR';
	const MODULE = '\bryxfr\posttoolkit\acp\main_module';
	const MODE = 'manage';

	public static function depends_on()
	{
		return array('\bryxfr\posttoolkit\migrations\v118_mentions');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'add_category'))),
			array('module.add', array('acp', self::SHARED_CATEGORY, array(
				'module_basename'	=> self::MODULE,
				'modes'				=> array(self::MODE),
			))),
		);
	}

	public function revert_data()
	{
		// phpBB reverts the module.add steps of update_data() by itself, before this step.
		return array(
			array('custom', array(array($this, 'remove_pages'))),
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
	 * Delete the pages left by a version where each feature had its own.
	 *
	 * @return void
	 */
	public function remove_pages()
	{
		$this->delete_pages('');
	}

	/**
	 * Delete the ACP pages of the extension, except one.
	 *
	 * @param string $kept_mode	Mode of the page to keep
	 * @return void
	 */
	protected function delete_pages($kept_mode)
	{
		$module_ids = array();

		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_basename = '" . $this->db->sql_escape(self::MODULE) . "'
				AND module_mode <> '" . $this->db->sql_escape($kept_mode) . "'";
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$module_ids[] = (int) $row['module_id'];
		}
		$this->db->sql_freeresult($result);

		/** @var \phpbb\module\module_manager $module_manager */
		$module_manager = $this->container->get('module.manager');

		foreach ($module_ids as $module_id)
		{
			$module_manager->delete_module($module_id, 'acp');
		}
		$module_manager->remove_cache_file('acp');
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
