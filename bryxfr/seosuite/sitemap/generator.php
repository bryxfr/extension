<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\sitemap;

/**
 * Entries of the sitemap: the board home, then the forums, then the topics, as a guest can read them.
 *
 * The entries are split into files of a set size. The outline (readable forums, number of topics) and each file are
 * kept in phpBB's cache under a generation number: increasing the generation (invalidate()) renews everything after a
 * change of guest permissions, forums or topic visibility, without listing the cache entries.
 */
class generator
{
	/** Prefix of the configuration keys. */
	public const CONFIG_PREFIX = 'bryxfr_seosuite_sitemap_';

	/** Setting: sitemap served. Missing until the migration v103_settings has run. */
	public const ENABLED = self::CONFIG_PREFIX . 'enabled';

	/** Number raised to renew every cached part of the sitemap. */
	public const GENERATION = self::CONFIG_PREFIX . 'generation';

	/** Prefix of the cache entries. */
	public const CACHE_PREFIX = '_bryxfr_seosuite_sitemap_';

	/** Smallest and largest number of URLs per file (the protocol allows 50,000). */
	public const MIN_URLS = 100;
	public const MAX_URLS = 50000;

	/** Shortest and longest cache time, in minutes. */
	public const MIN_CACHE_TIME = 5;
	public const MAX_CACHE_TIME = 1440;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\event\dispatcher_interface */
	protected $dispatcher;

	/** @var string */
	protected $php_ext;

	/** @var \bryxfr\seosuite\urls\names|null */
	protected $names;

