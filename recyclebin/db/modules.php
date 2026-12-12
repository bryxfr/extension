<?php
/**
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace bryxfr\recyclebin\db;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP and UCP modules of the extension, added and removed by its migrations with phpBB's module tools. Removal finds
 * the modules by class wherever they were moved.
 */
trait modules
{
	/**
	 * Adds a category (when $category is given) under $parent, then the modes of the module class main_module.
	 *
	 * @param string $class    acp or ucp
	 * @param string $parent   Parent language key (ACP_CAT_DOT_MODS, UCP_MAIN…)
	 * @param string $category Category language key, empty to add the modes under $parent
	 * @param array  $modes    Modes of main_info to add
	 */
	public function modules_add($class, $parent, $category, $modes)
	{
		/** @var \phpbb\db\migration\tool\module $tool */
		$tool = $this->container->get('migrator.tool.module');
		// Module titles translated in the admin log (LOG_MODULE_ADD): the extension is not enabled yet, so phpBB has
		// not loaded its info_<class>_*.php files.
		$this->modules_language($class);

		if ($category !== '')
		{
			if (!$tool->exists($class, $parent, $category))
			{
				$tool->add($class, $parent, $category);
			}
			$parent = $category;
		}
		$basename = $this->modules_basename($class);
		$info = substr($basename, 0, -strlen('main_module')) . 'main_info';
		$info = (new $info())->module();

		foreach ($modes as $mode)
		{
			if (isset($info['modes'][$mode]) && !$tool->exists($class, $parent, $info['modes'][$mode]['title']))
			{
				$tool->add($class, $parent, array('module_basename' => $basename, 'modes' => array($mode)));
			}
		}
	}

	/**
	 * Removes the modes of the module class main_module wherever they are, then the category when it is empty.
	 */
	public function modules_remove($class, $category)
	{
		$basename = $this->modules_basename($class);
		/** @var \phpbb\module\module_manager $manager */
		$manager = $this->container->get('module.manager');
		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "modules
			WHERE module_class = '" . $this->db->sql_escape($class) . "'
				AND " . $this->db->sql_in_set('module_basename', array($basename, ltrim($basename, '\\')));
		$result = $this->db->sql_query($sql);
		$ids = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$ids[] = (int) $row['module_id'];
		}
		$this->db->sql_freeresult($result);

		foreach ($ids as $id)
		{
			$manager->delete_module($id, $class);
		}

		$this->modules_language($class);

		if ($category !== '')
		{
			try
			{
				$this->container->get('migrator.tool.module')->remove($class, false, $category);
			}
			catch (\phpbb\module\exception\module_exception $e)
			{
				// Category still holds other modules: kept.
			}
		}
		$manager->remove_cache_file($class);
	}

	/** Language files of the module titles of the extension (info_<class>_*.php), for phpBB's module tools. */
	protected function modules_language($class)
	{
		$language = $this->container->get('language');

		foreach (glob(dirname(__DIR__) . '/language/en/info_' . $class . '_*.php') ?: array() as $info)
		{
			$language->add_lang(basename($info, '.php'), 'bryxfr/recyclebin');
		}
	}

	/** Basename of the module class: \bryxfr\<name>\<class>\main_module. */
	protected function modules_basename($class)
	{
		return '\\bryxfr\\recyclebin\\' . $class . '\\main_module';
	}
}
