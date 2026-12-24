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
	 * Adds a job. A new message takes the place of the job that waits in its topic, whose answer covers both (messages()). A
	 * job whose process was lost stays on its own: its answer may be published already. Outside the topics, a request sent
	 * twice makes a single job.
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
			$job = $this->first('topic_id = ' . (int) $values['topic_id'] . ' AND job_status = ' . self::WAITING . " AND job_error <> 'LOST'", 'job_next ASC, job_id ASC');

			if ($job && $this->replace($job, $type, $values))
			{
				return (int) $job['job_id'];
			}
		}
		else
		{
			$job = $this->twin(array('job_type' => $type) + $values, 'job_status = ' . self::WAITING . ' AND job_attempts = 0');

			if ($job)
			{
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
		$sql = 'SELECT topic_id, job_type, job_key
			FROM ' . $this->table . '
			WHERE job_status = ' . self::RUNNING . '
				AND job_id <> ' . (int) $job['job_id'];
		$result = $this->db->sql_query($sql);
		$others = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		// One after the other in a topic, and for the same text or the same schedule: each one sees what the other has written.
		$same = array_filter($others, function ($other) use ($job) {
			return (int) $other['topic_id'] === (int) $job['topic_id']
				&& ($job['topic_id'] || ($other['job_type'] === $job['job_type'] && $other['job_key'] === $job['job_key']));
		});

		if (count($others) < self::MAX_RUNNING && !$same)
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
	 * Finished job whose answer covers another job. In a conversation, the assistant read its message with the rest of the
	 * topic. Outside the topics, the same request was sent twice. Elsewhere, a job only answers its own messages.
	 *
	 * @param array $job
	 * @return array|null
	 */
	public function covered_by(array $job)
	{
		$done = 'job_status = ' . self::DONE . " AND job_result <> ''";

		if (!$job['topic_id'])
		{
			return $this->twin($job, $done . ' AND job_started >= ' . (int) $job['job_created']);
		}

		if ($job['job_type'] !== self::DISCUSSION)
		{
			return null;
		}

		return $this->first('topic_id = ' . (int) $job['topic_id'] . '
			AND job_started > ' . (int) $job['job_created'] . '
			AND ' . $done);
	}

	/**
	 * Messages of the assistant that the finished jobs of a topic have published.
	 *
	 * @param int $topic_id
	 * @return int[]
	 */
	public function answers($topic_id)
	{
		$sql = 'SELECT job_result
			FROM ' . $this->table . '
			WHERE topic_id = ' . (int) $topic_id . '
				AND job_status = ' . self::DONE;
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return array_map('intval', array_column($rows, 'job_result'));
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

		// Deleted in the meantime
		if (!$job)
		{
			return;
		}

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
	 * Deletes the jobs of deleted members. Those that still have to answer other members too only forget them.
	 *
	 * @param int[] $user_ids
	 * @return void
	 */
	public function forget(array $user_ids)
	{
		$where = $this->db->sql_in_set('user_id', $user_ids) . '
				AND ' . $this->db->sql_in_set('job_type', array(self::DISCUSSION, self::QUESTION));

		$sql = 'UPDATE ' . $this->table . '
			SET user_id = 0
			WHERE ' . $where . '
				AND ' . $this->db->sql_in_set('job_status', array(self::WAITING, self::RUNNING)) . "
				AND job_data <> ''";
		$this->db->sql_query($sql);

		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $where;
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
	 * Latest job of the same request, sent twice by a member outside the topics, as by a double click. The jobs of the
	 * schedules have no member: each one counts.
	 *
	 * @param array		$job
	 * @param string	$where	State of the other job
	 * @return array|null
	 */
	protected function twin(array $job, $where)
	{
		if (!$job['user_id'])
		{
			return null;
		}

		$twin = $this->first('topic_id = 0
			AND user_id = ' . (int) $job['user_id'] . "
			AND job_type = '" . $this->db->sql_escape($job['job_type']) . "'
			AND job_key = '" . $this->db->sql_escape($job['job_key']) . "'
			AND " . $where, 'job_id DESC');

		return $twin && $twin['job_data'] === $job['job_data'] ? $twin : null;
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
	 * Gives the place of a waiting job to a new message.
	 *
	 * @param array		$job	As it was read
	 * @param string	$type
	 * @param array		$values
	 * @return bool False when a process has just taken the job, or when another message has just taken its place
	 */
	protected function replace(array $job, $type, array $values)
	{
		$values['job_type'] = $type;
		$values['job_created'] = time();
		$values['job_data'] = implode(',', self::messages($job));

		$sql = 'UPDATE ' . $this->table . '
			SET ' . $this->db->sql_build_array('UPDATE', $values) . '
			WHERE job_id = ' . (int) $job['job_id'] . '
				AND post_id = ' . (int) $job['post_id'] . '
				AND job_status = ' . self::WAITING;
		$this->db->sql_query($sql);

		return (bool) $this->db->sql_affectedrows();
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
