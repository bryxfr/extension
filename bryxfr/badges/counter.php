<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\badges;

/**
 * Counters kept in the users table, level changes and their notification, and the nightly recount.
 */
class counter
{
	/** @var string Topics started */
	const TOPICS = 'user_bryxfr_badges_topics';

	/** @var string Reactions received */
	const REACTIONS = 'user_bryxfr_badges_reactions';

	/** @var string Rank of the last known level, -1 when not known yet */
	const LEVEL = 'user_bryxfr_badges_level';

	/** @var int Members recounted per cron run */
	const BATCH = 500;

	/** @var rules */
	protected $rules;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\notification\manager */
	protected $notifications;

	/** @var \phpbb\extension\manager */
	protected $extensions;

	/** @var string */
	protected $reactions_table;

	/**
	 * Constructor
	 *
	 * @param rules								$rules
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\notification\manager		$notifications
	 * @param \phpbb\extension\manager			$extensions
	 * @param string							$table_prefix
	 */
	public function __construct(rules $rules, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\notification\manager $notifications, \phpbb\extension\manager $extensions, $table_prefix)
	{
		$this->rules = $rules;
		$this->config = $config;
		$this->db = $db;
		$this->notifications = $notifications;
		$this->extensions = $extensions;
		$this->reactions_table = $table_prefix . 'bryxfr_reactions';
	}

	/**
	 * Recounts the topics started and the reactions received by some members, then checks their level. Reactions
	 * received are counted even while members cannot react.
	 *
	 * @param array	$user_ids
	 * @param bool	$topics		Whether to recount the topics started
	 * @param bool	$reactions	Whether to recount the reactions received
	 * @return void
	 */
	public function refresh(array $user_ids, $topics = true, $reactions = true)
	{
		$user_ids = array_values(array_unique(array_filter(array_map('intval', $user_ids), function ($user_id) {
			return $user_id > 0 && $user_id !== ANONYMOUS;
		})));

		if (!$user_ids)
		{
			return;
		}

		$sets = array();

		if ($topics)
		{
			$sets[] = self::TOPICS . ' = (' . $this->topics_sql() . ')';
		}

		if ($reactions && features::has_reactions($this->config, $this->extensions))
		{
			$sets[] = self::REACTIONS . ' = (' . $this->reactions_sql() . ')';
		}

		if ($sets)
		{
			$sql = 'UPDATE ' . USERS_TABLE . '
				SET ' . implode(', ', $sets) . '
				WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
			$this->db->sql_query($sql);
		}

		$this->check($user_ids);
	}

	/**
	 * Sub-query: visible topics started by the member of the row, in forums that count posts (first post counted).
	 *
	 * @return string
	 */
	protected function topics_sql()
	{
		return 'SELECT COUNT(t.topic_id)
			FROM ' . TOPICS_TABLE . ' t, ' . POSTS_TABLE . ' fp
			WHERE t.topic_poster = ' . USERS_TABLE . '.user_id
				AND fp.post_id = t.topic_first_post_id
				AND t.topic_visibility = ' . ITEM_APPROVED . '
				AND t.topic_status <> ' . ITEM_MOVED . '
				AND fp.post_postcount = 1';
	}

	/**
	 * Sub-query: reactions of other members to the visible posts of the member of the row.
	 *
	 * @return string
	 */
	protected function reactions_sql()
	{
		return 'SELECT COUNT(r.post_id)
			FROM ' . $this->reactions_table . ' r, ' . POSTS_TABLE . ' p
			WHERE p.poster_id = ' . USERS_TABLE . '.user_id
				AND r.post_id = p.post_id
				AND r.user_id <> p.poster_id
				AND p.post_visibility = ' . ITEM_APPROVED;
	}

	/**
	 * Authors of some topics.
	 *
	 * @param array $topic_ids
	 * @return array
	 */
	public function topic_posters(array $topic_ids)
	{
		return $this->posters(TOPICS_TABLE, 'topic_poster', 'topic_id', $topic_ids);
	}

