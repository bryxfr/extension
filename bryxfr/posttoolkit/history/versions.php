<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\history;

/**
 * Earlier versions of the posts.
 */
class versions
{
	/** @var int Posts whose orphan versions are removed per run of the daily task */
	const ORPHANS_BATCH = 500;

	/** @var array Columns of the display options of a post text, with the flag of each one */
	const OPTIONS = array(
		'enable_bbcode'		=> OPTION_FLAG_BBCODE,
		'enable_smilies'	=> OPTION_FLAG_SMILIES,
		'enable_magic_url'	=> OPTION_FLAG_LINKS,
	);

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
		$this->table = $table_prefix . 'bryxfr_posttoolkit_history';
	}

	/**
	 * Name of the table of the versions.
	 *
	 * @return string
	 */
	public function table()
	{
		return $this->table;
	}

	/**
	 * Whether the table and the settings are there: not yet when the files were updated and the extension was not
	 * enabled again.
	 *
	 * @return bool
	 */
	public function installed()
	{
		return isset($this->config['bryxfr_posttoolkit_history_enabled']);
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
		foreach (array_keys(self::OPTIONS) as $column)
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
	 * What the history shows of the current version of a post, in the shape of a kept version. phpBB does not write in
	 * the post the edits of a moderator without a reason, nor those of the last post of a topic: the version kept just
	 * before then tells when the current one was written, and by whom.
	 *
	 * @param array $post Post row
	 * @param array $last Newest kept version of the post, if any
	 * @return array
	 */
	public static function describe(array $post, array $last = array())
	{
		// A version is kept a moment after phpBB reads the time of the edit
		if ($last && (int) $last['replaced_time'] > (int) $post['post_edit_time'] + 5)
		{
			$post['post_edit_time'] = $last['replaced_time'];
			$post['post_edit_user'] = $last['replaced_user_id'];
			$post['post_edit_reason'] = '';
		}

		$edited = (int) $post['post_edit_time'] > 0;

		return array(
			'version_time'		=> $edited ? (int) $post['post_edit_time'] : (int) $post['post_time'],
			'version_reason'	=> $edited ? (string) $post['post_edit_reason'] : '',
			'version_user_id'	=> ($edited && $post['post_edit_user']) ? (int) $post['post_edit_user'] : (int) $post['poster_id'],
			'post_subject'		=> (string) $post['post_subject'],
			'post_text'			=> (string) $post['post_text'],
			'bbcode_uid'		=> (string) $post['bbcode_uid'],
			'bbcode_bitfield'	=> (string) $post['bbcode_bitfield'],
			'text_options'		=> self::text_options($post),
		);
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
		$sql = 'SELECT replaced_time, replaced_user_id
			FROM ' . $this->table . '
			WHERE post_id = ' . (int) $post['post_id'] . '
			ORDER BY version_id DESC';
		$result = $this->db->sql_query_limit($sql, 1);
		$last = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', array_merge(self::describe($post, $last ?: array()), array(
			'post_id'			=> (int) $post['post_id'],
			'replaced_time'		=> time(),
			'replaced_user_id'	=> (int) $user_id,
		)));
		$this->db->sql_query($sql);

		$this->trim($post['post_id']);
	}

	/**
	 * Display options of a post text (BBCode, smilies, links), as one number.
	 *
	 * @param array $post Post row
	 * @return int
	 */
	public static function text_options(array $post)
	{
		$options = 0;
		foreach (self::OPTIONS as $column => $flag)
		{
			$options |= $post[$column] ? $flag : 0;
		}

		return $options;
	}

	/**
	 * Display options of a kept version, as the columns of a post.
	 *
	 * @param array $version
	 * @return array
	 */
	public static function option_columns(array $version)
	{
		$columns = array();
		foreach (self::OPTIONS as $column => $flag)
		{
			$columns[$column] = ((int) $version['text_options'] & $flag) ? 1 : 0;
		}

		return $columns;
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
	 * One version of a post.
	 *
	 * @param int $post_id
	 * @param int $version_id
	 * @return array|null
	 */
	public function get($post_id, $version_id)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE post_id = ' . (int) $post_id . '
				AND version_id = ' . (int) $version_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: null;
	}

	/**
	 * Deletes the versions of posts.
	 *
	 * @param array $post_ids
	 * @return void
	 */
	public function forget(array $post_ids)
	{
		if ($post_ids)
		{
			$sql = 'DELETE FROM ' . $this->table . '
				WHERE ' . $this->db->sql_in_set('post_id', array_map('intval', $post_ids));
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Deletes the versions of the posts of a forum.
	 *
	 * @param int $forum_id
	 * @return void
	 */
	public function forget_forum($forum_id)
	{
		$sql = 'SELECT DISTINCT v.post_id
			FROM ' . $this->table . ' v, ' . POSTS_TABLE . ' p
			WHERE p.forum_id = ' . (int) $forum_id . '
				AND v.post_id = p.post_id';
		$result = $this->db->sql_query($sql);
		$post_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'post_id'));
		$this->db->sql_freeresult($result);

		foreach (array_chunk($post_ids, 500) as $chunk)
		{
			$this->forget($chunk);
		}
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

		$this->forget($post_ids);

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
		$max = max(1, (int) $this->config['bryxfr_posttoolkit_history_max']);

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
