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
 * Queue of what the assistant has to write. A page of the board adds a job and never waits for it: the browser of the
 * member who asked runs it in the background, or else the scheduled task.
 */
class jobs
{
	/** States of a job */
	const WAITING = 0;
	const RUNNING = 1;
	const DONE = 2;
	const FAILED = 3;

	/** Uses of the assistant */
	const DISCUSSION = 'discussion';
	const QUESTION = 'question';
	const IMPROVEMENT = 'improvement';
	const PUBLICATION = 'publication';

	/** Jobs run at the same time */
	const MAX_RUNNING = 3;

	/** Seconds after which a running job is lost: its process ended without a word */
	const LOST_AFTER = 600;

	/** Seconds before each new attempt; no more attempt after the last one */
	const DELAYS = array(30, 300, 1800);

	/** Days a finished job is kept */
	const KEEP_DAYS = 30;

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
	 * Adds a job. A topic has one waiting job at most: a new message takes its place, the answer covers both (messages()).
	 *
	 * @param string	$type
	 * @param array		$values	Columns of the job: forum_id, topic_id, post_id, user_id, job_key, job_data
	 * @return int Id of the job
	 */
	public function add($type, array $values)
	{
		$values += array('forum_id' => 0, 'topic_id' => 0, 'post_id' => 0, 'user_id' => 0, 'job_key' => '', 'job_data' => '');

		if ($values['topic_id'])
		{
			$job = $this->first('topic_id = ' . (int) $values['topic_id'] . ' AND job_status = ' . self::WAITING);

			if ($job)
			{
				// The answer to a job whose process was lost may be published already
				$values['job_data'] = $job['job_error'] !== 'LOST' ? implode(',', self::messages($job)) : '';
				$this->update($job['job_id'], array('job_type' => $type, 'job_created' => time(), 'job_error' => '') + $values);

				return (int) $job['job_id'];
			}
		}

		$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', $values + array(
			'job_type'		=> $type,
			'job_status'	=> self::WAITING,
			'job_created'	=> time(),
			'job_next'		=> time(),
			'job_result'	=> '',
		));
		$this->db->sql_query($sql);

		return (int) $this->db->sql_nextid();
	}

	/**
	 * Messages that a job has to answer, the latest at the end: its own, and those of the jobs whose place it took.
	 *
	 * @param array $job
	 * @return int[] Empty when nobody called the assistant
	 */
	public static function messages(array $job)
	{
		if ($job['job_key'] !== '')
		{
			return array();
		}

		$post_ids = $job['job_data'] !== '' ? array_map('intval', explode(',', $job['job_data'])) : array();
		$post_ids[] = (int) $job['post_id'];

		return $post_ids;
	}

	/**
	 * A job.
	 *
	 * @param int $job_id
	 * @return array|null
	 */
	public function get($job_id)
	{
		return $this->first('job_id = ' . (int) $job_id);
	}

	/**
	 * Next job to run.
	 *
	 * @return array|null
	 */
	public function due()
	{
		return $this->first('job_status = ' . self::WAITING . ' AND job_next <= ' . time(), 'job_next ASC, job_id ASC');
	}

	/**
	 * Latest job of a topic.
	 *
	 * @param int $topic_id
	 * @return array|null
	 */
	public function of_topic($topic_id)
	{
		return $this->first('topic_id = ' . (int) $topic_id, 'job_id DESC');
	}

	/**
	 * Jobs of a use, the latest first.
	 *
	 * @param string	$type
	 * @param int		$count
	 * @return array
	 */
	public function of_type($type, $count)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . "
			WHERE job_type = '" . $this->db->sql_escape($type) . "'
			ORDER BY job_id DESC";
		$result = $this->db->sql_query_limit($sql, $count);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Takes a waiting job, so that nothing else runs it.
	 *
	 * @param array $job
	 * @return bool False when it is taken already, or when too many jobs are running
	 */
	public function claim(array $job)
	{
		$sql = 'UPDATE ' . $this->table . '
			SET job_status = ' . self::RUNNING . ', job_started = ' . time() . ', job_attempts = job_attempts + 1
			WHERE job_id = ' . (int) $job['job_id'] . '
				AND job_status = ' . self::WAITING;
		$this->db->sql_query($sql);

		if (!$this->db->sql_affectedrows())
		{
			return false;
		}

		// Counted once this one is taken: processes that start together all see each other.
		$sql = 'SELECT job_id, topic_id
			FROM ' . $this->table . '
			WHERE job_status = ' . self::RUNNING . '
				AND job_id <> ' . (int) $job['job_id'];
		$result = $this->db->sql_query($sql);
		$others = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		$same_topic = $job['topic_id'] && in_array((int) $job['topic_id'], array_map('intval', array_column($others, 'topic_id')), true);

		if (count($others) < self::MAX_RUNNING && !$same_topic)
		{
			return true;
		}

		$sql = 'UPDATE ' . $this->table . '
			SET job_status = ' . self::WAITING . ', job_attempts = job_attempts - 1, job_next = ' . (time() + 10) . '
			WHERE job_id = ' . (int) $job['job_id'];
		$this->db->sql_query($sql);

		return false;
	}

	/**
	 * Whether an answer written since covers the message of a job: the assistant read it with the rest of the topic.
	 *
	 * @param array $job
	 * @return bool
	 */
	public function is_covered(array $job)
	{
		if (!$job['topic_id'])
		{
			return false;
		}

		$answer = $this->first('topic_id = ' . (int) $job['topic_id'] . '
			AND job_status = ' . self::DONE . '
			AND job_started > ' . (int) $job['job_created'] . "
			AND job_result <> ''");

		return $answer !== null;
	}

	/**
	 * Ends a job.
	 *
	 * @param int		$job_id
	 * @param string	$result	Text or id of the post written
	 * @return void
	 */
	public function finish($job_id, $result = '')
	{
		$this->update($job_id, array(
			'job_status'	=> self::DONE,
			'job_finished'	=> time(),
			'job_result'	=> $result,
			'job_error'		=> '',
		));
	}

	/**
	 * Gives a job up.
	 *
	 * @param int		$job_id
	 * @param string	$error	End of a language key
	 * @return void
	 */
	public function fail($job_id, $error)
	{
		$this->update($job_id, array(
			'job_status'	=> self::FAILED,
			'job_finished'	=> time(),
			'job_error'		=> $error,
		));
	}

	/**
	 * Puts a job back in the queue after a failure, or gives it up after too many attempts.
	 *
	 * @param int		$job_id
	 * @param string	$error	End of a language key
	 * @param int		$wait	Seconds the API asks to wait
	 * @return void
	 */
	public function retry($job_id, $error, $wait = 0)
	{
		$job = $this->get($job_id);
		$attempts = (int) $job['job_attempts'];

		if (!isset(self::DELAYS[$attempts - 1]))
		{
			$this->fail($job_id, $error);

			return;
		}

		$this->update($job_id, array(
			'job_status'	=> self::WAITING,
			'job_next'		=> time() + max($wait, self::DELAYS[$attempts - 1]),
			'job_error'		=> $error,
		));
	}

	/**
	 * Puts back in the queue the jobs whose process was lost.
	 *
	 * @return void
	 */
	public function recover()
	{
		$sql = 'SELECT job_id
			FROM ' . $this->table . '
			WHERE job_status = ' . self::RUNNING . '
				AND job_started < ' . (time() - self::LOST_AFTER);
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		foreach ($rows as $row)
		{
			$this->retry((int) $row['job_id'], 'LOST');
		}
	}

	/**
	 * Gives up every waiting job, when the assistant is stopped.
	 *
	 * @return void
	 */
	public function cancel_waiting()
	{
		$sql = 'UPDATE ' . $this->table . '
			SET ' . $this->db->sql_build_array('UPDATE', array(
				'job_status'	=> self::FAILED,
				'job_finished'	=> time(),
				'job_error'		=> 'STOPPED',
			)) . '
			WHERE job_status = ' . self::WAITING;
		$this->db->sql_query($sql);
	}

	/**
	 * When the next waiting job can run, or when a running one counts as lost.
	 *
	 * @return int 0 when there is none
	 */
	public function next_time()
	{
		$sql = 'SELECT MIN(CASE WHEN job_status = ' . self::WAITING . ' THEN job_next ELSE job_started + ' . (self::LOST_AFTER + 1) . ' END) AS next_time
			FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('job_status', array(self::WAITING, self::RUNNING));
		$result = $this->db->sql_query($sql);
		$next_time = (int) $this->db->sql_fetchfield('next_time');
		$this->db->sql_freeresult($result);

		return $next_time;
	}

	/**
	 * Answers a member asked for during the last day.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public function asked_today($user_id)
	{
		$sql = 'SELECT COUNT(job_id) AS jobs
			FROM ' . $this->table . '
			WHERE user_id = ' . (int) $user_id . '
				AND job_created > ' . (time() - 86400) . '
				AND ' . $this->db->sql_in_set('job_type', array(self::DISCUSSION, self::QUESTION));
		$result = $this->db->sql_query($sql);
		$jobs = (int) $this->db->sql_fetchfield('jobs');
		$this->db->sql_freeresult($result);

		return $jobs;
	}

	/**
	 * Topics that already had a job, among some topics.
	 *
	 * @param int[] $topic_ids
	 * @return int[]
	 */
	public function known_topics(array $topic_ids)
	{
		$sql = 'SELECT DISTINCT topic_id
			FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('topic_id', $topic_ids);
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return array_map('intval', array_column($rows, 'topic_id'));
	}

	/**
	 * Deletes a job.
	 *
	 * @param int $job_id
	 * @return void
	 */
	public function delete($job_id)
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE job_id = ' . (int) $job_id;
		$this->db->sql_query($sql);
	}

	/**
	 * Deletes the jobs of deleted members.
	 *
	 * @param int[] $user_ids
	 * @return void
	 */
	public function forget(array $user_ids)
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('user_id', $user_ids) . '
				AND ' . $this->db->sql_in_set('job_type', array(self::DISCUSSION, self::QUESTION));
		$this->db->sql_query($sql);
	}

	/**
	 * Keeps a finished job with its new data, as long as if it had just finished.
	 *
	 * @param int		$job_id
	 * @param string	$data
	 * @return void
	 */
	public function keep($job_id, $data)
	{
		$this->update($job_id, array(
			'job_data'		=> $data,
			'job_finished'	=> time(),
		));
	}

	/**
	 * Deletes the jobs finished long ago.
	 *
	 * @return void
	 */
	public function prune()
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('job_status', array(self::DONE, self::FAILED)) . '
				AND job_finished < ' . (time() - self::KEEP_DAYS * 86400);
		$this->db->sql_query($sql);
	}

	/**
	 * First job of a query.
	 *
	 * @param string $where
	 * @param string $order
	 * @return array|null
	 */
	protected function first($where, $order = 'job_id ASC')
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE ' . $where . '
			ORDER BY ' . $order;
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? $row : null;
	}

	/**
	 * Changes a job.
	 *
	 * @param int	$job_id
	 * @param array	$values
	 * @return void
	 */
	protected function update($job_id, array $values)
	{
		$sql = 'UPDATE ' . $this->table . '
			SET ' . $this->db->sql_build_array('UPDATE', $values) . '
			WHERE job_id = ' . (int) $job_id;
		$this->db->sql_query($sql);
	}
}
