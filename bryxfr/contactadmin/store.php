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
	 * @return void
	 */
	public function set_delivery($request_id, $delivery)
	{
		$sql = 'UPDATE ' . $this->table . ' SET ' . $this->db->sql_build_array('UPDATE', array(
			'delivery'	=> (string) $delivery,
			'delivered'	=> $delivery !== '',
		)) . '
			WHERE request_id = ' . (int) $request_id;
		$this->db->sql_query($sql);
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
	 * @param int $start
	 * @param int $limit
	 * @return array Requests and total count
	 */
	public function page($start, $limit)
	{
		$sql = 'SELECT COUNT(request_id) AS total
			FROM ' . $this->table;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		$sql = 'SELECT *
			FROM ' . $this->table . '
			ORDER BY request_time DESC, request_id DESC';
		$result = $this->db->sql_query_limit($sql, $limit, $start);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return array($rows, $total);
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
