<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\migrations;

/**
 * Advertisements 1.0.2: ACP pages moved into the Bryxfr category, shared by the bryxfr extensions.
 *
 * The first extension that needs the category creates it and the last one reverted deletes it, so that each
 * extension stays independent. Reverting puts the pages back into the former category of the extension.
 */
class v102 extends \phpbb\db\migration\container_aware_migration
{
	const SHARED_CATEGORY = 'ACP_CAT_BRYXFR';
	const OWN_CATEGORY = 'ACP_BRYXFR_ADVERTISEMENTS';
	const MODULE_BASENAME = '\bryxfr\advertisements\acp\main_module';

	public static function depends_on()
	{
		return array('\bryxfr\advertisements\migrations\v101');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'move_modules'), array(self::SHARED_CATEGORY, self::OWN_CATEGORY))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'move_modules'), array(self::OWN_CATEGORY, self::SHARED_CATEGORY))),
		);
	}

	/**
	 * Move the ACP pages of the extension into a category of the Extensions tab, created when missing.
	 * The category left behind is deleted once it is empty.
	 *
	 * @param string $to_category		Language key of the target category
	 * @param string $from_category		Language key of the category left behind
	 * @return void
	 */
	public function move_modules($to_category, $from_category)
	{
		/** @var \phpbb\module\module_manager $module_manager */
		$module_manager = $this->container->get('module.manager');

		$to = $this->get_category($to_category);

		if (!$to)
		{
			$this->container->get('migrator.tool.module')->add('acp', 'ACP_CAT_DOT_MODS', $to_category);
			$to = $this->get_category($to_category);
		}

		$sql = 'SELECT module_id, parent_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_basename = '" . $this->db->sql_escape(self::MODULE_BASENAME) . "'
			ORDER BY left_id";
		$result = $this->db->sql_query($sql);
		$modules = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		foreach ($modules as $module)
		{
			if ((int) $module['parent_id'] !== (int) $to['module_id'])
			{
				// The module manager moves the branch in the tree, the parent is set here, as phpBB's ACP does.
				$module_manager->move_module((int) $module['module_id'], (int) $to['module_id'], 'acp');

				$sql = 'UPDATE ' . $this->table_prefix . 'modules
					SET parent_id = ' . (int) $to['module_id'] . '
					WHERE module_id = ' . (int) $module['module_id'];
				$this->db->sql_query($sql);
			}
		}

		$from = $this->get_category($from_category);

		if ($from && (int) $from['right_id'] === (int) $from['left_id'] + 1)
		{
			$module_manager->delete_module((int) $from['module_id'], 'acp');
		}

		$module_manager->remove_cache_file('acp');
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
