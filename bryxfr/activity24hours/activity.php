<?php
/**
 *
 * Activity Overview. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\activity24hours;

/**
 * Activity of the board over the configured period, kept in the cache for a few minutes.
 *
 * Posts, topics and members are counted between two id markers found on the primary key, so that no query scans
 * a whole table. A marker is the first id created at or after a given time: ids grow with time on a board, which
 * is what the search relies on.
 */
class activity
{
	/** Prefix of the configuration keys. */
	public const CONFIG_PREFIX = 'bryxfr_activity24hours_';

	/** Cache entry of the activity. */
	public const CACHE_KEY = '_bryxfr_activity24hours';

	/** Lifetime of the cache entry, in seconds. */
	public const CACHE_TTL = 300;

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

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db)
	{
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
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
		$value = max(1, (int) $this->config[self::CONFIG_PREFIX . 'period']);
		$seconds = min($value * self::UNITS[$unit], self::MAX_PERIOD);

		return array(
			'value'		=> (int) ($seconds / self::UNITS[$unit]),
			'unit'		=> $unit,
			'seconds'	=> $seconds,
		);
	}

	/**
	 * Activity of the period, from the cache when it is recent.
	 *
	 * @return array users (id, name, colour, hidden), guests, posts, topics, members, previous (posts, topics,
	 *               members), record (count, time), period and time
	 */
	public function get()
	{
		$period = $this->period();
		$data = $this->cache->get(self::CACHE_KEY);

		if ($data === false || $data['period'] !== $period['seconds'])
		{
			$data = $this->build($period['seconds']);
			$this->cache->put(self::CACHE_KEY, $data, self::CACHE_TTL);
		}

		return $data;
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
		$before = $since - $period;

		$users = $this->active_users($since);
		$guests = $this->active_guests($since);

		$markers = array();
		foreach ($this->counted_tables() as $name => $table)
		{
			$markers[$name] = array(
				'before'	=> $this->first_id_since($table, $before),
				'since'		=> $this->first_id_since($table, $since),
			);
		}

		$current = $previous = array();
		foreach ($this->counted_tables() as $name => $table)
		{
			$current[$name] = $this->count_between($table, $markers[$name]['since']);
			$previous[$name] = $this->count_between($table, $markers[$name]['before'], $markers[$name]['since']);
		}

		return array_merge($current, array(
			'users'		=> $users,
			'guests'	=> $guests,
			'previous'	=> $previous,
			'record'	=> $this->update_record(count($users) + $guests, $period, $now),
			'period'	=> $period,
			'time'		=> $now,
		));
	}

	/**
	 * Members (bots excluded) seen during the period: their last visit, or a session still open.
	 *
	 * @param int $since
	 * @return array Keyed by user id: id, name, clean name, colour and whether the member is hidden
	 */
	protected function active_users($since)
	{
		$users = array();

		$sql = 'SELECT user_id, username, username_clean, user_colour, user_allow_viewonline
			FROM ' . USERS_TABLE . '
			WHERE user_lastvisit >= ' . (int) $since . '
				AND ' . $this->db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER));
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$users[(int) $row['user_id']] = $this->user_entry($row, true);
		}
		$this->db->sql_freeresult($result);

		$sql = 'SELECT u.user_id, u.username, u.username_clean, u.user_colour, u.user_allow_viewonline, MAX(s.session_viewonline) AS viewonline
			FROM ' . SESSIONS_TABLE . ' s, ' . USERS_TABLE . ' u
			WHERE s.session_time >= ' . (int) $since . '
				AND s.session_user_id <> ' . ANONYMOUS . '
				AND u.user_id = s.session_user_id
				AND ' . $this->db->sql_in_set('u.user_type', array(USER_NORMAL, USER_FOUNDER)) . '
			GROUP BY u.user_id, u.username, u.username_clean, u.user_colour, u.user_allow_viewonline';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$user_id = (int) $row['user_id'];
			$entry = $this->user_entry($row, (bool) $row['viewonline']);
			$users[$user_id] = isset($users[$user_id]) ? array_merge($entry, array('hidden' => $users[$user_id]['hidden'] && $entry['hidden'])) : $entry;
		}
		$this->db->sql_freeresult($result);

		uasort($users, function ($a, $b) {
			return strcmp($a['clean'], $b['clean']);
		});

		return $users;
	}

	/**
	 * Entry of an active member.
	 *
	 * @param array	$row			User row
	 * @param bool	$session_shown	Whether the session of the member is shown in Who is online
	 * @return array
	 */
	protected function user_entry(array $row, $session_shown)
	{
		return array(
			'id'		=> (int) $row['user_id'],
			'name'		=> $row['username'],
			'clean'		=> $row['username_clean'],
			'colour'	=> $row['user_colour'],
			'hidden'	=> !$row['user_allow_viewonline'] || !$session_shown,
		);
	}

	/**
	 * Guests with a session during the period, one per address. phpBB deletes guest sessions when they expire,
	 * so only guests whose session is still kept are counted.
	 *
	 * @param int $since
	 * @return int
	 */
	protected function active_guests($since)
	{
		$sql = 'SELECT COUNT(DISTINCT session_ip) AS guests
			FROM ' . SESSIONS_TABLE . '
			WHERE session_user_id = ' . ANONYMOUS . '
				AND session_time >= ' . (int) $since;
		$result = $this->db->sql_query($sql);
		$guests = (int) $this->db->sql_fetchfield('guests');
		$this->db->sql_freeresult($result);

		return $guests;
	}

	/**
	 * Tables counted for the period: id column, time column and the condition of a counted row.
	 *
	 * @return array
	 */
	protected function counted_tables()
	{
		return array(
			'posts'		=> array(POSTS_TABLE, 'post_id', 'post_time', 'post_visibility = ' . ITEM_APPROVED),
			'topics'	=> array(TOPICS_TABLE, 'topic_id', 'topic_time', 'topic_visibility = ' . ITEM_APPROVED . ' AND topic_moved_id = 0'),
			'members'	=> array(USERS_TABLE, 'user_id', 'user_regdate', $this->db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER))),
		);
	}

	/**
	 * First id of a table created at or after a time, found by a binary search on the primary key.
	 *
	 * @param array	$table	Table, id column, time column and condition
	 * @param int	$time
	 * @return int Id, or the next id after the last row when no row is that recent
	 */
	protected function first_id_since(array $table, $time)
	{
		list($name, $id_column, $time_column) = $table;

		$sql = 'SELECT MAX(' . $id_column . ') AS last_id
			FROM ' . $name;
		$result = $this->db->sql_query($sql);
		$high = (int) $this->db->sql_fetchfield('last_id') + 1;
		$this->db->sql_freeresult($result);

		$low = 0;
		while ($low < $high)
		{
			$middle = (int) (($low + $high) / 2);

			$sql = 'SELECT ' . $id_column . ' AS id, ' . $time_column . ' AS created
				FROM ' . $name . '
				WHERE ' . $id_column . ' >= ' . $middle . '
				ORDER BY ' . $id_column . ' ASC';
			$result = $this->db->sql_query_limit($sql, 1);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			if (!$row || (int) $row['created'] >= $time)
			{
				$high = $middle;
			}
			else
			{
				$low = (int) $row['id'] + 1;
			}
		}

		return $low;
	}

	/**
	 * Counted rows of a table between two ids.
	 *
	 * @param array		$table	Table, id column, time column and condition
	 * @param int		$from	First id
	 * @param int|null	$to		Id after the last one, null for no end
	 * @return int
	 */
	protected function count_between(array $table, $from, $to = null)
	{
		list($name, $id_column, , $condition) = $table;

		if ($to !== null && $to <= $from)
		{
			return 0;
		}

		$sql = 'SELECT COUNT(' . $id_column . ') AS total
			FROM ' . $name . '
			WHERE ' . $id_column . ' >= ' . (int) $from .
				($to !== null ? ' AND ' . $id_column . ' < ' . (int) $to : '') . '
				AND ' . $condition;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	/**
	 * Updates the record of users active over the period. A record kept for another period length starts again.
	 *
	 * @param int $total	Members and guests active now
	 * @param int $period	Length of the period, in seconds
	 * @param int $now
	 * @return array count and time of the record
	 */
	protected function update_record($total, $period, $now)
	{
		$same_period = (int) $this->config[self::CONFIG_PREFIX . 'record_period'] === $period;

		if (!$same_period || $total > (int) $this->config[self::CONFIG_PREFIX . 'record'])
		{
			$this->config->set(self::CONFIG_PREFIX . 'record', $total, false);
			$this->config->set(self::CONFIG_PREFIX . 'record_time', $now, false);
			$this->config->set(self::CONFIG_PREFIX . 'record_period', $period, false);
		}

		return array(
			'count'	=> (int) $this->config[self::CONFIG_PREFIX . 'record'],
			'time'	=> (int) $this->config[self::CONFIG_PREFIX . 'record_time'],
		);
	}
}
