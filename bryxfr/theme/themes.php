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
 * Themes of the board: their published settings, their draft and who previews it.
 */
class themes
{
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var files */
	protected $files;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param files								$files
	 * @param string							$table
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db, files $files, $table)
	{
		$this->db = $db;
		$this->files = $files;
		$this->table = $table;
	}

	/**
	 * All themes, main theme first, then by name.
	 *
	 * @return array
	 */
	public function all()
	{
		$themes = array();

		$sql = 'SELECT *
			FROM ' . $this->table . '
			ORDER BY theme_main DESC, theme_name ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$themes[(int) $row['theme_id']] = $this->decode($row);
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
	public function get($theme_id)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE theme_id = ' . (int) $theme_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? $this->decode($row) : null;
	}

	/**
	 * The theme whose draft the user previews on the board, or null.
	 *
	 * @param int $user_id
	 * @return array|null
	 */
	public function previewed_by($user_id)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE preview_user_id = ' . (int) $user_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? $this->decode($row) : null;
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
			FROM ' . $this->table . "
			WHERE LOWER(theme_name) = '" . $this->db->sql_escape(utf8_strtolower($name)) . "'
				AND theme_id <> " . (int) $theme_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$exists = (bool) $this->db->sql_fetchfield('theme_id');
		$this->db->sql_freeresult($result);

		return $exists;
	}

	/**
	 * Creates a theme, empty (prosilver as it is) or as a copy of the published settings of another theme.
	 *
	 * @param string	$name
	 * @param array		$settings
	 * @return int		ID of the new theme
	 */
	public function create($name, array $settings)
	{
		$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', array(
			'theme_name'		=> $name,
			'theme_main'		=> 0,
			'theme_settings'	=> json_encode(catalogue::clean($settings)),
			'theme_draft'		=> '',
			'draft_user_id'		=> 0,
			'preview_user_id'	=> 0,
			'theme_time'		=> time(),
		));
		$this->db->sql_query($sql);

		return (int) $this->db->sql_nextid();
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
		$this->update($theme_id, array('theme_name' => $name));
	}

	/**
	 * Deletes a theme that is not the main one, and the images only it used.
	 *
	 * @param int $theme_id
	 * @return void
	 */
	public function delete($theme_id)
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE theme_main = 0
				AND theme_id = ' . (int) $theme_id;
		$this->db->sql_query($sql);

		$this->files->clean_images($this->used_images());
	}

	/**
	 * Saves the draft of a theme.
	 *
	 * @param int	$theme_id
	 * @param array	$settings
	 * @param int	$user_id	Administrator who changed it
	 * @return void
	 */
	public function save_draft($theme_id, array $settings, $user_id)
	{
		$this->update($theme_id, array(
			'theme_draft'	=> json_encode(catalogue::clean($settings)),
			'draft_user_id'	=> (int) $user_id,
		));
	}

	/**
	 * Publishes the draft of a theme. The preview ends.
	 *
	 * @param int $theme_id
	 * @return void
	 */
	public function publish($theme_id)
	{
		$theme = $this->get($theme_id);
		if (!$theme || $theme['draft'] === null)
		{
			return;
		}

		$this->update($theme_id, array(
			'theme_settings'	=> json_encode($theme['draft']),
			'theme_draft'		=> '',
			'draft_user_id'		=> 0,
			'preview_user_id'	=> 0,
			'theme_time'		=> time(),
		));

		$this->files->clean_images($this->used_images());
	}

	/**
	 * Drops the draft of a theme and its preview.
	 *
	 * @param int $theme_id
	 * @return void
	 */
	public function discard($theme_id)
	{
		$this->update($theme_id, array(
			'theme_draft'		=> '',
			'draft_user_id'		=> 0,
			'preview_user_id'	=> 0,
		));

		$this->files->clean_images($this->used_images());
	}

	/**
	 * Starts the preview of the draft of a theme for a user, who then previews no other theme;
	 * or stops the preview of the user with a theme ID of 0.
	 *
	 * @param int $theme_id
	 * @param int $user_id
	 * @return void
	 */
	public function preview($theme_id, $user_id)
	{
		$sql = 'UPDATE ' . $this->table . '
			SET preview_user_id = 0
			WHERE preview_user_id = ' . (int) $user_id;
		$this->db->sql_query($sql);

		if ($theme_id)
		{
			$this->update($theme_id, array('preview_user_id' => (int) $user_id));
		}
	}

	/**
	 * Image files used by the published settings or the draft of any theme.
	 *
	 * @return array
	 */
	public function used_images()
	{
		$used = array();

		foreach ($this->all() as $theme)
		{
			foreach (array($theme['settings'], $theme['draft']) as $settings)
			{
				if ($settings)
				{
					foreach ($settings['images'] as $image)
					{
						$used[] = $image['file'];
					}
				}
			}
		}

		return array_unique($used);
	}

	/**
	 * Updates columns of a theme.
	 *
	 * @param int	$theme_id
	 * @param array	$data
	 * @return void
	 */
	protected function update($theme_id, array $data)
	{
		$sql = 'UPDATE ' . $this->table . '
			SET ' . $this->db->sql_build_array('UPDATE', $data) . '
			WHERE theme_id = ' . (int) $theme_id;
		$this->db->sql_query($sql);
	}

	/**
	 * Row of the table with its settings and draft decoded.
	 *
	 * @param array $row
	 * @return array
	 */
	protected function decode(array $row)
	{
		$settings = json_decode($row['theme_settings'], true);
		$draft = $row['theme_draft'] !== '' ? json_decode($row['theme_draft'], true) : null;

		return array(
			'id'			=> (int) $row['theme_id'],
			'name'			=> $row['theme_name'],
			'main'			=> (bool) $row['theme_main'],
			'settings'		=> catalogue::clean(is_array($settings) ? $settings : array()),
			'draft'			=> is_array($draft) ? catalogue::clean($draft) : null,
			'draft_user_id'	=> (int) $row['draft_user_id'],
			'preview_user'	=> (int) $row['preview_user_id'],
			'time'			=> (int) $row['theme_time'],
		);
	}
}
