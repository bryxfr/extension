<?php
/**
 *
 * Edit History. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\edithistory;

/**
 * Earlier versions of the posts.
 */
class versions
{
	/** Prefix of the configuration keys. */
	public const CONFIG_PREFIX = 'bryxfr_edithistory_';

	/** Posts whose orphan versions are removed per run of the purge. */
	public const ORPHANS_BATCH = 500;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param string							$table_prefix
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, $table_prefix)
	{
		$this->config = $config;
		$this->db = $db;
		$this->table = $table_prefix . 'bryxfr_edithistory';
	}

	/**
	 * Whether a user may read the history of a post: moderators who can edit posts of the forum, and the author
	 * when the settings allow it. Reading the forum is checked by the caller.
	 *
	 * @param \phpbb\auth\auth		$auth
	 * @param \phpbb\config\config	$config
	 * @param \phpbb\user			$user
	 * @param int					$forum_id
	 * @param int					$poster_id
	 * @return bool
	 */
	public static function can_read(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\user $user, $forum_id, $poster_id)
	{
		return self::moderator($auth, $user, $forum_id) || self::author($config, $user, $poster_id);
	}

	/**
	 * Whether a member moderates the posts of a forum: may read every history there and restore versions.
	 *
	 * @param \phpbb\auth\auth	$auth
	 * @param \phpbb\user		$user
	 * @param int				$forum_id
	 * @return bool
	 */
	public static function moderator(\phpbb\auth\auth $auth, \phpbb\user $user, $forum_id)
	{
		return self::member($user) && $auth->acl_get('m_edit', (int) $forum_id);
	}

	/**
	 * Whether a member may read the history of their own post, when the settings allow it.
	 *
	 * @param \phpbb\config\config	$config
	 * @param \phpbb\user			$user
	 * @param int					$poster_id
	 * @return bool
	 */
	public static function author(\phpbb\config\config $config, \phpbb\user $user, $poster_id)
	{
		return self::member($user) && !empty($config[self::CONFIG_PREFIX . 'author']) && (int) $poster_id !== ANONYMOUS
			&& (int) $poster_id === (int) $user->data['user_id'];
	}

	/**
	 * Registered member, not a bot.
	 *
	 * @param \phpbb\user $user
	 * @return bool
	 */
	public static function member(\phpbb\user $user)
	{
		return !empty($user->data['is_registered']) && empty($user->data['is_bot']);
	}

	/**
	 * Whether an edit changes what readers see: the subject, the text or its formatting options.
	 *
	 * @param array $post	Current post row
	 * @param array $new	New values, as sent to the posts table
	 * @return bool
	 */
	public static function changed(array $post, array $new)
	{
		foreach (array('post_subject', 'post_text') as $column)
		{
			if (isset($new[$column]) && (string) $new[$column] !== (string) $post[$column])
			{
				return true;
			}
		}

		// Options come as booleans from submit_post() and as numbers from the database.
		foreach (array('enable_bbcode', 'enable_smilies', 'enable_magic_url') as $column)
		{
			if (isset($new[$column]) && (int) $new[$column] !== (int) $post[$column])
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Current version of a post, as stored in the posts table.
	 *
	 * @param int $post_id
	 * @return array|null
	 */
	public function current($post_id)
	{
		$sql = 'SELECT post_id, poster_id, post_time, post_edit_time, post_edit_user, post_edit_reason, post_subject, post_text,
				bbcode_uid, bbcode_bitfield, enable_bbcode, enable_smilies, enable_magic_url
			FROM ' . POSTS_TABLE . '
			WHERE post_id = ' . (int) $post_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: null;
	}

	/**
	 * Keeps the current version of a post before it is replaced, then drops the oldest versions above the limit.
	 *
	 * @param array	$post		Current version (see current())
	 * @param int	$user_id	Member who replaces it
	 * @return void
	 */
	public function save(array $post, $user_id)
	{
		$edited = (int) $post['post_edit_time'] > 0;

		$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', array(
			'post_id'			=> (int) $post['post_id'],
			'version_time'		=> $edited ? (int) $post['post_edit_time'] : (int) $post['post_time'],
			'version_reason'	=> $edited ? (string) $post['post_edit_reason'] : '',
			'version_user_id'	=> ($edited && $post['post_edit_user']) ? (int) $post['post_edit_user'] : (int) $post['poster_id'],
			'replaced_time'		=> time(),
			'replaced_user_id'	=> (int) $user_id,
			'post_subject'		=> (string) $post['post_subject'],
			'post_text'			=> (string) $post['post_text'],
			'bbcode_uid'		=> (string) $post['bbcode_uid'],
			'bbcode_bitfield'	=> (string) $post['bbcode_bitfield'],
			'text_options'		=> self::text_options($post),
		));
		$this->db->sql_query($sql);

		$this->trim($post['post_id']);
	}

	/**
	 * Display options of a post text (BBCode, smilies, links).
	 *
	 * @param array $post
	 * @return int
	 */
	public static function text_options(array $post)
	{
		return ($post['enable_bbcode'] ? OPTION_FLAG_BBCODE : 0) + ($post['enable_smilies'] ? OPTION_FLAG_SMILIES : 0) + ($post['enable_magic_url'] ? OPTION_FLAG_LINKS : 0);
	}

	/**
	 * Number of kept versions of posts.
	 *
	 * @param array $post_ids
	 * @return array Post id => number of versions, for the posts that have some
	 */
	public function counts(array $post_ids)
	{
		if (!$post_ids)
		{
			return array();
		}

		$sql = 'SELECT post_id, COUNT(version_id) AS total
			FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('post_id', array_map('intval', $post_ids)) . '
			GROUP BY post_id';
		$result = $this->db->sql_query($sql);

		$counts = array();
		while ($row = $this->db->sql_fetchrow($result))
		{
			$counts[(int) $row['post_id']] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		return $counts;
	}

	/**
	 * Versions of a post, newest first.
	 *
	 * @param int $post_id
	 * @return array
	 */
	public function for_post($post_id)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE post_id = ' . (int) $post_id . '
			ORDER BY version_id DESC';
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Deletes the versions of posts.
	 *
	 * @param array $post_ids
	 * @return void
	 */
	public function delete_posts(array $post_ids)
	{
		if ($post_ids)
		{
			$sql = 'DELETE FROM ' . $this->table . '
				WHERE ' . $this->db->sql_in_set('post_id', array_map('intval', $post_ids));
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Deletes the versions of all the posts of topics.
	 *
	 * @param array $topic_ids
	 * @return void
	 */
	public function delete_topics(array $topic_ids)
	{
		if (!$topic_ids)
		{
			return;
		}

		$sql = 'SELECT post_id
			FROM ' . POSTS_TABLE . '
			WHERE ' . $this->db->sql_in_set('topic_id', array_map('intval', $topic_ids));
		$result = $this->db->sql_query($sql);
		$post_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'post_id'));
		$this->db->sql_freeresult($result);

		$this->delete_posts($post_ids);
	}

	/**
	 * Deletes the versions replaced before a time.
	 *
	 * @param int $before
	 * @return void
	 */
	public function purge($before)
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE replaced_time < ' . (int) $before;
		$this->db->sql_query($sql);
	}

	/**
	 * Removes the versions of posts that no longer exist (posts removed without phpBB's delete functions).
	 *
	 * @return int Number of posts cleaned
	 */
	public function orphans()
	{
		$sql = 'SELECT DISTINCT v.post_id
			FROM ' . $this->table . ' v
			LEFT JOIN ' . POSTS_TABLE . ' p
				ON p.post_id = v.post_id
			WHERE p.post_id IS NULL';
		$result = $this->db->sql_query_limit($sql, self::ORPHANS_BATCH);
		$post_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'post_id'));
		$this->db->sql_freeresult($result);

		$this->delete_posts($post_ids);

		return count($post_ids);
	}

	/**
	 * Keeps only the newest versions of a post, as many as the settings allow.
	 *
	 * @param int $post_id
	 * @return void
	 */
	protected function trim($post_id)
	{
		$max = max(1, (int) $this->config[self::CONFIG_PREFIX . 'max']);

		$sql = 'SELECT version_id
			FROM ' . $this->table . '
			WHERE post_id = ' . (int) $post_id . '
			ORDER BY version_id DESC';
		$result = $this->db->sql_query_limit($sql, 1, $max);
		$newest_dropped = $this->db->sql_fetchfield('version_id');
		$this->db->sql_freeresult($result);

		if ($newest_dropped)
		{
			$sql = 'DELETE FROM ' . $this->table . '
				WHERE post_id = ' . (int) $post_id . '
					AND version_id <= ' . (int) $newest_dropped;
			$this->db->sql_query($sql);
		}
	}
}
