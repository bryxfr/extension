<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\postmodels;

/**
 * Stores the post templates and says which ones a member may use in a forum or in private messages.
 *
 * The cached catalogue holds titles and settings only: the text of a template is read when it is inserted.
 */
class catalog
{
	/** @var int Access levels, from the widest to the narrowest */
	const MEMBERS = 0;
	const MODERATORS = 1;
	const ADMINISTRATORS = 2;
	const FOUNDERS = 3;

	/** @var array Language key of each access level */
	const LEVELS = array(
		self::MEMBERS			=> 'BRYXFR_POSTMODELS_LEVEL_MEMBERS',
		self::MODERATORS		=> 'BRYXFR_POSTMODELS_LEVEL_MODERATORS',
		self::ADMINISTRATORS	=> 'BRYXFR_POSTMODELS_LEVEL_ADMINISTRATORS',
		self::FOUNDERS			=> 'BRYXFR_POSTMODELS_LEVEL_FOUNDERS',
	);

	/** @var int Longest title */
	const TITLE_LENGTH = 100;

	/** @var string Cache name of the catalogue */
	const CACHE_KEY = '_bryxfr_postmodels_catalog';

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth						$auth
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\user							$user
	 * @param string								$table_prefix
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\cache\driver\driver_interface $cache, \phpbb\db\driver\driver_interface $db, \phpbb\user $user, $table_prefix)
	{
		$this->auth = $auth;
		$this->cache = $cache;
		$this->db = $db;
		$this->user = $user;
		$this->table = $table_prefix . 'bryxfr_postmodels';
	}

	/**
	 * All templates in their order, without their text.
	 *
	 * @return array Rows keyed by template ID: id, title, level, pm, forums
	 */
	public function all()
	{
		$models = $this->cache->get(self::CACHE_KEY);

		if ($models === false)
		{
			$models = array();

			$sql = 'SELECT model_id, model_title, model_level, model_pm, model_forums
				FROM ' . $this->table . '
				ORDER BY model_order ASC, model_id ASC';
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$models[(int) $row['model_id']] = array(
					'id'		=> (int) $row['model_id'],
					'title'		=> $row['model_title'],
					'level'		=> (int) $row['model_level'],
					'pm'		=> (bool) $row['model_pm'],
					'forums'	=> self::forum_list($row['model_forums']),
				);
			}
			$this->db->sql_freeresult($result);

			$this->cache->put(self::CACHE_KEY, $models);
		}

		return $models;
	}

	/**
	 * Highest access level of the current user in a forum, or in private messages when the forum ID is 0.
	 *
	 * @param int $forum_id
	 * @return int
	 */
	public function level($forum_id)
	{
		if ((int) $this->user->data['user_type'] === USER_FOUNDER)
		{
			return self::FOUNDERS;
		}

		if ($this->auth->acl_get('a_'))
		{
			return self::ADMINISTRATORS;
		}

		$moderator = $forum_id ? $this->auth->acl_get('m_', (int) $forum_id) : ($this->auth->acl_get('m_') || $this->auth->acl_getf_global('m_'));

		return $moderator ? self::MODERATORS : self::MEMBERS;
	}

	/**
	 * Templates the current user may insert in a forum, or in private messages when the forum ID is 0.
	 *
	 * @param int $forum_id
	 * @return array
	 */
	public function visible($forum_id)
	{
		$forum_id = (int) $forum_id;
		$level = $this->level($forum_id);

		return array_filter($this->all(), function ($model) use ($forum_id, $level) {
			if ($model['level'] > $level)
			{
				return false;
			}

			return $forum_id ? (!$model['forums'] || in_array($forum_id, $model['forums'], true)) : $model['pm'];
		});
	}

	/**
	 * One template with its text, or null when it does not exist.
	 *
	 * @param int $model_id
	 * @return array|null
	 */
	public function get($model_id)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE model_id = ' . (int) $model_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row)
		{
			return null;
		}

		$row['model_forums'] = self::forum_list($row['model_forums']);

		return $row;
	}

	/**
	 * Adds a template at the end of the list, or updates one.
	 *
	 * @param array	$data		model_title, model_content, model_level, model_pm, model_forums (array of IDs)
	 * @param int	$model_id	0 to add
	 * @return int Template ID
	 */
	public function save(array $data, $model_id = 0)
	{
		$data['model_forums'] = implode(',', array_unique(array_map('intval', $data['model_forums'])));

		if ($model_id)
		{
			$sql = 'UPDATE ' . $this->table . '
				SET ' . $this->db->sql_build_array('UPDATE', $data) . '
				WHERE model_id = ' . (int) $model_id;
			$this->db->sql_query($sql);
		}
		else
		{
			$sql = 'SELECT MAX(model_order) AS last_order
				FROM ' . $this->table;
			$result = $this->db->sql_query($sql);
			$data['model_order'] = (int) $this->db->sql_fetchfield('last_order') + 1;
			$this->db->sql_freeresult($result);

			$this->db->sql_query('INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', $data));
			$model_id = (int) $this->db->sql_nextid();
		}

		$this->purge();

		return (int) $model_id;
	}

	/**
	 * Deletes a template.
	 *
	 * @param int $model_id
	 * @return void
	 */
	public function delete($model_id)
	{
		$this->db->sql_query('DELETE FROM ' . $this->table . ' WHERE model_id = ' . (int) $model_id);
		$this->purge();
	}

	/**
	 * Swaps a template with its neighbour.
	 *
	 * @param int	$model_id
	 * @param bool	$up
	 * @return bool False when the template is already first or last
	 */
	public function move($model_id, $up)
	{
		$ids = array_keys($this->all());
		$position = array_search((int) $model_id, $ids, true);
		$other = $position === false ? false : $position + ($up ? -1 : 1);

		if ($other === false || !isset($ids[$other]))
		{
			return false;
		}

		list($ids[$position], $ids[$other]) = array($ids[$other], $ids[$position]);

		// Numbers the whole list again, so that gaps left by deleted templates do not matter
		$this->db->sql_transaction('begin');
		foreach ($ids as $order => $id)
		{
			$sql = 'UPDATE ' . $this->table . '
				SET model_order = ' . ((int) $order + 1) . '
				WHERE model_id = ' . (int) $id;
			$this->db->sql_query($sql);
		}
		$this->db->sql_transaction('commit');

		$this->purge();

		return true;
	}

	/**
	 * Whether a title is already used by another template.
	 *
	 * @param string	$title
	 * @param int		$model_id	Template being edited, 0 when adding
	 * @return bool
	 */
	public function title_exists($title, $model_id)
	{
		$sql = 'SELECT model_id
			FROM ' . $this->table . "
			WHERE model_title = '" . $this->db->sql_escape($title) . "'
				AND model_id <> " . (int) $model_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$exists = (bool) $this->db->sql_fetchfield('model_id');
		$this->db->sql_freeresult($result);

		return $exists;
	}

	/**
	 * Forgets the cached catalogue.
	 *
	 * @return void
	 */
	public function purge()
	{
		$this->cache->destroy(self::CACHE_KEY);
	}

	/**
	 * Forum IDs stored as a comma separated list. An empty list means all forums.
	 *
	 * @param string $value
	 * @return array
	 */
	protected static function forum_list($value)
	{
		return array_values(array_filter(array_map('intval', explode(',', (string) $value))));
	}
}
