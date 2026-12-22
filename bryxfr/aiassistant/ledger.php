<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant;

use bryxfr\aiassistant\api\models;
use bryxfr\aiassistant\api\reply;

/**
 * Requests made to the API and what they cost. No text is kept here.
 *
 * A request is written down with its highest possible cost before it is sent, then with its real cost: requests made at
 * the same time cannot exceed the monthly limit together, and one whose end is unknown counts in full.
 */
class ledger
{
	/** Days a request stays in the log */
	const KEEP_DAYS = 90;

	/** Outcome of a request waiting for its answer, or whose end is unknown */
	const PENDING = 'PENDING';

	/** Outcome of an answered request */
	const ANSWERED = 'ANSWERED';

	/** @var settings */
	protected $settings;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param settings							$settings
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param string							$table
	 */
	public function __construct(settings $settings, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, $table)
	{
		$this->settings = $settings;
		$this->config = $config;
		$this->db = $db;
		$this->table = $table;
	}

	/**
	 * Writes a request down before it is sent.
	 *
	 * @param string	$type		Use of the assistant
	 * @param int		$user_id	Member who asked, 0 for a scheduled one
	 * @param int		$estimate	Highest possible cost, in millionths of a dollar
	 * @return int Id of the request, 0 when the monthly limit leaves no room for it
	 */
	public function open($type, $user_id, $estimate)
	{
		$model = $this->settings->model();

		$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', array(
			'call_time'		=> time(),
			'call_type'		=> $type,
			'user_id'		=> (int) $user_id,
			'call_model'	=> $model['id'],
			'call_outcome'	=> self::PENDING,
			'call_cost'		=> (int) $estimate,
		));
		$this->db->sql_query($sql);
		$call_id = (int) $this->db->sql_nextid();

		if ($this->spent() > $this->limit())
		{
			$sql = 'DELETE FROM ' . $this->table . '
				WHERE call_id = ' . (int) $call_id;
			$this->db->sql_query($sql);

			return 0;
		}

		return $call_id;
	}

	/**
	 * Real cost of an answered request. The answers of one conversation, when a web search takes long, add up.
	 *
	 * @param int		$call_id
	 * @param reply[]	$replies
	 * @param string	$outcome
	 * @return void
	 */
	public function close($call_id, array $replies, $outcome)
	{
		$input = $output = $searches = 0;

		foreach ($replies as $reply)
		{
			$input += $reply->input_tokens();
			$output += $reply->output_tokens();
			$searches += $reply->searches();
		}

		$this->update($call_id, array(
			'call_outcome'	=> $outcome,
			'call_input'	=> $input,
			'call_output'	=> $output,
			'call_searches'	=> $searches,
			'call_cost'		=> models::cost($this->settings->model(), $input, $output, $searches),
		));
	}

	/**
	 * Request without an answer. It costs nothing, unless the API may have billed it.
	 *
	 * @param int		$call_id
	 * @param string	$outcome
	 * @param bool		$may_be_billed
	 * @return void
	 */
	public function fail($call_id, $outcome, $may_be_billed)
	{
		$values = array('call_outcome' => $outcome);

		if (!$may_be_billed)
		{
			$values['call_cost'] = 0;
		}

		$this->update($call_id, $values);
	}

	/**
	 * Monthly limit, in millionths of a dollar.
	 *
	 * @return int
	 */
	public function limit()
	{
		return (int) $this->settings->get('monthly_limit') * 1000000;
	}

	/**
	 * Cost of the requests of this month, in millionths of a dollar.
	 *
	 * @return int
	 */
	public function spent()
	{
		$sql = 'SELECT SUM(call_cost) AS spent
			FROM ' . $this->table . '
			WHERE call_time >= ' . (int) $this->month_start();
		$result = $this->db->sql_query($sql);
		$spent = (int) $this->db->sql_fetchfield('spent');
		$this->db->sql_freeresult($result);

		return $spent;
	}

	/**
	 * Requests, tokens and cost of this month by use.
	 *
	 * @return array
	 */
	public function summary()
	{
		$sql = 'SELECT call_type, COUNT(call_id) AS calls, SUM(call_input) AS input, SUM(call_output) AS output, SUM(call_cost) AS cost
			FROM ' . $this->table . '
			WHERE call_time >= ' . (int) $this->month_start() . '
			GROUP BY call_type
			ORDER BY call_type ASC';
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Latest requests, with the name of the members who asked.
	 *
	 * @param int $count
	 * @return array
	 */
	public function latest($count)
	{
		$sql = 'SELECT c.*, u.username, u.user_colour
			FROM ' . $this->table . ' c
			LEFT JOIN ' . USERS_TABLE . ' u
				ON (u.user_id = c.user_id)
			ORDER BY c.call_id DESC';
		$result = $this->db->sql_query_limit($sql, $count);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Deletes the old requests from the log.
	 *
	 * @return void
	 */
	public function prune()
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE call_time < ' . (int) (time() - self::KEEP_DAYS * 86400);
		$this->db->sql_query($sql);
	}

	/**
	 * Requests of a deleted member: they still count, without the member.
	 *
	 * @param int[] $user_ids
	 * @return void
	 */
	public function forget(array $user_ids)
	{
		$sql = 'UPDATE ' . $this->table . '
			SET user_id = 0
			WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
		$this->db->sql_query($sql);
	}

	/**
	 * Changes the line of a request.
	 *
	 * @param int	$call_id
	 * @param array	$values
	 * @return void
	 */
	protected function update($call_id, array $values)
	{
		$sql = 'UPDATE ' . $this->table . '
			SET ' . $this->db->sql_build_array('UPDATE', $values) . '
			WHERE call_id = ' . (int) $call_id;
		$this->db->sql_query($sql);
	}

	/**
	 * First second of the month, in the time zone of the board.
	 *
	 * @return int
	 */
	protected function month_start()
	{
		$start = new \DateTime('first day of this month midnight', new \DateTimeZone($this->config['board_timezone']));

		return $start->getTimestamp();
	}
}
