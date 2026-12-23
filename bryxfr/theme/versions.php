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
 * Published versions of the themes, to go back to one of them, and the publication that waits for its date.
 * A version holds everything that was published; a planned publication holds only what it changes, so that
 * what is published in the meantime stays.
 */
class versions
{
	/** @var string Setting with the number of versions kept for each theme; missing until migration v1025 */
	const CONFIG = 'bryxfr_theme_versions';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var store */
	protected $store;

	/** @var string */
	protected $versions_table;

	/** @var string */
	protected $data_table;

	/** @var string */
	protected $users_table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param store								$store
	 * @param string							$versions_table
	 * @param string							$data_table
	 * @param string							$users_table
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, store $store, $versions_table, $data_table, $users_table)
	{
		$this->config = $config;
		$this->db = $db;
		$this->store = $store;
		$this->versions_table = $versions_table;
		$this->data_table = $data_table;
		$this->users_table = $users_table;
	}

	/**
	 * Whether the tables are there: after an update by FTP, they only are once the extension is enabled again.
	 *
	 * @return bool
	 */
	public function available()
	{
		return isset($this->config[self::CONFIG]);
	}

	/**
	 * Keeps what a theme shows now, unless it is the last version. The oldest versions go.
	 *
	 * @param int $theme_id
	 * @param int $user_id	Who published it
	 * @return void
	 */
	public function record($theme_id, $user_id)
	{
		if (!$this->available())
		{
			return;
		}

		$ids = $this->ids($theme_id);
		$content = self::published($this->store->get_all($theme_id));
		$changes = self::changes($ids ? $this->content($theme_id, $ids[0]) : array(), $content);

		if ($ids && !$changes)
		{
			return;
		}

		$this->db->sql_transaction('begin');
		$this->insert($theme_id, $user_id, time(), $ids ? $changes : array(), $content, false);
		$this->delete(array_slice($ids, max(1, (int) $this->config[self::CONFIG]) - 1));
		$this->db->sql_transaction('commit');
	}

	/**
	 * Versions of a theme, the last one first.
	 *
	 * @param int $theme_id
	 * @return array ID => time, name of the user, changes as changes() gives them, settings and images
	 */
	public function all($theme_id)
	{
		$versions = array();

		if (!$this->available())
		{
			return $versions;
		}

		$sql = 'SELECT v.version_id, v.version_time, v.version_changes, u.username
			FROM ' . $this->versions_table . ' v
			LEFT JOIN ' . $this->users_table . ' u
				ON (u.user_id = v.user_id)
			WHERE v.theme_id = ' . (int) $theme_id . '
				AND v.version_planned = 0
			ORDER BY v.version_id DESC';
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$versions[(int) $row['version_id']] = array(
				'time'		=> (int) $row['version_time'],
				'user'		=> (string) $row['username'],
				'changes'	=> (array) json_decode($row['version_changes'], true),
				'settings'	=> store::blank(),
				'images'	=> store::blank(),
			);
		}
		$this->db->sql_freeresult($result);

		foreach ($this->data(array_keys($versions), array(drafts::SETTINGS, drafts::IMAGES)) as $version_id => $content)
		{
			$versions[$version_id] = $content + $versions[$version_id];
		}

		return $versions;
	}

	/**
	 * Everything a version of a theme had published.
	 *
	 * @param int $theme_id
	 * @param int $version_id
	 * @return array|null Key => resource, or null when the version is not there
	 */
	public function content($theme_id, $version_id)
	{
		if (!$this->available() || !in_array((int) $version_id, $this->ids($theme_id), true))
		{
			return null;
		}

		$data = $this->data(array($version_id));

		return isset($data[$version_id]) ? $data[$version_id] : array();
	}

	/**
	 * Plans a publication, in place of the one the theme may have.
	 *
	 * @param int	$theme_id
	 * @param int	$user_id
	 * @param int	$time
	 * @param array	$changes	Key => resource, as drafts::pending() gives them
	 * @return void
	 */
	public function plan($theme_id, $user_id, $time, array $changes)
	{
		$this->db->sql_transaction('begin');
		$this->cancel($theme_id);
		$this->insert($theme_id, $user_id, $time, self::names($changes), $changes, true);
		$this->db->sql_transaction('commit');
	}

	/**
	 * Publications that wait for their date, by theme.
	 *
	 * @return array Theme ID => ID, time, ID and name of the user, names of what will change by key
	 */
	public function planned()
	{
		$planned = array();

		if (!$this->available())
		{
			return $planned;
		}

		$sql = 'SELECT v.version_id, v.theme_id, v.user_id, v.version_time, v.version_changes, u.username
			FROM ' . $this->versions_table . ' v
			LEFT JOIN ' . $this->users_table . ' u
				ON (u.user_id = v.user_id)
			WHERE v.version_planned = 1
			ORDER BY v.version_time ASC';
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$planned[(int) $row['theme_id']] = array(
				'id'		=> (int) $row['version_id'],
				'time'		=> (int) $row['version_time'],
				'user_id'	=> (int) $row['user_id'],
				'user'		=> (string) $row['username'],
				'changes'	=> (array) json_decode($row['version_changes'], true),
			);
		}
		$this->db->sql_freeresult($result);

		return $planned;
	}

	/**
	 * Gives up the planned publication of a theme, or takes it to publish it now.
	 *
	 * @param int $theme_id
	 * @return array|null Its changes by key, or null when there is none, or none any more
	 */
	public function cancel($theme_id)
	{
		$planned = $this->planned();
		if (!isset($planned[$theme_id]))
		{
			return null;
		}

		$version_id = $planned[$theme_id]['id'];
		$data = $this->data(array($version_id));

		return $this->delete(array($version_id)) ? $data[$version_id] : null;
	}

	/**
	 * Publishes the planned changes of a theme: once, even when several pages do it at the same time, and later when it
	 * does not succeed now.
	 *
	 * @param int		$theme_id
	 * @param callable	$publish	Takes the changes
	 * @return bool Whether they were published
	 */
	public function carry_out($theme_id, callable $publish)
	{
		$this->db->sql_transaction('begin');

		try
		{
			$changes = $this->cancel($theme_id);
			if ($changes !== null)
			{
				$publish($changes);
			}
		}
		catch (\RuntimeException $e)
		{
			$this->db->sql_transaction('rollback');

			return false;
		}

		$this->db->sql_transaction('commit');

		return $changes !== null;
	}

	/**
	 * Deletes the versions and the planned publication of a theme.
	 *
	 * @param int $theme_id
	 * @return void
	 */
	public function delete_theme($theme_id)
	{
		if ($this->available())
		{
			$this->cancel($theme_id);
			$this->delete($this->ids($theme_id));
		}
	}

	/**
	 * Image files used by any theme: published, in a draft, in a version or in a planned publication.
	 *
	 * @return array
	 */
	public function used_image_files()
	{
		$used = $this->store->used_image_files();

		if (!$this->available())
		{
			return $used;
		}

		$sql = 'SELECT data_value
			FROM ' . $this->data_table . "
			WHERE data_key = '" . $this->db->sql_escape(drafts::IMAGES) . "'";
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$images = store::complete(json_decode($row['data_value'], true))['active'];
			$used = array_merge($used, array_column(array_filter((array) $images), 'file'));
		}
		$this->db->sql_freeresult($result);

		return array_values(array_unique($used));
	}

	/**
	 * Published part of the resources of a theme.
	 *
	 * @param array $resources
	 * @return array Key => resource
	 */
	public static function published(array $resources)
	{
		return array_map(function ($resource)
		{
			return array_intersect_key($resource, array('active' => 0, 'active_options' => 0)) + store::blank();
		}, array_filter($resources, function ($resource)
		{
			return $resource['active'] !== null;
		}));
	}

	/**
	 * Names of what differs between two versions: settings, images, files and templates.
	 *
	 * @param array $before	Key => resource
	 * @param array $after
	 * @return array Key => names
	 */
	public static function changes(array $before, array $after)
	{
		$changes = array();

		foreach (array_keys($before + $after) as $key)
		{
			$old = isset($before[$key]) ? $before[$key] : store::blank();
			$new = isset($after[$key]) ? $after[$key] : store::blank();

			if (drafts::is_template($key))
			{
				$changes[$key] = $old['active'] !== $new['active'] ? array(substr($key, strlen(store::TEMPLATE))) : array();
				continue;
			}

			$old['active'] = $key === drafts::SETTINGS ? drafts::settings($old, 'active') : (array) $old['active'];
			$new['active'] = $key === drafts::SETTINGS ? drafts::settings($new, 'active') : (array) $new['active'];

			$changes[$key] = array_map('strval', array_values(array_filter(array_keys($old['active'] + $new['active']), function ($name) use ($old, $new)
			{
				return self::part($old, $name) != self::part($new, $name);
			})));
		}

		return array_filter($changes);
	}

	/**
	 * Setting, image or file of a resource, with its options.
	 *
	 * @param array		$resource
	 * @param string	$name
	 * @return array
	 */
	protected static function part(array $resource, $name)
	{
		return array(
			isset($resource['active'][$name]) ? $resource['active'][$name] : null,
			isset($resource['active_options'][$name]) ? $resource['active_options'][$name] : null,
		);
	}

	/**
	 * Names of what a planned publication changes.
	 *
	 * @param array $changes	Key => changes, as drafts::pending() gives them
	 * @return array Key => names
	 */
	protected static function names(array $changes)
	{
		$names = array();

		foreach ($changes as $key => $change)
		{
			$names[$key] = drafts::is_template($key) ? array(substr($key, strlen(store::TEMPLATE))) : array_map('strval', array_keys($change['active']));
		}

		return $names;
	}

	/**
	 * Versions of a theme, the last one first.
	 *
	 * @param int $theme_id
	 * @return array IDs
	 */
	protected function ids($theme_id)
	{
		$ids = array();
		$sql = 'SELECT version_id
			FROM ' . $this->versions_table . '
			WHERE theme_id = ' . (int) $theme_id . '
				AND version_planned = 0
			ORDER BY version_id DESC';
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$ids[] = (int) $row['version_id'];
		}
		$this->db->sql_freeresult($result);

		return $ids;
	}

	/**
	 * Resources of some versions.
	 *
	 * @param array $ids
	 * @param array $keys	Resources to read, all of them by default
	 * @return array Version ID => key => resource
	 */
	protected function data(array $ids, array $keys = array())
	{
		$data = array_fill_keys($ids, array());

		if (!$ids)
		{
			return $data;
		}

		$sql = 'SELECT version_id, data_key, data_value
			FROM ' . $this->data_table . '
			WHERE ' . $this->db->sql_in_set('version_id', $ids) . ($keys ? '
				AND ' . $this->db->sql_in_set('data_key', $keys) : '');
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$data[(int) $row['version_id']][$row['data_key']] = store::complete(json_decode($row['data_value'], true));
		}
		$this->db->sql_freeresult($result);

		return $data;
	}

	/**
	 * Adds a version. One query for each resource: together, they could be more than the database takes at once.
	 *
	 * @param int	$theme_id
	 * @param int	$user_id
	 * @param int	$time
	 * @param array	$names		Names of what changed, by key
	 * @param array	$content	Key => resource
	 * @param bool	$planned
	 * @return void
	 */
	protected function insert($theme_id, $user_id, $time, array $names, array $content, $planned)
	{
		$sql = 'INSERT INTO ' . $this->versions_table . ' ' . $this->db->sql_build_array('INSERT', array(
			'theme_id'			=> (int) $theme_id,
			'user_id'			=> (int) $user_id,
			'version_time'		=> (int) $time,
			'version_planned'	=> (int) $planned,
			'version_changes'	=> json_encode($names),
		));
		$this->db->sql_query($sql);
		$version_id = (int) $this->db->sql_nextid();

		foreach ($content as $key => $resource)
		{
			$sql = 'INSERT INTO ' . $this->data_table . ' ' . $this->db->sql_build_array('INSERT', array(
				'version_id'	=> $version_id,
				'data_key'		=> (string) $key,
				'data_value'	=> json_encode(array_intersect_key($resource, array('active' => 0, 'active_options' => 0))),
			));
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Deletes versions.
	 *
	 * @param array $ids
	 * @return bool Whether they were still there
	 */
	protected function delete(array $ids)
	{
		if (!$ids)
		{
			return false;
		}

		$sql = 'DELETE FROM ' . $this->versions_table . '
			WHERE ' . $this->db->sql_in_set('version_id', $ids);
		$this->db->sql_query($sql);
		$deleted = (bool) $this->db->sql_affectedrows();

		$sql = 'DELETE FROM ' . $this->data_table . '
			WHERE ' . $this->db->sql_in_set('version_id', $ids);
		$this->db->sql_query($sql);

		return $deleted;
	}
}
