<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\migrations;

/**
 * Theme Editor 1.0.2: each resource of a theme (appearance, images, style sheets, scripts, each
 * template) gets its own published version, draft and revision in a new table. The settings and
 * drafts of the themes of 1.0.1 are moved there; the ACP module gets one mode per tab.
 */
class v102 extends \phpbb\db\migration\container_aware_migration
{
	/** @var array Image slots of 1.0.1 and the image they replace now */
	const IMAGE_SLOTS = array(
		'logo'			=> 'images/site_logo.svg',
		'background'	=> '@background',
		'icon'			=> '@icon',
	);

	/** @var array Tabs of the editor */
	const MODES = array('themes', 'colours', 'images', 'stylesheets', 'scripts', 'templates');

	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_theme_data');
	}

	public static function depends_on()
	{
		return array('\bryxfr\theme\migrations\v101');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_theme_data'	=> array(
					'COLUMNS'		=> array(
						'theme_id'		=> array('UINT', 0),
						'data_key'		=> array('VCHAR:255', ''),
						'data_revision'	=> array('UINT', 0),
						'data_value'	=> array('MTEXT_UNI', ''),
					),
					'PRIMARY_KEY'	=> array('theme_id', 'data_key'),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_theme_data',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'move_themes'))),
			array('config.remove', array('bryxfr_theme_css')),
			array('config.remove', array('bryxfr_theme_js')),
			array('config.remove', array('bryxfr_theme_icon')),
			array('config.remove', array('bryxfr_theme_templates')),
			array('module.remove', array('acp', 'ACP_BRYXFR_THEME', array(
				'module_basename'	=> '\bryxfr\theme\acp\main_module',
				'modes'				=> array('manage'),
			))),
			array('module.add', array('acp', 'ACP_BRYXFR_THEME', array(
				'module_basename'	=> '\bryxfr\theme\acp\main_module',
				'modes'				=> self::MODES,
			))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'forget_build'))),
		);
	}

	/**
	 * Moves the published settings and the draft of each theme of 1.0.1 to the resources.
	 *
	 * @return void
	 */
	public function move_themes()
	{
		$table = $this->table_prefix . 'bryxfr_theme';
		if (!$this->db_tools->sql_column_exists($table, 'theme_settings'))
		{
			return;
		}

		$rows = array();
		$sql = 'SELECT theme_id, theme_settings, theme_draft
			FROM ' . $table;
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$settings = json_decode($row['theme_settings'], true);
			$draft = $row['theme_draft'] !== '' ? json_decode($row['theme_draft'], true) : null;
			$active = $this->resources(is_array($settings) ? $settings : array());
			$drafts = is_array($draft) ? $this->resources($draft) : array();

			foreach (array_unique(array_merge(array_keys($active), array_keys($drafts))) as $key)
			{
				$data = $this->merge($key, isset($active[$key]) ? $active[$key] : null, is_array($draft), isset($drafts[$key]) ? $drafts[$key] : null);

				if ($data['active'] !== null || $data['draft'] !== null)
				{
					$rows[] = array(
						'theme_id'		=> (int) $row['theme_id'],
						'data_key'		=> $key,
						'data_revision'	=> 1,
						'data_value'	=> json_encode($data),
					);
				}
			}
		}
		$this->db->sql_freeresult($result);

		if ($rows)
		{
			$this->db->sql_multi_insert($this->table_prefix . 'bryxfr_theme_data', $rows);
		}
	}

	/**
	 * Forgets the cached build of the theme in use.
	 *
	 * @return void
	 */
	public function forget_build()
	{
		$this->container->get('cache.driver')->destroy('_bryxfr_theme_build');
	}

	/**
	 * Resources of the settings of 1.0.1.
	 *
	 * @param array $settings
	 * @return array Key => value of the version
	 */
	protected function resources(array $settings)
	{
		$resources = array();

		$appearance = isset($settings['colours']) && is_array($settings['colours']) ? $settings['colours'] : array();
		if (!empty($settings['font']))
		{
			$appearance['font'] = $settings['font'];
		}
		if (isset($settings['sizes']['post']))
		{
			$appearance['post_size'] = (int) $settings['sizes']['post'];
		}
		$resources['settings'] = $appearance ?: null;

		$images = array();
		foreach (self::IMAGE_SLOTS as $slot => $name)
		{
			if (isset($settings['images'][$slot]['file']))
			{
				$images[$name] = array_intersect_key($settings['images'][$slot], array_flip(array('file', 'width', 'height')));
			}
		}
		$resources['images'] = $images ?: null;

		// Extra CSS and JavaScript of 1.0.0 had become the files custom.css and custom.js
		foreach (array('css' => 'stylesheets', 'js' => 'scripts') as $legacy => $kind)
		{
			if (isset($settings[$legacy]) && is_string($settings[$legacy]) && trim($settings[$legacy]) !== '' && !isset($settings[$kind]['custom.' . $legacy]))
			{
				$settings[$kind]['custom.' . $legacy] = array('code' => $settings[$legacy], 'enabled' => true);
			}

			$files = array();
			foreach ((isset($settings[$kind]) && is_array($settings[$kind]) ? $settings[$kind] : array()) as $name => $file)
			{
				if (isset($file['code']) && is_string($file['code']))
				{
					$files[$name] = array('code' => $file['code'], 'options' => array(
						'title'		=> $name,
						'roles'		=> array('admins', 'moderators', 'members', 'guests'),
						'pages'		=> array('all'),
						'disabled'	=> empty($file['enabled']),
					));
				}
			}
			$resources[$kind] = $files ?: null;
		}

		foreach ((isset($settings['templates']) && is_array($settings['templates']) ? $settings['templates'] : array()) as $name => $file)
		{
			if (isset($file['code']) && is_string($file['code']))
			{
				// A template turned off stays as a draft
				$resources['template:' . $name] = array('code' => $file['code'], 'enabled' => !empty($file['enabled']));
			}
		}

		return $resources;
	}

	/**
	 * One resource from its published version and its draft.
	 *
	 * @param string	$key
	 * @param mixed		$active
	 * @param bool		$has_draft	Whether the theme had a draft
	 * @param mixed		$draft
	 * @return array
	 */
	protected function merge($key, $active, $has_draft, $draft)
	{
		$data = array('active' => null, 'draft' => null, 'active_options' => array(), 'draft_options' => array(), 'modified' => array());

		if (strpos($key, 'template:') === 0)
		{
			$published = ($active !== null && $active['enabled']) ? $active['code'] : null;
			$proposed = $has_draft ? (($draft !== null && $draft['enabled']) ? $draft['code'] : null) : $published;
			$data['active'] = $published;
			$data['draft'] = ($proposed !== $published) ? ($proposed !== null ? $proposed : ($active !== null ? $active['code'] : null)) : null;
			$data['modified'] = array('time' => time());

			return $data;
		}

		if ($key === 'stylesheets' || $key === 'scripts')
		{
			foreach ((array) $active as $name => $file)
			{
				$data['active'][$name] = $file['code'];
				$data['active_options'][$name] = $file['options'];
				$data['modified'][$name] = time();
			}

			foreach ($has_draft ? (array) $draft : array() as $name => $file)
			{
				if (!isset($active[$name]) || $active[$name] !== $file)
				{
					$data['draft'][$name] = $file['code'];
					$data['draft_options'][$name] = $file['options'];
					$data['modified'][$name] = time();
				}
			}

			return $data;
		}

		$data['active'] = $active;
		if ($has_draft && $draft !== $active)
		{
			// An empty draft puts prosilver back
			$data['draft'] = $draft !== null ? $draft : array();
		}

		return $data;
	}
}
