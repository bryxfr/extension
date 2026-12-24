<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\activity;

use bryxfr\homepage\settings;

/**
 * Activity of the board over the configured period, refreshed by a cron task and kept in the cache.
 *
 * Posts and topics are counted by date, among the topics whose last post is in the period: phpBB keeps them in an
 * index. Their ids cannot stand for their dates, as a topic moved, copied or split takes a new id with its old date.
 *
 * Each refresh notes its total in a history, the highest per hour and per period length. The record of a period
 * length is the highest total of the last six weeks: going back to a period used before finds its record again.
 */
class counter
{
	/** Prefix of the configuration keys, kept from the former Activity Overview extension. */
	public const CONFIG_PREFIX = 'bryxfr_activity24hours_';

	/** Cache entry of the activity. */
	public const CACHE_KEY = '_bryxfr_homepage_activity';

	/** Shortest and longest time between two refreshes of the activity, in seconds. */
	public const TTL_MIN = 300;
	public const TTL_MAX = 3600;

	/** Format of the cached activity: an entry kept in another format is built again. */
	public const DATA_FORMAT = 4;

	/** Time kept in the history of the totals, in seconds (six weeks). */
	public const HISTORY_KEEP = 3628800;

	/** Length of one slot of the history, in seconds. */
	public const HISTORY_SLOT = 3600;

	/** Length of one unit of the period, in seconds. */
	public const UNITS = array(
		'hours'	=> 3600,
		'days'	=> 86400,
		'weeks'	=> 604800,
	);

	/** Longest period, in seconds (31 days). */
	public const MAX_PERIOD = 2678400;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var settings */
	protected $settings;

	/** @var visits */
	protected $visits;

