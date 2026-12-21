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
 * Advertisements 1.0.3: pages of the Bryxfr ACP category sorted alphabetically.
 *
 * Each page is sorted by the name shown in the menu, in the default language of the board. The pages of one
 * extension stay together, in their own order. Every bryxfr extension sorts the whole category when installed, so
 * the order does not depend on the order of installation.
 */
class v103 extends \phpbb\db\migration\container_aware_migration
{
	const SHARED_CATEGORY = 'ACP_CAT_BRYXFR';

	public static function depends_on()
	{
		return array('\bryxfr\advertisements\migrations\v102');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'sort_modules'))),
		);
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
