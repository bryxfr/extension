<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\acp;

/**
 * Order of the pages in the Bryxfr category of the ACP, whatever the bryxfr extensions installed and the order in which
 * they were enabled.
 *
 * The same file in every bryxfr extension, except for their name; checked by tools/check.php.
 */
class menu_order
{
	/** Language key of the category */
	const CATEGORY = 'ACP_CAT_BRYXFR';

	/** Extensions in the order of the menu. Those left out come after them, in alphabetical order */
	const EXTENSIONS = array(
		'seosuite',
		'sitemenu',
		'homepage',
		'autopolls',
		'theme',
		'boardreset',
		'membertoolkit',
		'posttoolkit',
		'nightmode',
		'advertisements',
		'recyclebin',
		'whois',
	);

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\module\module_manager */
	protected $module_manager;

	/** @var string */
	protected $modules_table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\module\module_manager		$module_manager
	 * @param string							$modules_table
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db, \phpbb\module\module_manager $module_manager, $modules_table)
	{
		$this->db = $db;
		$this->module_manager = $module_manager;
		$this->modules_table = $modules_table;
	}

	/**
	 * Put the pages of the category in order.
	 *
	 * @return void
	 */
	public function apply()
	{
		$category_id = $this->get_category_id();
		$pages = $this->get_pages($category_id);
		$sorted = $this->sort_pages($pages);

		if ($sorted === array_keys($pages))
		{
			return;
		}

		// Moving a page to its own category puts it last: moved in the sorted order, the pages end up sorted.
		foreach ($sorted as $module_id)
		{
			$this->module_manager->move_module($module_id, $category_id, 'acp');
		}
		$this->module_manager->remove_cache_file('acp');
	}

	/**
	 * Id of the category, 0 when it does not exist.
	 *
	 * @return int
	 */
	protected function get_category_id()
	{
		$sql = 'SELECT module_id
			FROM ' . $this->modules_table . "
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
	 * Pages of the category, in their current order.
	 *
	 * @param int $category_id
	 * @return array Module class by module id
	 */
	protected function get_pages($category_id)
	{
		$pages = array();

		if (!$category_id)
		{
			return $pages;
		}

		$sql = 'SELECT module_id, module_basename
			FROM ' . $this->modules_table . "
			WHERE module_class = 'acp'
				AND parent_id = " . (int) $category_id . '
			ORDER BY left_id';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$pages[(int) $row['module_id']] = $row['module_basename'];
		}
		$this->db->sql_freeresult($result);

		return $pages;
	}

	/**
	 * Sort pages by extension. The pages of one extension stay together, in their current order.
	 *
	 * @param array $pages Module class by module id
	 * @return array Module ids
	 */
	protected function sort_pages(array $pages)
	{
		$groups = array_fill_keys(self::EXTENSIONS, array());
		$others = array();

		foreach ($pages as $module_id => $basename)
		{
			$name = preg_match('#^\\\\?bryxfr\\\\([a-z0-9_]+)\\\\#', $basename, $match) ? $match[1] : $basename;

			if (isset($groups[$name]))
			{
				$groups[$name][] = $module_id;
			}
			else
			{
				$others[$name][] = $module_id;
			}
		}
		ksort($others, SORT_STRING);

		return array_merge(array(), ...array_values($groups), ...array_values($others));
	}
}
