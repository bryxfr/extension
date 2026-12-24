<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme;

/**
 * Themes of the board and their resources. Each resource of a theme (appearance settings,
 * images, style sheets, scripts, each replaced template) has its own published version, its own
 * draft and a revision number: a form sent from an older revision is refused instead of
 * overwriting someone else's change.
 */
class store
{
	/** @var int Longest theme name */
	const NAME_MAX = 100;

	/** @var string Prefix of the key of a replaced template */
	const TEMPLATE = 'template:';

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $themes_table;

	/** @var string */
	protected $data_table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param string							$themes_table
	 * @param string							$data_table
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db, $themes_table, $data_table)
	{
		$this->db = $db;
		$this->themes_table = $themes_table;
		$this->data_table = $data_table;
	}

	/**
	 * All themes, main theme first, then by name.
	 *
	 * @return array
	 */
	public function themes()
	{
		$themes = array();
		$sql = 'SELECT theme_id, theme_name, theme_main, theme_time
			FROM ' . $this->themes_table . '
			ORDER BY theme_main DESC, theme_name ASC';
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$themes[(int) $row['theme_id']] = $this->theme_row($row);
		}
		$this->db->sql_freeresult($result);

		return $themes;
	}

	/**
	 * One theme, or null.
	 *
	 * @param int $theme_id
	 * @return array|null
	 */
	public function theme($theme_id)
	{
		$sql = 'SELECT theme_id, theme_name, theme_main, theme_time
			FROM ' . $this->themes_table . '
			WHERE theme_id = ' . (int) $theme_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? $this->theme_row($row) : null;
	}

	/**
	 * ID of the usual theme, read again: another page may have changed it since this one read the settings.
	 *
	 * @return int
	 */
	public function usual_theme()
	{
		$sql = 'SELECT config_value
			FROM ' . CONFIG_TABLE . "
			WHERE config_name = 'bryxfr_theme_active'";
		$result = $this->db->sql_query($sql);
		$theme_id = (int) $this->db->sql_fetchfield('config_value');
		$this->db->sql_freeresult($result);

		return $theme_id;
	}

	/**
	 * Whether another theme already has this name.
	 *
	 * @param string	$name
	 * @param int		$theme_id	Theme to leave out
	 * @return bool
	 */
	public function name_exists($name, $theme_id = 0)
	{
		$sql = 'SELECT theme_id
			FROM ' . $this->themes_table . "
			WHERE LOWER(theme_name) = '" . $this->db->sql_escape(utf8_strtolower($name)) . "'
				AND theme_id <> " . (int) $theme_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$exists = (bool) $this->db->sql_fetchfield('theme_id');
		$this->db->sql_freeresult($result);

		return $exists;
	}

	/**
	 * Creates a theme: prosilver as it is, or with the given resources.
	 *
	 * @param string	$name
	 * @param array		$resources	Key => resource, as get_all() returns them
	 * @return int		ID of the new theme
	 */
	public function create($name, array $resources = array())
	{
		$this->db->sql_transaction('begin');

		$sql = 'INSERT INTO ' . $this->themes_table . ' ' . $this->db->sql_build_array('INSERT', array(
			'theme_name'	=> $name,
			'theme_main'	=> 0,
			'theme_time'	=> time(),
		));
		$this->db->sql_query($sql);
		$theme_id = (int) $this->db->sql_nextid();

		$this->insert($theme_id, $resources);

		$this->db->sql_transaction('commit');

		return $theme_id;
	}

	/**
	 * Replaces every resource of a theme; its name stays. The revision numbers go on from the former
	 * ones, so that a form opened before is refused.
	 *
	 * @param int	$theme_id
	 * @param array	$resources	Key => resource, as get_all() returns them
	 * @return void
	 */
	public function replace($theme_id, array $resources)
	{
		$revisions = array();

		$this->db->sql_transaction('begin');

		$sql = 'SELECT data_key, data_revision
			FROM ' . $this->data_table . '
			WHERE theme_id = ' . (int) $theme_id;
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$revisions[$row['data_key']] = (int) $row['data_revision'];
		}
		$this->db->sql_freeresult($result);

		$sql = 'DELETE FROM ' . $this->data_table . '
			WHERE theme_id = ' . (int) $theme_id;
		$this->db->sql_query($sql);

		$this->insert($theme_id, $resources, $revisions);
		$this->touch($theme_id);

		$this->db->sql_transaction('commit');
	}

	/**
	 * Renames a theme.
	 *
	 * @param int		$theme_id
	 * @param string	$name
	 * @return void
	 */
	public function rename($theme_id, $name)
	{
		$sql = 'UPDATE ' . $this->themes_table . "
			SET theme_name = '" . $this->db->sql_escape($name) . "'
			WHERE theme_id = " . (int) $theme_id;
		$this->db->sql_query($sql);
	}

	/**
	 * Notes the time of the last publication of a theme.
	 *
	 * @param int $theme_id
	 * @return void
	 */
	public function touch($theme_id)
	{
		$sql = 'UPDATE ' . $this->themes_table . '
			SET theme_time = ' . time() . '
			WHERE theme_id = ' . (int) $theme_id;
		$this->db->sql_query($sql);
	}

	/**
	 * Deletes a theme that is not the main one, with all its resources.
	 *
	 * @param int $theme_id
	 * @return void
	 */
	public function delete($theme_id)
	{
		$this->db->sql_transaction('begin');

		$sql = 'DELETE FROM ' . $this->themes_table . '
			WHERE theme_main = 0
				AND theme_id = ' . (int) $theme_id;
		$this->db->sql_query($sql);

		if ($this->db->sql_affectedrows())
		{
			$sql = 'DELETE FROM ' . $this->data_table . '
				WHERE theme_id = ' . (int) $theme_id;
			$this->db->sql_query($sql);
		}

		$this->db->sql_transaction('commit');
	}

	/**
	 * One resource of a theme. A resource never saved has revision 0 and nothing published.
	 *
	 * @param int		$theme_id
	 * @param string	$key
	 * @return array
	 */
	public function get($theme_id, $key)
	{
		$resources = $this->get_many($theme_id, array($key));

		return $resources[$key];
	}

	/**
	 * Several resources of a theme in one query.
	 *
	 * @param int	$theme_id
	 * @param array	$keys
	 * @return array Key => resource
	 */
	public function get_many($theme_id, array $keys)
	{
		$resources = array();
		foreach ($keys as $key)
		{
			$resources[$key] = self::blank();
		}

		if (!$keys)
		{
			return $resources;
		}

		$sql = 'SELECT data_key, data_revision, data_value
			FROM ' . $this->data_table . '
			WHERE theme_id = ' . (int) $theme_id . '
				AND ' . $this->db->sql_in_set('data_key', array_values($keys));
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$resources[$row['data_key']] = $this->decode($row);
		}
		$this->db->sql_freeresult($result);

		return $resources;
	}

	/**
	 * Every saved resource of a theme.
	 *
	 * @param int $theme_id
	 * @return array Key => resource
	 */
	public function get_all($theme_id)
	{
		return array_map(array($this, 'decode'), $this->rows($theme_id));
	}

	/**
	 * Saves a resource, if nobody saved it since the revision the form was built from.
	 * A resource with nothing published and no draft is deleted.
	 *
	 * @param int		$theme_id
	 * @param string	$key
	 * @param array		$data		Resource as get() returns it
	 * @param int		$revision	Revision the change was made from
	 * @return void
	 * @throws \RuntimeException	When the resource changed meanwhile
	 */
	public function save($theme_id, $key, array $data, $revision)
	{
		$theme_id = (int) $theme_id;
		$revision = (int) $revision;
		$empty = $data['active'] === null && $data['draft'] === null;
		$value = $this->encode($data);
		$where = ' WHERE ' . $this->db->sql_build_array('SELECT', array(
			'theme_id'		=> $theme_id,
			'data_key'		=> (string) $key,
			'data_revision'	=> $revision,
		));

		if ($revision === 0)
		{
			// Never saved: a row now present means someone saved it first
			$current = $this->get($theme_id, $key);
			if ($current['revision'] !== 0)
			{
				throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
			}

			if (!$empty)
			{
				$sql = 'INSERT INTO ' . $this->data_table . ' ' . $this->db->sql_build_array('INSERT', array(
					'theme_id'		=> $theme_id,
					'data_key'		=> $key,
					'data_revision'	=> 1,
					'data_value'	=> $value,
				));
				$this->db->sql_return_on_error(true);
				$this->db->sql_query($sql);
				$failed = (bool) $this->db->get_sql_error_triggered();
				$this->db->sql_return_on_error(false);

				if ($failed)
				{
					throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
				}
			}

			return;
		}

		if ($empty)
		{
			$sql = 'DELETE FROM ' . $this->data_table . $where;
		}
		else
		{
			$sql = 'UPDATE ' . $this->data_table . "
				SET data_revision = data_revision + 1,
					data_value = '" . $this->db->sql_escape($value) . "'" . $where;
		}
		$this->db->sql_query($sql);

		if ($this->db->sql_affectedrows() !== 1)
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}
	}

	/**
	 * Saves several resources together: all of them, or none when one changed meanwhile.
	 *
	 * @param int	$theme_id
	 * @param array	$resources	Key => resource as get_all() returns it, with the changes and its former revision
	 * @return void
	 * @throws \RuntimeException	When a resource changed meanwhile
	 */
	public function save_many($theme_id, array $resources)
	{
		$this->db->sql_transaction('begin');

		try
		{
			foreach ($resources as $key => $resource)
			{
				$this->save($theme_id, $key, $resource, $resource['revision']);
			}
		}
		catch (\RuntimeException $e)
		{
			$this->db->sql_transaction('rollback');

			throw $e;
		}

		$this->db->sql_transaction('commit');
	}

	/**
	 * Image files used by any theme, published or in a draft.
	 *
	 * @return array
	 */
	public function used_image_files()
	{
		$used = array();
		$sql = 'SELECT data_value
			FROM ' . $this->data_table . "
			WHERE data_key = 'images'";
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$data = $this->decode($row + array('data_revision' => 0));
			foreach (array($data['active'], $data['draft']) as $images)
			{
				foreach ((array) $images as $image)
				{
					if (isset($image['file']))
					{
						$used[] = $image['file'];
					}
				}
			}
		}
		$this->db->sql_freeresult($result);

		return array_values(array_unique($used));
	}

	/**
	 * Some resources of every theme, and whether a draft waits in any of its resources.
	 *
	 * @param array $themes	IDs of the themes
	 * @param array $keys	Resources to return
	 * @return array Theme ID => draft and resources, by key
	 */
	public function overview(array $themes, array $keys)
	{
		$overview = array_fill_keys($themes, array(
			'draft'		=> false,
			'resources'	=> array_fill_keys($keys, self::blank()),
		));

		$sql = 'SELECT theme_id, data_key, data_revision, data_value
			FROM ' . $this->data_table;
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$theme_id = (int) $row['theme_id'];
			if (!isset($overview[$theme_id]))
			{
				continue;
			}

			$data = $this->decode($row);
			$overview[$theme_id]['draft'] = $overview[$theme_id]['draft'] || $data['draft'] !== null;

			if (isset($overview[$theme_id]['resources'][$row['data_key']]))
			{
				$overview[$theme_id]['resources'][$row['data_key']] = $data;
			}
		}
		$this->db->sql_freeresult($result);

		return $overview;
	}

	/**
	 * A resource never saved.
	 *
	 * @return array
	 */
	public static function blank()
	{
		return array(
			'revision'			=> 0,
			'active'			=> null,
			'draft'				=> null,
			'active_options'	=> array(),
			'draft_options'		=> array(),
			'modified'			=> array(),
		);
	}

	/**
	 * Resource with all its parts, from a stored value.
	 *
	 * @param mixed $value
	 * @return array
	 */
	public static function complete($value)
	{
		$data = array_merge(self::blank(), is_array($value) ? array_intersect_key($value, self::blank()) : array());

		foreach (array('active_options', 'draft_options', 'modified') as $key)
		{
			$data[$key] = is_array($data[$key]) ? $data[$key] : array();
		}

		return $data;
	}

	/**
	 * Adds resources to a theme that has none. One query each: together, they could be more than
	 * the database takes at once.
	 *
	 * @param int	$theme_id
	 * @param array	$resources	Key => resource
	 * @param array	$revisions	Key => former revision
	 * @return void
	 */
	protected function insert($theme_id, array $resources, array $revisions = array())
	{
		foreach ($resources as $key => $data)
		{
			$sql = 'INSERT INTO ' . $this->data_table . ' ' . $this->db->sql_build_array('INSERT', array(
				'theme_id'		=> (int) $theme_id,
				'data_key'		=> (string) $key,
				'data_revision'	=> (isset($revisions[$key]) ? $revisions[$key] : 0) + 1,
				'data_value'	=> $this->encode($data),
			));
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Raw rows of a theme, by key.
	 *
	 * @param int $theme_id
	 * @return array
	 */
	protected function rows($theme_id)
	{
		$rows = array();
		$sql = 'SELECT data_key, data_revision, data_value
			FROM ' . $this->data_table . '
			WHERE theme_id = ' . (int) $theme_id;
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[$row['data_key']] = $row;
		}
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Resource from a row.
	 *
	 * @param array $row
	 * @return array
	 */
	protected function decode(array $row)
	{
		$data = self::complete(json_decode($row['data_value'], true));
		$data['revision'] = (int) $row['data_revision'];

		return $data;
	}

	/**
	 * Resource as it is stored; its revision has a column of its own.
	 *
	 * @param array $data
	 * @return string
	 */
	protected function encode(array $data)
	{
		return json_encode(array_diff_key(array_intersect_key($data, self::blank()), array('revision' => 0)));
	}

	/**
	 * Theme from a row.
	 *
	 * @param array $row
	 * @return array
	 */
	protected function theme_row(array $row)
	{
		return array(
			'id'	=> (int) $row['theme_id'],
			'name'	=> $row['theme_name'],
			'main'	=> (bool) $row['theme_main'],
			'time'	=> (int) $row['theme_time'],
		);
	}
}
