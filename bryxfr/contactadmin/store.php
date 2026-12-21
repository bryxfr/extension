<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\contactadmin;

/**
 * Log of the contact requests.
 */
class store
{
	/** Statuses of a request: open, answered, closed. */
	public const STATUSES = array(
		0	=> 'OPEN',
		1	=> 'ANSWERED',
		2	=> 'CLOSED',
	);

	/** Longest note of the team, in characters. */
	public const NOTE_MAX = 3000;

	/** Longest link to the answer, in characters. */
	public const URL_MAX = 255;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param string							$table_prefix
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db, $table_prefix)
	{
		$this->db = $db;
		$this->table = $table_prefix . 'bryxfr_contactadmin_requests';
	}

	/**
	 * Logs a request.
	 *
	 * @param array $request Columns of the request
	 * @return int Request id
	 */
	public function add(array $request)
	{
		$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', $request);
		$this->db->sql_query($sql);

		return (int) $this->db->sql_nextid();
	}

	/**
	 * Notes how a request was delivered.
	 *
	 * @param int		$request_id
	 * @param string	$delivery	email, pm, topic or an empty string when it could not be delivered
	 * @param int		$topic_id	Topic posted for the request
	 * @return void
	 */
	public function set_delivery($request_id, $delivery, $topic_id = 0)
	{
		$sql = 'UPDATE ' . $this->table . ' SET ' . $this->db->sql_build_array('UPDATE', array(
			'delivery'	=> (string) $delivery,
			'delivered'	=> $delivery !== '',
			'topic_id'	=> (int) $topic_id,
		)) . '
			WHERE request_id = ' . (int) $request_id;
		$this->db->sql_query($sql);
	}

	/**
	 * Follow-up of a request by the team.
	 *
	 * @param int		$request_id
	 * @param int		$status
	 * @param string	$note
	 * @param string	$url		Checked link to the answer, or an empty string
	 * @param int		$user_id	Member of the team
	 * @return void
	 */
	public function update($request_id, $status, $note, $url, $user_id)
	{
		$sql = 'UPDATE ' . $this->table . ' SET ' . $this->db->sql_build_array('UPDATE', array(
			'request_status'	=> (int) $status,
			'request_note'		=> (string) $note,
			'response_url'		=> (string) $url,
			'handled_by'		=> (int) $user_id,
			'handled_time'		=> time(),
		)) . '
			WHERE request_id = ' . (int) $request_id;
		$this->db->sql_query($sql);
	}

	/**
	 * One request.
	 *
	 * @param int $request_id
	 * @return array|false
	 */
	public function get($request_id)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE request_id = ' . (int) $request_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row;
	}

	/**
	 * Number of requests of each status, and of all of them under -1.
	 *
	 * @return array
	 */
	public function counts()
	{
		$counts = array_fill_keys(array_keys(self::STATUSES), 0);

		$sql = 'SELECT request_status, COUNT(request_id) AS total
			FROM ' . $this->table . '
			GROUP BY request_status';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$counts[(int) $row['request_status']] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		$counts[-1] = array_sum($counts);

		return $counts;
	}

	/**
	 * Status given in a request, or -1 for all of them.
	 *
	 * @param int $status
	 * @return int
	 */
	public static function status($status)
	{
		return isset(self::STATUSES[(int) $status]) ? (int) $status : -1;
	}

	/**
	 * Link to the answer: an http(s) address without credentials or a path of the board (/...), otherwise an empty
	 * string.
	 *
	 * @param string $url
	 * @return string
	 */
	public static function valid_url($url)
	{
		$url = trim($url);

		if ($url === '' || strlen($url) > self::URL_MAX || preg_match('/[\x00-\x20\x7f\\\\]/', $url))
		{
			return '';
		}

		if ($url[0] === '/')
		{
			return (strpos($url, '//') === 0) ? '' : $url;
		}

		$parts = parse_url($url);

		return (filter_var($url, FILTER_VALIDATE_URL) !== false && is_array($parts) && isset($parts['scheme'])
			&& in_array(strtolower($parts['scheme']), array('http', 'https'), true) && !isset($parts['user']) && !isset($parts['pass'])) ? $url : '';
	}

	/**
	 * Requests sent from an address, or by a member, since a time.
	 *
	 * @param string	$ip
	 * @param int		$user_id	Member id, ANONYMOUS for a guest
	 * @param int		$since
	 * @return int
	 */
	public function count_recent($ip, $user_id, $since)
	{
		$sender = ($user_id != ANONYMOUS) ? '(sender_ip = \'' . $this->db->sql_escape($ip) . '\' OR user_id = ' . (int) $user_id . ')' : 'sender_ip = \'' . $this->db->sql_escape($ip) . '\'';

		$sql = 'SELECT COUNT(request_id) AS total
			FROM ' . $this->table . '
			WHERE ' . $sender . '
				AND request_time >= ' . (int) $since;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	/**
	 * Page of requests, newest first.
	 *
	 * @param int $status	Status, or -1 for all of them
	 * @param int $start
	 * @param int $limit
	 * @return array
	 */
	public function page($status, $start, $limit)
	{
		$sql = 'SELECT *
			FROM ' . $this->table .
			(($status >= 0) ? ' WHERE request_status = ' . (int) $status : '') . '
			ORDER BY request_time DESC, request_id DESC';
		$result = $this->db->sql_query_limit($sql, $limit, $start);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Deletes requests.
	 *
	 * @param array $request_ids
	 * @return int Number deleted
	 */
	public function delete(array $request_ids)
	{
		if (!$request_ids)
		{
			return 0;
		}

		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('request_id', array_map('intval', $request_ids));
		$this->db->sql_query($sql);

		return (int) $this->db->sql_affectedrows();
	}

	/**
	 * Deletes the requests older than a time.
	 *
	 * @param int $before
	 * @return int Number deleted
	 */
	public function purge($before)
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE request_time < ' . (int) $before;
		$this->db->sql_query($sql);

		return (int) $this->db->sql_affectedrows();
	}
}