	/** @var string */
	protected $history;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param settings								$settings
	 * @param visits								$visits
	 * @param string								$history	Table of the history of the totals
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, settings $settings, visits $visits, $history)
	{
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
		$this->settings = $settings;
		$this->visits = $visits;
		$this->history = $history;
	}

	/**
	 * Whether the activity is followed: its data is in place and its block is enabled.
	 *
	 * @return bool
	 */
	public function active()
	{
		return !empty($this->config[settings::ACTIVITY_READY]) && $this->settings->get()['blocks']['activity']['enabled'];
	}

	/**
	 * Configured period, bounded to one hour and 31 days.
	 *
	 * @return array Value and unit as configured, and the length in seconds
	 */
	public function period()
	{
		$unit = (string) $this->config[self::CONFIG_PREFIX . 'unit'];
		$unit = isset(self::UNITS[$unit]) ? $unit : 'hours';
		$value = min(max(1, (int) $this->config[self::CONFIG_PREFIX . 'period']), self::max_period($unit));

		return array(
			'value'		=> $value,
			'unit'		=> $unit,
			'seconds'	=> $value * self::UNITS[$unit],
		);
	}

	/**
	 * Longest period in a unit, within 31 days.
	 *
	 * @param string $unit Key of UNITS
	 * @return int
	 */
	public static function max_period($unit)
	{
		return (int) (self::MAX_PERIOD / self::UNITS[$unit]);
	}

	/**
	 * Time between two refreshes: five minutes for a day, longer for a long period, one hour at most.
	 *
	 * @param int $period Length of the period, in seconds
	 * @return int
	 */
	public static function ttl($period)
	{
		return max(self::TTL_MIN, min(self::TTL_MAX, (int) ($period / 288)));
	}

	/**
	 * Activity of the period, from the cache. It is only built here when the cron task has not done it yet.
	 *
	 * @return array users (id, name, colour, hidden, unsure, bot), guests, posts, topics, members, record (count,
	 *               time), period and time
	 */
	public function get()
	{
		$data = $this->cache->get(self::CACHE_KEY);

		return $this->valid($data) ? $data : $this->refresh();
	}

	/**
	 * Whether the cron task has to refresh the activity: followed, and missing or as old as the time
	 * between two refreshes.
	 *
	 * @return bool
	 */
	public function due()
	{
		if (!$this->active())
		{
			return false;
		}

		$data = $this->cache->get(self::CACHE_KEY);

		return !$this->valid($data) || $data['time'] <= time() - self::ttl($data['period']);
	}

	/**
	 * Builds the activity and keeps it in the cache twice the time between two refreshes: the cron task replaces it
	 * before; without the cron task, it expires and the board index builds it again.
	 *
	 * @return array
	 */
	public function refresh()
	{
		$period = $this->period()['seconds'];
		$data = $this->build($period);
		$this->cache->put(self::CACHE_KEY, $data, 2 * self::ttl($period));

		return $data;
	}

	/**
	 * Notes the visit of the current user, when the activity is followed.
	 *
	 * @return void
	 */
	public function record_visit()
	{
		if ($this->active())
		{
			$this->visits->record($this->period()['seconds']);
		}
	}

	/**
	 * Whether a cached activity can be shown: current format and configured period.
	 *
	 * @param mixed $data
	 * @return bool
	 */
	protected function valid($data)
	{
		return is_array($data) && isset($data['format'], $data['period'], $data['time']) && $data['format'] === self::DATA_FORMAT && $data['period'] === $this->period()['seconds'];
	}

	/**
	 * Reads the activity of the period from the database and updates the record.
	 *
	 * @param int $period Length of the period, in seconds
	 * @return array
	 */
	protected function build($period)
	{
		$now = time();
		$since = $now - $period;

		$data = array(
			'format'	=> self::DATA_FORMAT,
			'users'		=> $this->active_users($since),
			'guests'	=> $this->visits->guests($since),
			'period'	=> $period,
			'time'		=> $now,
		);

		$data += $this->new_content($since);

		$this->remember(count($data['users']) + $data['guests'], $period, $now);
		$data['record'] = $this->best($period, $now);

		return $data;
	}

	/**
	 * Members and bots seen during the period: their last visit, a visit noted by the extension, or a session still
	 * open.
	 *
	 * @param int $since
	 * @return array Keyed by user id: id, name, clean name, colour, whether the member is hidden, whether this is not
	 *               known and whether it is a bot; members first, then bots, each sorted by name
	 */
	protected function active_users($since)
	{
		$rows = $shown = array();
		$user_types = array(USER_NORMAL, USER_FOUNDER, USER_IGNORE);

		$sql = 'SELECT user_id, user_type, username, username_clean, user_colour, user_allow_viewonline
			FROM ' . USERS_TABLE . '
			WHERE user_lastvisit >= ' . (int) $since . '
				AND ' . $this->db->sql_in_set('user_type', $user_types);
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[(int) $row['user_id']] = $row;
			$shown[(int) $row['user_id']] = null;
		}
		$this->db->sql_freeresult($result);

		// The last visit does not tell whether the member was hidden, as before the block is enabled: a noted visit does.
		foreach ($this->visits->members($since, array_keys($rows)) as $user_id => $hidden)
		{
			$shown[$user_id] = !$hidden;
		}

		$sql = 'SELECT u.user_id, u.user_type, u.username, u.username_clean, u.user_colour, u.user_allow_viewonline, MAX(s.session_viewonline) AS viewonline
			FROM ' . SESSIONS_TABLE . ' s, ' . USERS_TABLE . ' u
			WHERE s.session_time >= ' . (int) $since . '
				AND s.session_user_id <> ' . ANONYMOUS . '
				AND u.user_id = s.session_user_id
				AND ' . $this->db->sql_in_set('u.user_type', $user_types) . '
			GROUP BY u.user_id, u.user_type, u.username, u.username_clean, u.user_colour, u.user_allow_viewonline';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$user_id = (int) $row['user_id'];
			$rows[$user_id] = $row;
			$shown[$user_id] = !empty($shown[$user_id]) || (bool) $row['viewonline'];
		}
		$this->db->sql_freeresult($result);

		$missing = array_keys(array_diff_key($shown, $rows));
		if ($missing)
		{
			$sql = 'SELECT user_id, user_type, username, username_clean, user_colour, user_allow_viewonline
				FROM ' . USERS_TABLE . '
				WHERE ' . $this->db->sql_in_set('user_id', $missing) . '
					AND ' . $this->db->sql_in_set('user_type', $user_types);
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$rows[(int) $row['user_id']] = $row;
			}
			$this->db->sql_freeresult($result);
		}

		$users = array();
		foreach ($rows as $user_id => $row)
		{
			$users[$user_id] = $this->user_entry($row, $shown[$user_id]);
		}

		uasort($users, function ($a, $b) {
			return ($a['bot'] !== $b['bot']) ? ($a['bot'] ? 1 : -1) : strcmp($a['clean'], $b['clean']);
		});

		return $users;
	}

	/**
	 * Entry of an active member or bot. A bot is never hidden.
	 *
	 * @param array		$row			User row
	 * @param bool|null	$session_shown	Whether the session of the member is shown in Who is online, null when not known
	 * @return array
	 */
	protected function user_entry(array $row, $session_shown)
	{
		$bot = (int) $row['user_type'] === USER_IGNORE;
		$hidden = !$bot && (!$row['user_allow_viewonline'] || $session_shown === false);

		return array(
			'id'		=> (int) $row['user_id'],
			'name'		=> $row['username'],
			'clean'		=> $row['username_clean'],
			'colour'	=> $row['user_colour'],
			'hidden'	=> $hidden,
			'unsure'	=> !$bot && !$hidden && $session_shown === null,
			'bot'		=> $bot,
		);
	}

	/**
	 * Posts, topics and members created since a time.
	 *
	 * @param int $since
	 * @return array Number of posts, topics and members
	 */
	protected function new_content($since)
	{
		return array(
			'posts'		=> $this->total('SELECT COUNT(p.post_id) AS total
				FROM ' . TOPICS_TABLE . ' t, ' . POSTS_TABLE . ' p
				WHERE t.topic_last_post_time >= ' . (int) $since . '
					AND p.topic_id = t.topic_id
					AND p.post_time >= ' . (int) $since . '
					AND p.post_visibility = ' . ITEM_APPROVED),
			'topics'	=> $this->total('SELECT COUNT(topic_id) AS total
				FROM ' . TOPICS_TABLE . '
				WHERE topic_last_post_time >= ' . (int) $since . '
					AND topic_time >= ' . (int) $since . '
					AND topic_visibility = ' . ITEM_APPROVED . '
					AND topic_moved_id = 0'),
			'members'	=> $this->total('SELECT COUNT(user_id) AS total
				FROM ' . USERS_TABLE . '
				WHERE user_regdate >= ' . (int) $since . '
					AND ' . $this->db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER))),
		);
	}

	/**
	 * Result of a query that counts rows.
	 *
	 * @param string $sql Query with a "total" column
	 * @return int
	 */
	protected function total($sql)
	{
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	/**
	 * Notes a total in the history: the highest of its hour, for its period length.
	 *
	 * @param int $total	Members, bots and guests active now
	 * @param int $period	Length of the period, in seconds
	 * @param int $now
	 * @return void
	 */
	protected function remember($total, $period, $now)
	{
		$slot = $now - $now % self::HISTORY_SLOT;
		$where = 'history_span = ' . (int) $period . '
				AND history_slot = ' . (int) $slot;

		$sql = 'SELECT history_total
			FROM ' . $this->history . '
			WHERE ' . $where;
		$result = $this->db->sql_query($sql);
		$best = $this->db->sql_fetchfield('history_total');
		$this->db->sql_freeresult($result);

		if ($best === false)
		{
			// Two refreshes at the same time: the second insert fails on the key without disturbing the page.
			$this->db->sql_return_on_error(true);
			$this->db->sql_query('INSERT INTO ' . $this->history . ' ' . $this->db->sql_build_array('INSERT', array(
				'history_span'	=> (int) $period,
				'history_slot'	=> (int) $slot,
				'history_total'	=> (int) $total,
				'history_time'	=> (int) $now,
			)));
			$this->db->sql_return_on_error(false);
		}
		else if ($total > (int) $best)
		{
			$sql = 'UPDATE ' . $this->history . '
				SET ' . $this->db->sql_build_array('UPDATE', array(
					'history_total'	=> (int) $total,
					'history_time'	=> (int) $now,
				)) . '
				WHERE ' . $where;
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Record of a period length: highest total of the last six weeks, the latest one on a tie. Older totals are
	 * removed.
	 *
	 * @param int $period	Length of the period, in seconds
	 * @param int $now
	 * @return array count and time of the record
	 */
	protected function best($period, $now)
	{
		$this->db->sql_query('DELETE FROM ' . $this->history . '
			WHERE history_slot < ' . (int) ($now - self::HISTORY_KEEP));

		$sql = 'SELECT history_total, history_time
			FROM ' . $this->history . '
			WHERE history_span = ' . (int) $period . '
			ORDER BY history_total DESC, history_time DESC';
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return array(
			'count'	=> $row ? (int) $row['history_total'] : 0,
			'time'	=> $row ? (int) $row['history_time'] : 0,
		);
	}
}
