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

/**
 * Topics the assistant writes on a schedule.
 */
class publications
{
	/** What happens to a new topic */
	const TO_APPROVE = 0;
	const AT_ONCE = 1;

	/** Longest time between two topics, in days */
	const MAX_DAYS = 365;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param string							$table
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db, $table)
	{
		$this->db = $db;
		$this->table = $table;
	}

	/**
	 * Every schedule, with the name of its forum.
	 *
	 * @return array
	 */
	public function all()
	{
		$sql = 'SELECT p.*, f.forum_name
			FROM ' . $this->table . ' p
			LEFT JOIN ' . FORUMS_TABLE . ' f
				ON (f.forum_id = p.forum_id)
			ORDER BY p.publication_id ASC';
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * A schedule.
	 *
	 * @param int $publication_id
	 * @return array|null
	 */
	public function get($publication_id)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE publication_id = ' . (int) $publication_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? $row : null;
	}

	/**
	 * Adds or changes a schedule.
	 *
	 * @param int	$publication_id	0 to add one
	 * @param array	$values			Columns
	 * @return void
	 */
	public function save($publication_id, array $values)
	{
		if ($publication_id)
		{
			$sql = 'UPDATE ' . $this->table . '
				SET ' . $this->db->sql_build_array('UPDATE', $values) . '
				WHERE publication_id = ' . (int) $publication_id;
		}
		else
		{
			$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', $values);
		}

		$this->db->sql_query($sql);
	}

	/**
	 * Deletes a schedule. Its topics stay.
	 *
	 * @param int $publication_id
	 * @return void
	 */
	public function delete($publication_id)
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE publication_id = ' . (int) $publication_id;
		$this->db->sql_query($sql);
	}

	/**
	 * Schedules whose time has come. Their next time is set at once: a failure never leads to a series of topics.
	 *
	 * @return array
	 */
	public function take_due()
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE publication_enabled = 1
				AND publication_next <= ' . time();
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);
		$due = array();

		foreach ($rows as $row)
		{
			$step = max(1, (int) $row['publication_days']) * 86400;
			$next = (int) $row['publication_next'] + $step;

			// After a long stop, the missed topics are not written: the schedule starts again from now.
			$next = $next > time() ? $next : time() + $step;

			$sql = 'UPDATE ' . $this->table . '
				SET publication_next = ' . (int) $next . '
				WHERE publication_id = ' . (int) $row['publication_id'] . '
					AND publication_next = ' . (int) $row['publication_next'];
			$this->db->sql_query($sql);

			if ($this->db->sql_affectedrows())
			{
				$due[] = $row;
			}
		}

		return $due;
	}

	/**
	 * When the next topic is due.
	 *
	 * @return int 0 when nothing is scheduled
	 */
	public function next_time()
	{
		$sql = 'SELECT MIN(publication_next) AS next_time
			FROM ' . $this->table . '
			WHERE publication_enabled = 1';
		$result = $this->db->sql_query($sql);
		$next_time = (int) $this->db->sql_fetchfield('next_time');
		$this->db->sql_freeresult($result);

		return $next_time;
	}

	/**
	 * Counts a topic: the next one takes the next theme.
	 *
	 * @param int $publication_id
	 * @return void
	 */
	public function count($publication_id)
	{
		$sql = 'UPDATE ' . $this->table . '
			SET publication_count = publication_count + 1
			WHERE publication_id = ' . (int) $publication_id;
		$this->db->sql_query($sql);
	}
}
