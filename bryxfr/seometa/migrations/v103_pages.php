<?php
/**
 *
 * SEO Meta. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seometa\migrations;

/**
 * SEO Meta 1.0.3: permission and ACP pages of the readable addresses and of robots.txt, those of the former SEO Urls and
 * Robots extensions when they are installed.
 *
 * It runs before the settings are taken over (v103_settings) and on its own: phpBB undoes the settings of a migration
 * that fails, which would delete those of the former extensions.
 */
class v103_pages extends \phpbb\db\migration\container_aware_migration
{
	const CATEGORY = 'ACP_CAT_BRYXFR';
	const PERMISSION = 'a_bryxfr_robots';

	/** @var array ACP page => page of the former extension and permission */
	const PAGES = array(
		'\bryxfr\seometa\acp\robots_module'	=> array('\bryxfr\robots\acp\main_module', 'ext_bryxfr/seometa && acl_a_bryxfr_robots'),
		'\bryxfr\seometa\acp\urls_module'	=> array('\bryxfr\seourls\acp\main_module', 'ext_bryxfr/seometa && acl_a_server'),
	);

	/** @var array Categories used by the first versions of the former extensions */
	const FORMER_CATEGORIES = array('ACP_BRYXFR_ROBOTS', 'ACP_BRYXFR_SEOURLS');

	public static function depends_on()
	{
		return array('\bryxfr\seometa\migrations\v102');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'add_permission'))),
			array('custom', array(array($this, 'place_pages'))),
			array('custom', array(array($this, 'sort_modules'))),
		);
	}

	public function revert_data()
	{
		return array(
			array('permission.remove', array(self::PERMISSION)),
			array('custom', array(array($this, 'remove_pages'))),
		);
	}

	/**
	 * Add the permission of the robots page, given to the administrator roles; when the former extension already added
	 * it, the roles, groups and users keep what they have.
	 *
	 * @return void
	 */
	public function add_permission()
	{
		/** @var \phpbb\db\migration\tool\permission $permission */
		$permission = $this->container->get('migrator.tool.permission');

		if ($permission->exists(self::PERMISSION))
		{
			return;
		}

		$permission->add(self::PERMISSION);

		foreach (array('ROLE_ADMIN_FULL', 'ROLE_ADMIN_STANDARD') as $role)
		{
			if ($permission->role_exists($role))
			{
				$permission->permission_set($role, self::PERMISSION);
			}
		}
	}

	/**
	 * Put the ACP pages in the Bryxfr category, created when missing: the pages of the former extensions are kept,
	 * wherever they are, and the missing ones added.
	 *
	 * @return void
	 */
	public function place_pages()
	{
		/** @var \phpbb\module\module_manager $module_manager */
		$module_manager = $this->container->get('module.manager');

		/** @var \phpbb\db\migration\tool\module $module_tool */
		$module_tool = $this->container->get('migrator.tool.module');

		if (!$this->category_id())
		{
			$module_tool->add('acp', 'ACP_CAT_DOT_MODS', self::CATEGORY);
		}
		$category_id = $this->category_id();

		foreach (self::PAGES as $basename => $former)
		{
			$modules = $this->pages(array($former[0], $basename));

			if (!$modules)
			{
				$module_tool->add('acp', self::CATEGORY, array('module_basename' => $basename));
			}

			foreach ($modules as $module)
			{
				if ((int) $module['parent_id'] !== $category_id)
				{
					// The module manager moves the branch in the tree, the parent is set below, as phpBB's ACP does.
					$module_manager->move_module((int) $module['module_id'], $category_id, 'acp');
				}

				$sql = 'UPDATE ' . $this->table_prefix . 'modules
					SET ' . $this->db->sql_build_array('UPDATE', array(
						'parent_id'			=> $category_id,
						'module_basename'	=> $basename,
						'module_auth'		=> $former[1],
					)) . '
					WHERE module_id = ' . (int) $module['module_id'];
				$this->db->sql_query($sql);
			}
		}

		$this->delete_empty_categories(self::FORMER_CATEGORIES);
		$module_manager->remove_cache_file('acp');
	}

	/**
	 * Delete the ACP pages, and the Bryxfr category when no other extension uses it.
	 *
	 * @return void
	 */
	public function remove_pages()
	{
		/** @var \phpbb\module\module_manager $module_manager */
		$module_manager = $this->container->get('module.manager');

		foreach ($this->pages(array_keys(self::PAGES)) as $module)
		{
			$module_manager->delete_module((int) $module['module_id'], 'acp');
		}

		$this->delete_empty_categories(array(self::CATEGORY));
		$module_manager->remove_cache_file('acp');
	}

	/**
	 * Rows of ACP pages.
	 *
	 * @param array $basenames	Module classes
	 * @return array			Rows (module_id, parent_id)
	 */
	protected function pages(array $basenames)
	{
		$sql = 'SELECT module_id, parent_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND " . $this->db->sql_in_set('module_basename', $basenames) . '
			ORDER BY left_id';
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Delete ACP categories that hold no page any more.
	 *
	 * @param array $langnames	Language keys of the categories
	 * @return void
	 */
	protected function delete_empty_categories(array $langnames)
	{
		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_basename = ''
				AND right_id = left_id + 1
				AND " . $this->db->sql_in_set('module_langname', $langnames);
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		foreach ($rows as $row)
		{
			$this->container->get('module.manager')->delete_module((int) $row['module_id'], 'acp');
		}
	}

	/**
	 * Id of the Bryxfr category.
	 *
	 * @return int 0 when missing
	 */
	protected function category_id()
	{
		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_basename = ''
				AND module_langname = '" . $this->db->sql_escape(self::CATEGORY) . "'
			ORDER BY left_id";
		$result = $this->db->sql_query_limit($sql, 1);
		$category_id = (int) $this->db->sql_fetchfield('module_id');
		$this->db->sql_freeresult($result);

		return $category_id;
	}

	/**
	 * Sort the pages of the shared category by the name of the first page shown of each extension.
	 *
	 * @return void
	 */
	public function sort_modules()
	{
		$category_id = $this->category_id();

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
