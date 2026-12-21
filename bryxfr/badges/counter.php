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

	/**
	 * Constructor
	 *
	 * @param rules								$rules
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\notification\manager		$notifications
	 */
	public function __construct(rules $rules, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\notification\manager $notifications)
	{
		$this->rules = $rules;
		$this->config = $config;
		$this->db = $db;
		$this->notifications = $notifications;
	}

	/**
	 * Counts a topic started by a member, then checks the level of the member.
	 *
	 * @param int	$user_id
	 * @param bool	$topic	Whether the post started a topic
	 * @return void
	 */
	public function posted($user_id, $topic)
	{
		if ($topic)
		{
			$sql = 'UPDATE ' . USERS_TABLE . '
				SET ' . self::TOPICS . ' = ' . self::TOPICS . ' + 1
				WHERE user_id = ' . (int) $user_id;
			$this->db->sql_query($sql);
		}

		$this->check(array((int) $user_id));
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
	 * recount of all members is over, so that the installation does not notify everybody.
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

		$ready = !empty($this->config[rules::CONFIG_PREFIX . 'ready']);

		foreach ($rows as $row)
		{
			$level = $this->rules->level($this->rules->points($this->rules->counters($row)));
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
				));
			}
		}
	}

	/**
	 * Recounts the topics started by the next members, then checks their level.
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

		$topics = array_fill_keys($user_ids, 0);
		$sql = 'SELECT topic_poster, COUNT(topic_id) AS total
			FROM ' . TOPICS_TABLE . '
			WHERE ' . $this->db->sql_in_set('topic_poster', $user_ids) . '
				AND topic_visibility = ' . ITEM_APPROVED . '
				AND topic_status <> ' . ITEM_MOVED . '
			GROUP BY topic_poster';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$topics[(int) $row['topic_poster']] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		$sql = 'SELECT user_id, ' . self::TOPICS . '
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
		$result = $this->db->sql_query($sql);
		$current = array();
		while ($row = $this->db->sql_fetchrow($result))
		{
			$current[(int) $row['user_id']] = (int) $row[self::TOPICS];
		}
		$this->db->sql_freeresult($result);

		foreach ($topics as $user_id => $total)
		{
			if (isset($current[$user_id]) && $current[$user_id] !== $total)
			{
				$sql = 'UPDATE ' . USERS_TABLE . '
					SET ' . self::TOPICS . ' = ' . (int) $total . '
					WHERE user_id = ' . (int) $user_id;
				$this->db->sql_query($sql);
			}
		}

		$this->check($user_ids);

		return (count($user_ids) < self::BATCH) ? 0 : end($user_ids);
	}
}