	/** @var array|null Outline of the current generation, read once */
	protected $outline;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\event\dispatcher_interface		$dispatcher
	 * @param string								$php_ext
	 * @param \bryxfr\seosuite\urls\names|null		$names		Titles of the readable addresses; null until the cache is
	 *														purged after an update from 1.0.14
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\event\dispatcher_interface $dispatcher, $php_ext, ?\bryxfr\seosuite\urls\names $names = null)
	{
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
		$this->dispatcher = $dispatcher;
		$this->php_ext = $php_ext;
		$this->names = $names;
	}

	/**
	 * Whether the sitemap is served.
	 *
	 * @return bool
	 */
	public function is_enabled()
	{
		return !empty($this->config[self::ENABLED]);
	}

	/**
	 * Number of sitemap files, at least one (the board home).
	 *
	 * @return int
	 */
	public function file_count()
	{
		$outline = $this->outline();

		return max(1, (int) ceil((1 + count($outline['forums']) + $outline['topics']) / $this->urls_per_file()));
	}

	/**
	 * Most recent change of each file, as timestamps (0 when unknown): the newest date of its entries.
	 *
	 * @return array File number => timestamp
	 */
	public function lastmods()
	{
		$outline = $this->outline();
		$per_file = $this->urls_per_file();
		$lastmods = array();

		// The board home and the forums come first, with the date of their last post
		$position = 0;
		$times = array_merge(array($outline['lastmod']), array_values($outline['forums']));

		foreach ($times as $time)
		{
			$file = intdiv($position++, $per_file) + 1;
			$lastmods[$file] = max(isset($lastmods[$file]) ? $lastmods[$file] : 0, $time);
		}

		foreach ($outline['topic_lastmods'] as $file => $time)
		{
			$lastmods[$file] = max(isset($lastmods[$file]) ? $lastmods[$file] : 0, $time);
		}

		return $lastmods;
	}

	/**
	 * Entries of a file: list of array(loc, lastmod), or null when the file does not exist.
	 *
	 * @param int $file File number, from 1
	 * @return array|null
	 */
	public function entries($file)
	{
		if ($file < 1 || $file > $this->file_count())
		{
			return null;
		}

		$key = $this->cache_key('file_' . $file);
		$entries = $this->cache->get($key);

		if ($entries === false)
		{
			$entries = $this->build_file($file);
			$this->cache->put($key, $entries, $this->cache_time());
		}

		// The address of the board depends on the request: it is not in the cache, only what follows it
		$board_url = generate_board_url() . '/';

		return array_map(function ($entry) use ($board_url) {
			return array(preg_match('#^https?://#i', $entry[0]) ? $entry[0] : $board_url . $entry[0], $entry[1]);
		}, $entries);
	}

	/**
	 * Renews every cached part of the sitemap at the next request.
	 *
	 * @return void
	 */
	public function invalidate()
	{
		$this->config->increment(self::GENERATION, 1);
		$this->outline = null;
	}

	/**
	 * URLs per file, within the protocol limits.
	 *
	 * @return int
	 */
	public function urls_per_file()
	{
		return max(self::MIN_URLS, min(self::MAX_URLS, (int) $this->config[self::CONFIG_PREFIX . 'urls_per_file']));
	}

	/**
	 * Cache time, in seconds.
	 *
	 * @return int
	 */
	protected function cache_time()
	{
		return 60 * max(self::MIN_CACHE_TIME, min(self::MAX_CACHE_TIME, (int) $this->config[self::CONFIG_PREFIX . 'cache_time']));
	}

	/**
	 * Cache key of the current generation.
	 *
	 * @param string $name Name of the part
	 * @return string
	 */
	protected function cache_key($name)
	{
		return self::CACHE_PREFIX . (int) $this->config[self::GENERATION] . '_' . $name;
	}

	/**
	 * Outline: forums readable by guests (id => lastmod, in board order), number of their approved topics and most
	 * recent change.
	 *
	 * @return array
	 */
	protected function outline()
	{
		if ($this->outline !== null)
		{
			return $this->outline;
		}

		$key = $this->cache_key('outline');
		$outline = $this->cache->get($key);

		// An outline cached by an older version lacks the places of the files: it is built again
		if (!is_array($outline) || !isset($outline['topic_after']))
		{
			$forums = $this->guest_forums();
			$outline = array_merge(array(
				'forums'	=> $forums,
				'lastmod'	=> $forums ? max($forums) : 0,
			), $this->scan_topics($forums));
			$this->cache->put($key, $outline, $this->cache_time());
		}

		return $this->outline = $outline;
	}

	/**
	 * Forums with topics that a guest can list and read, without password, in board order. The categories and the empty
	 * forums are kept out of the search results (listener::describe_forum()): they are not offered to search engines.
	 *
	 * @return array Forum id => last post time
	 */
	protected function guest_forums()
	{
		$sql = 'SELECT *
			FROM ' . USERS_TABLE . '
			WHERE user_id = ' . ANONYMOUS;
		$result = $this->db->sql_query($sql);
		$guest = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$guest)
		{
			return array();
		}

		$auth = new \phpbb\auth\auth();
		$auth->acl($guest);
		$readable = array_intersect(array_keys($auth->acl_getf('f_list', true)), array_keys($auth->acl_getf('f_read', true)));

		if (!$readable)
		{
			return array();
		}

		$sql = 'SELECT forum_id, forum_last_post_time
			FROM ' . FORUMS_TABLE . '
			WHERE ' . $this->db->sql_in_set('forum_id', $readable) . '
				AND forum_type = ' . FORUM_POST . "
				AND forum_topics_approved > 0
				AND forum_password = ''
			ORDER BY left_id ASC";
		$result = $this->db->sql_query($sql);

		$forums = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$forums[(int) $row['forum_id']] = (int) $row['forum_last_post_time'];
		}
		$this->db->sql_freeresult($result);

		return $forums;
	}

	/**
	 * Condition on the topics of the sitemap: approved topics of the given forums, shadow topics left out.
	 *
	 * @param array $forum_ids Forum ids
	 * @return string
	 */
	protected function topic_condition(array $forum_ids)
	{
		return $this->db->sql_in_set('forum_id', $forum_ids) . '
			AND topic_visibility = ' . ITEM_APPROVED . '
			AND topic_moved_id = 0';
	}

	/**
	 * Reads the topics of the sitemap once, in the order of the files: their number, the topic each file starts
	 * after, so a file is read from its place in the index rather than by skipping rows, and the newest date of the
	 * topics of each file.
	 *
	 * @param array $forums Forum id => last post time
	 * @return array topics, topic_after (file => topic id) and topic_lastmods (file => timestamp)
	 */
	protected function scan_topics(array $forums)
	{
		$scan = array('topics' => 0, 'topic_after' => array(), 'topic_lastmods' => array());

		if (!$forums)
		{
			return $scan;
		}

		$per_file = $this->urls_per_file();
		$position = 1 + count($forums);
		$previous = 0;

		$sql = 'SELECT topic_id, topic_last_post_time
			FROM ' . TOPICS_TABLE . '
			WHERE ' . $this->topic_condition(array_keys($forums)) . '
			ORDER BY topic_id ASC';
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$file = intdiv($position, $per_file) + 1;

			if (!isset($scan['topic_after'][$file]))
			{
				$scan['topic_after'][$file] = $previous;
				$scan['topic_lastmods'][$file] = 0;
			}

			$scan['topic_lastmods'][$file] = max($scan['topic_lastmods'][$file], (int) $row['topic_last_post_time']);
			$previous = (int) $row['topic_id'];
			$position++;
			$scan['topics']++;
		}
		$this->db->sql_freeresult($result);

		return $scan;
	}

	/**
	 * Entries of one file, without the address of the board. Position 0 is the board home, then come the forums, then the
	 * topics by id.
	 *
	 * @param int $file File number, from 1
	 * @return array
	 */
	protected function build_file($file)
	{
		$outline = $this->outline();
		$per_file = $this->urls_per_file();
		$first = ($file - 1) * $per_file;
		$last = $first + $per_file;
		$board_url = generate_board_url() . '/';
		$entries = array();

		if ($first === 0)
		{
			$entries[] = array('type' => 'index', 'id' => 0, 'loc' => $board_url, 'lastmod' => $outline['lastmod']);
		}

		// Forums take positions 1 to count(forums).
		$position = 1;

		foreach ($outline['forums'] as $forum_id => $lastmod)
		{
			if ($position >= $first && $position < $last)
			{
				$entries[] = array(
					'type'		=> 'forum',
					'id'		=> $forum_id,
					'loc'		=> $board_url . append_sid('viewforum.' . $this->php_ext, 'f=' . $forum_id, false, ''),
					'lastmod'	=> $lastmod,
				);
			}
			$position++;
		}

		$limit = $last - max($first, $position);

		if ($limit > 0 && isset($outline['topic_after'][$file]))
		{
			// The file starts after a known topic: no rows to skip
			$sql = 'SELECT topic_id, forum_id, topic_title, topic_last_post_time
				FROM ' . TOPICS_TABLE . '
				WHERE ' . $this->topic_condition(array_keys($outline['forums'])) . '
					AND topic_id > ' . (int) $outline['topic_after'][$file] . '
				ORDER BY topic_id ASC';
			$result = $this->db->sql_query_limit($sql, $limit);

			while ($row = $this->db->sql_fetchrow($result))
			{
				// The readable address has the title: a file with the number alone would only list redirections
				if ($this->names !== null)
				{
					$this->names->register_topics(array($row));
				}

				$entries[] = array(
					'type'		=> 'topic',
					'id'		=> (int) $row['topic_id'],
					'forum_id'	=> (int) $row['forum_id'],
					'title'		=> $row['topic_title'],
					'loc'		=> $board_url . append_sid('viewtopic.' . $this->php_ext, 't=' . (int) $row['topic_id'], false, ''),
					'lastmod'	=> (int) $row['topic_last_post_time'],
				);
			}
			$this->db->sql_freeresult($result);
		}

		/**
		 * Change the entries of a sitemap file before they are cached
		 *
		 * @event bryxfr.seosuite.sitemap_modify_entries
		 * @var int		file		File number, from 1
		 * @var array	entries		Entries: type (index, forum, topic), id, loc, lastmod; topics also have forum_id and
		 *							title. An entry without loc is left out.
		 * @since 1.0.3
		 */
		$vars = array('file', 'entries');
		extract($this->dispatcher->trigger_event('bryxfr.seosuite.sitemap_modify_entries', compact($vars)));

		$list = array();

		foreach ($entries as $entry)
		{
			if (!empty($entry['loc']))
			{
				$loc = (string) $entry['loc'];
				$list[] = array((strpos($loc, $board_url) === 0) ? (string) substr($loc, strlen($board_url)) : $loc, (int) $entry['lastmod']);
			}
		}

		return $list;
	}
}