	/**
	 * Authors of some posts.
	 *
	 * @param array $post_ids
	 * @return array
	 */
	public function post_posters(array $post_ids)
	{
		return $this->posters(POSTS_TABLE, 'poster_id', 'post_id', $post_ids);
	}

	/**
	 * Distinct authors of some rows.
	 *
	 * @param string	$table
	 * @param string	$poster_column
	 * @param string	$id_column
	 * @param array		$ids
	 * @return array
	 */
	protected function posters($table, $poster_column, $id_column, array $ids)
	{
		$ids = array_filter(array_map('intval', $ids));

		if (!$ids)
		{
			return array();
		}

		$sql = 'SELECT DISTINCT ' . $poster_column . ' AS poster_id
			FROM ' . $table . '
			WHERE ' . $this->db->sql_in_set($id_column, array_values(array_unique($ids)));
		$result = $this->db->sql_query($sql);
		$posters = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'poster_id'));
		$this->db->sql_freeresult($result);

		return $posters;
	}

	/**
	 * Counts a reaction received or withdrawn, then checks the level of the member.
	 *
	 * @param int $user_id
	 * @param int $delta 1 or -1
	 * @return void
	 */
	public function reacted($user_id, $delta)
	{
		$sql = 'UPDATE ' . USERS_TABLE . '
			SET ' . self::REACTIONS . ' = ' . self::REACTIONS . (($delta > 0) ? ' + 1' : ' - 1') . '
			WHERE user_id = ' . (int) $user_id .
				(($delta > 0) ? '' : ' AND ' . self::REACTIONS . ' > 0');
		$this->db->sql_query($sql);

		$this->check(array((int) $user_id));
	}

	/**
	 * Stores the level of some members and tells those who reached a higher one. Nobody is told before the first
	 * recount of all members is over, so that the installation does not notify everybody,
	 * nor while levels are off.
	 *
	 * @param array $user_ids
	 * @return void
	 */
	public function check(array $user_ids)
	{
		if (!$user_ids)
		{
			return;
		}

		$sql = 'SELECT user_id, user_posts, user_regdate, ' . self::TOPICS . ', ' . self::REACTIONS . ', ' . self::LEVEL . '
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('user_id', array_map('intval', $user_ids)) . '
				AND ' . $this->db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER));
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		$ready = !empty($this->config[rules::CONFIG_PREFIX . 'ready']) && features::levels($this->config);

		foreach ($rows as $row)
		{
			$points = $this->rules->points($this->rules->counters($row));
			$level = $this->rules->level($points);
			$known = (int) $row[self::LEVEL];

			if ($level['rank'] === $known)
			{
				continue;
			}

			$sql = 'UPDATE ' . USERS_TABLE . '
				SET ' . self::LEVEL . ' = ' . (int) $level['rank'] . '
				WHERE user_id = ' . (int) $row['user_id'];
			$this->db->sql_query($sql);

			if ($ready && $known >= 0 && $level['rank'] > $known)
			{
				$this->notifications->add_notifications(ext::NOTIFICATION_TYPE, array(
					'user_id'	=> (int) $row['user_id'],
					'level'		=> $level['key'],
					'rank'		=> (int) $level['rank'],
					'points'	=> (int) $points,
				));
			}
		}
	}

	/**
	 * Recounts the topics started and the reactions received by the next members, then checks their level.
	 *
	 * @param int $from Last member recounted by the previous run
	 * @return int Last member recounted, 0 once every member was recounted
	 */
	public function resync($from)
	{
		$sql = 'SELECT user_id
			FROM ' . USERS_TABLE . '
			WHERE user_id > ' . (int) $from . '
				AND ' . $this->db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER)) . '
			ORDER BY user_id ASC';
		$result = $this->db->sql_query_limit($sql, self::BATCH);
		$user_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'user_id'));
		$this->db->sql_freeresult($result);

		if (!$user_ids)
		{
			return 0;
		}

		$this->refresh($user_ids);

		return (count($user_ids) < self::BATCH) ? 0 : end($user_ids);
	}
}
