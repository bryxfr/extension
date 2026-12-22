<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\migrations;

/**
 * SEO Suite 1.0.5: permission for the robots and ACP page in the Bryxfr category, shared by the bryxfr extensions.
 *
 * The first extension that needs the category creates it and the last one reverted deletes it, so that each
 * extension stays independent.
 */
class v105_pages extends \phpbb\db\migration\container_aware_migration
{
	const SHARED_CATEGORY = 'ACP_CAT_BRYXFR';
	const MODULE = '\bryxfr\seosuite\acp\main_module';
	const FORMER_MODULES = array(
		'\bryxfr\seosuite\acp\robots_module',
		'\bryxfr\seosuite\acp\urls_module',
	);

	public static function depends_on()
	{
		return array('\bryxfr\seosuite\migrations\v105_images');
	}

	public function update_data()
	{
		return array(
			array('permission.add', array('a_bryxfr_seosuite_robots')),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_STANDARD')),
				array('permission.permission_set', array('ROLE_ADMIN_STANDARD', 'a_bryxfr_seosuite_robots')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_FULL')),
				array('permission.permission_set', array('ROLE_ADMIN_FULL', 'a_bryxfr_seosuite_robots')),
			)),

			array('custom', array(array($this, 'add_category'))),
			array('module.add', array('acp', self::SHARED_CATEGORY, array(
				'module_basename'	=> self::MODULE,
				'modes'				=> array('manage'),
			))),
			array('custom', array(array($this, 'sort_modules'))),
		);
	}

	public function revert_data()
	{
		// phpBB reverts the permission.add and module.add steps of update_data() by itself, before this step.
		return array(
			array('custom', array(array($this, 'remove_former_pages'))),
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
	 * Delete the pages left by a version where the addresses and the robots each had their own.
	 *
	 * @return void
	 */
	public function remove_former_pages()
	{
		$module_ids = array();

		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND " . $this->db->sql_in_set('module_basename', self::FORMER_MODULES);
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

	/**
	 * Sort the pages of the shared category by the name of the first page shown of each extension.
	 *
	 * @return void
	 */
	public function sort_modules()
	{
		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_basename = ''
				AND module_langname = '" . $this->db->sql_escape(self::SHARED_CATEGORY) . "'
			ORDER BY left_id";
		$result = $this->db->sql_query_limit($sql, 1);
		$category_id = (int) $this->db->sql_fetchfield('module_id');
		$this->db->sql_freeresult($result);

		if (!$category_id)
		{
			return;
		}

		$sql = 'SELECT module_id, module_basename, module_langname, module_display
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND parent_id = " . (int) $category_id . '
			ORDER BY left_id';
		$result = $this->db->sql_query($sql);

		// Pages grouped by module, with the name of the first page shown of the group.
		$groups = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$group = $row['module_basename'] !== '' ? $row['module_basename'] : 'id' . $row['module_id'];

			if (!isset($groups[$group]))
			{
				$groups[$group] = array('name' => '', 'position' => count($groups), 'ids' => array());
			}
			$groups[$group]['ids'][] = (int) $row['module_id'];

			if ($groups[$group]['name'] === '' && $row['module_display'])
			{
				$groups[$group]['name'] = $this->sort_key($this->page_name($row['module_basename'], $row['module_langname']));
			}
		}
		$this->db->sql_freeresult($result);

		usort($groups, function ($a, $b) {
			return strcmp($a['name'], $b['name']) ?: $a['position'] - $b['position'];
		});

		/** @var \phpbb\module\module_manager $module_manager */
		$module_manager = $this->container->get('module.manager');

		// Moving a page to its own category puts it last: moved in the sorted order, the pages end up sorted.
		foreach ($groups as $group)
		{
			foreach ($group['ids'] as $module_id)
			{
				$module_manager->move_module($module_id, $category_id, 'acp');
			}
		}
		$module_manager->remove_cache_file('acp');
	}

	/**
	 * Name of a page in the default language of the board, read from the ACP language files of its extension.
	 *
	 * @param string $basename	Module class (\vendor\name\acp\main_module)
	 * @param string $langname	Language key of the page
	 * @return string
	 */
	protected function page_name($basename, $langname)
	{
		$parts = explode('\\', trim($basename, '\\'));

		if (count($parts) < 3)
		{
			return $langname;
		}
		$path = $this->phpbb_root_path . 'ext/' . $parts[0] . '/' . $parts[1] . '/language/';
		$language = basename((string) $this->config['default_lang']);
		$files = glob($path . (is_dir($path . $language) ? $language : 'en') . '/info_acp_*.' . $this->php_ext);
		$lang = array();

		foreach ($files ?: array() as $file)
		{
			include $file;
		}

		return isset($lang[$langname]) && is_string($lang[$langname]) ? $lang[$langname] : $langname;
	}

	/**
	 * Key comparing names without case nor accents (Hébergement before Home).
	 *
	 * @param string $name
	 * @return string
	 */
	protected function sort_key($name)
	{
		$name = html_entity_decode($name, ENT_QUOTES, 'UTF-8');

		if (class_exists('\Normalizer'))
		{
			$name = (string) preg_replace('/\p{Mn}+/u', '', (string) \Normalizer::normalize($name, \Normalizer::FORM_D));
		}

		return utf8_strtolower($name);
	}
}
