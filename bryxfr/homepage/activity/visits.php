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

/**
 * Visits of the members, bots and guests, kept by the extension for the whole period.
 *
 * phpBB deletes the session of a guest when it expires: the extension keeps its own row per visitor so that guests
 * are counted over the whole period. A guest is only known by a short anonymous key, taken from the address and the
 * browser with a salt drawn again every day: neither the address nor the browser is stored, and the key of the
 * previous day cannot be found again once its salt is replaced.
 */
class visits
{
	/** Least time between two writes of the visit of the same visitor, in seconds. */
	public const REFRESH = 900;

	/** Hexadecimal characters kept in the key of a guest. */
	public const GUEST_KEY = 8;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\request\request_interface		$request
	 * @param \phpbb\user							$user
	 * @param string								$table	Table of the visits
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\request\request_interface $request, \phpbb\user $user, $table)
	{
		$this->config = $config;
		$this->db = $db;
		$this->request = $request;
		$this->user = $user;
		$this->table = $table;
	}

	/**
	 * Notes the visit of the current user. Requests that are not a navigation (scripts, prefetches) are left out.
	 *
	 * @param int $period Length of the period, in seconds
	 * @return void
	 */
	public function record($period)
	{
		$mode = strtolower($this->request->server('HTTP_SEC_FETCH_MODE', ''));
		$purpose = strtolower($this->request->server('HTTP_SEC_PURPOSE', $this->request->server('HTTP_PURPOSE', '')));

		if (($mode !== '' && $mode !== 'navigate' && $mode !== 'nested-navigate') || strpos($purpose, 'prefetch') !== false)
		{
			return;
		}

		$now = time();
		$salt = $this->salt($now, $period);
		$user_id = (int) $this->user->data['user_id'];

		if ($user_id === ANONYMOUS)
		{
			if ((string) $this->user->ip === '')
			{
				return;
			}

			$key = self::guest_key((string) $this->user->ip, (string) $this->user->browser, $salt);
			$user_id = 0;
			$hidden = 0;
		}
		else
		{
			$key = 'u' . $user_id;
			$hidden = (empty($this->user->data['is_bot']) && empty($this->user->data['session_viewonline'])) ? 1 : 0;
		}

		$this->write($key, $user_id, $hidden, $now);
	}

	/**
	 * Anonymous key of a guest.
	 *
	 * @param string $ip
	 * @param string $browser
	 * @param string $salt
	 * @return string "g" and the first characters of the salted hash of the address and the browser
	 */
	public static function guest_key($ip, $browser, $salt)
	{
		return 'g' . substr(hash_hmac('sha256', $ip . "\n" . $browser, $salt), 0, self::GUEST_KEY);
	}

	/**
	 * Members and bots seen since a time. The time of a visit is only written again after REFRESH seconds: members who
	 * are known to have come since then keep their note a little longer, as it tells whether they were hidden.
	 *
	 * @param int	$since
	 * @param array	$seen	Ids of the members whose last visit is in the period
	 * @return array Keyed by user id: whether the visit was hidden
	 */
	public function members($since, array $seen = array())
	{
		$members = array();
		$seen = array_fill_keys($seen, true);

		$sql = 'SELECT user_id, visit_hidden, visit_time
			FROM ' . $this->table . '
			WHERE visit_time >= ' . ((int) $since - self::REFRESH) . '
				AND user_id > 0';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			if ((int) $row['visit_time'] >= $since || isset($seen[(int) $row['user_id']]))
			{
				$members[(int) $row['user_id']] = (bool) $row['visit_hidden'];
			}
		}
		$this->db->sql_freeresult($result);

		return $members;
	}

	/**
	 * Guests seen since a time: one per key, so one per visitor and per day.
	 *
	 * @param int $since
	 * @return int
	 */
	public function guests($since)
	{
		$sql = 'SELECT COUNT(visit_key) AS guests
			FROM ' . $this->table . '
			WHERE visit_time >= ' . (int) $since . '
				AND user_id = 0';
		$result = $this->db->sql_query($sql);
		$guests = (int) $this->db->sql_fetchfield('guests');
		$this->db->sql_freeresult($result);

		return $guests;
	}

	/**
	 * Writes a visit: a new row, or the time of a known row once REFRESH seconds have passed or when its visibility
	 * changed.
	 *
	 * @param string	$key
	 * @param int		$user_id
	 * @param int		$hidden
	 * @param int		$now
	 * @return void
	 */
	protected function write($key, $user_id, $hidden, $now)
	{
		$where = "visit_key = '" . $this->db->sql_escape($key) . "'";

		$sql = 'SELECT visit_time, visit_hidden
			FROM ' . $this->table . '
			WHERE ' . $where;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row)
		{
			// Two pages opened at the same time: the second insert fails on the key without disturbing the page.
			$this->db->sql_return_on_error(true);
			$this->db->sql_query('INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', array(
				'visit_key'		=> $key,
				'user_id'		=> $user_id,
				'visit_hidden'	=> $hidden,
				'visit_time'	=> $now,
			)));
			$this->db->sql_return_on_error(false);

			return;
		}

		if ((int) $row['visit_time'] <= $now - self::REFRESH || (int) $row['visit_hidden'] !== $hidden)
		{
			$sql = 'UPDATE ' . $this->table . '
				SET ' . $this->db->sql_build_array('UPDATE', array(
					'visit_time'	=> $now,
					'visit_hidden'	=> $hidden,
				)) . '
				WHERE ' . $where;
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Salt of the day (UTC). The first visit of another day draws a new salt, which replaces the old one, and removes
	 * the visits older than the period.
	 *
	 * @param int $now
	 * @param int $period
	 * @return string
	 */
	protected function salt($now, $period)
	{
		$day = gmdate('Ymd', $now);
		$current = (string) $this->config[counter::CONFIG_PREFIX . 'salt_day'];

		if ($current !== $day || (string) $this->config[counter::CONFIG_PREFIX . 'salt'] === '')
		{
			// Only one page wins when two of them change the day at the same time.
			if ($this->config->set_atomic(counter::CONFIG_PREFIX . 'salt_day', $current, $day, false))
			{
				$this->config->set(counter::CONFIG_PREFIX . 'salt', bin2hex(random_bytes(16)), false);
				$this->prune($now - $period - self::REFRESH);
			}
		}

		return (string) $this->config[counter::CONFIG_PREFIX . 'salt'];
	}

	/**
	 * Removes the visits older than a time.
	 *
	 * @param int $before
	 * @return void
	 */
	public function prune($before)
	{
		$this->db->sql_query('DELETE FROM ' . $this->table . ' WHERE visit_time < ' . (int) $before);
	}
}
