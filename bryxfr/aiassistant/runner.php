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

use bryxfr\aiassistant\api\client;
use bryxfr\aiassistant\api\failure;
use bryxfr\aiassistant\api\models;
use bryxfr\aiassistant\api\reply;

/**
 * Runs the jobs: limits, request to the API, answer published. It is never called while a page is being shown.
 */
class runner
{
	/** Failures in a row before a pause, and length of the pause in seconds */
	const MAX_FAILURES = 3;
	const PAUSE = 600;

	/** Requests of one job at most, when a web search takes long */
	const MAX_TURNS = 3;

	/** Tokens set aside for the results of one web search */
	const SEARCH_TOKENS = 20000;

	/** @var client */
	protected $client;

	/** @var jobs */
	protected $jobs;

	/** @var ledger */
	protected $ledger;

	/** @var settings */
	protected $settings;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var task\task_interface[] Tasks by type of job */
	protected $tasks;

	/**
	 * Constructor
	 *
	 * @param client					$client
	 * @param jobs						$jobs
	 * @param ledger					$ledger
	 * @param settings					$settings
	 * @param \phpbb\log\log_interface	$log
	 * @param task\discussion			$discussion
	 * @param task\question				$question
	 * @param task\improvement			$improvement
	 * @param task\publication			$publication
	 */
	public function __construct(client $client, jobs $jobs, ledger $ledger, settings $settings, \phpbb\log\log_interface $log, task\discussion $discussion, task\question $question, task\improvement $improvement, task\publication $publication)
	{
		$this->client = $client;
		$this->jobs = $jobs;
		$this->ledger = $ledger;
		$this->settings = $settings;
		$this->log = $log;
		$this->tasks = array(
			jobs::DISCUSSION	=> $discussion,
			jobs::QUESTION		=> $question,
			jobs::IMPROVEMENT	=> $improvement,
			jobs::PUBLICATION	=> $publication,
		);
	}

	/**
	 * Runs a waiting job.
	 *
	 * @param array $job
	 * @return void
	 */
	public function run(array $job)
	{
		if (!$this->settings->ready() || $this->settings->paused_until() || !$this->jobs->claim($job))
		{
			return;
		}

		// Read again now that it is taken: another message may have joined it.
		$job_id = (int) $job['job_id'];
		$job = $this->jobs->get($job_id);

		if (!$job)
		{
			return;
		}

		$task = $this->tasks[$job['job_type']];

		// The member may close the page: the answer is written all the same.
		ignore_user_abort(true);
		if (function_exists('set_time_limit'))
		{
			@set_time_limit(task\publication::TIMEOUT * self::MAX_TURNS + 60);
		}

		// A lost process may have published its answer: the task tells it from those of the other jobs.
		$job['other_answers'] = $job['job_error'] === 'LOST' ? $this->jobs->answers((int) $job['topic_id']) : array();

		$answer = $this->jobs->covered_by($job);
		$request = $answer ? null : $task->prepare($job);

		if ($request === null)
		{
			// The same request sent twice has the same result; in a topic, an answer belongs to one job only.
			$this->jobs->finish($job_id, $answer && !$job['topic_id'] ? $answer['job_result'] : '');

			return;
		}

		$call_id = $this->ledger->open($job['job_type'], (int) $job['user_id'], $this->highest_cost($request));

		if (!$call_id)
		{
			$this->jobs->fail($job_id, 'BUDGET');

			return;
		}

		$replies = array();

		try
		{
			$this->converse($request, $replies);
		}
		catch (failure $failure)
		{
			$this->handle_failure($job_id, $call_id, $failure, (bool) $replies);

			return;
		}

		$this->settings->set('failures', 0);
		$reply = end($replies);
		$problem = $this->problem($job['job_type'], $reply);
		$this->ledger->close($call_id, $replies, $problem === '' ? ledger::ANSWERED : $problem);

		if ($problem === '' && !$this->settings->still_enabled())
		{
			$problem = 'STOPPED';
		}

		if ($problem !== '')
		{
			$this->jobs->fail($job_id, $problem);

			return;
		}

		try
		{
			$this->jobs->finish($job_id, $task->finish($job, $reply));
		}
		catch (\RuntimeException $exception)
		{
			$this->report($exception->getMessage());
			$this->jobs->fail($job_id, 'UNUSABLE');
		}
	}

	/**
	 * Sends the request, and goes on while the API pauses during a web search.
	 *
	 * @param array		$request	Request of a task
	 * @param reply[]	$replies	Answers, filled as they come
	 * @return void
	 * @throws failure
	 */
	protected function converse(array $request, array &$replies)
	{
		$body = array(
			'model'			=> $this->settings->model()['id'],
			'max_tokens'	=> $request['max_tokens'],
			'system'		=> $request['system'],
			'messages'		=> $request['messages'],
			'output_config'	=> array('effort' => $request['effort']),
		);

		if ($request['searches'])
		{
			$body['tools'] = array(array(
				'type'				=> 'web_search_20260318',
				'name'				=> 'web_search',
				'max_uses'			=> $request['searches'],
				'allowed_callers'	=> array('direct'),
			));
		}

		do
		{
			$reply = $this->client->send($body, $request['timeout']);
			$replies[] = $reply;
			$body['messages'][] = array('role' => 'assistant', 'content' => $reply->content());
		}
		while ($reply->stop_reason() === reply::STOP_PAUSE && count($replies) < self::MAX_TURNS);
	}

	/**
	 * Highest possible cost of a request, in millionths of a dollar. A token holds three characters or more in most
	 * languages: two are counted, to be on the safe side.
	 *
	 * @param array $request
	 * @return int
	 */
	protected function highest_cost(array $request)
	{
		$chars = utf8_strlen($request['system']);

		foreach ($request['messages'] as $message)
		{
			$chars += utf8_strlen($message['content']);
		}

		$input = (int) ceil($chars / 2) + $request['searches'] * self::SEARCH_TOKENS;
		$turns = $request['searches'] ? self::MAX_TURNS : 1;

		return models::cost($this->settings->model(), $input * $turns, $request['max_tokens'] * $turns, $request['searches'] * $turns);
	}

	/**
	 * Why an answer cannot be used.
	 *
	 * @param string	$type
	 * @param reply		$reply
	 * @return string End of a language key, empty when the answer is fine
	 */
	protected function problem($type, reply $reply)
	{
		if ($reply->stop_reason() === reply::STOP_REFUSAL)
		{
			return 'REFUSED';
		}

		if ($reply->text() === '')
		{
			return 'EMPTY';
		}

		// A conversation goes on after a long answer that was cut. The other texts must be whole.
		$whole = $reply->stop_reason() === reply::STOP_END || ($type === jobs::DISCUSSION && $reply->stop_reason() === reply::STOP_LENGTH);

		return $whole ? '' : 'CUT';
	}

	/**
	 * Request without an answer: new attempt later, and pause after several failures.
	 *
	 * @param int		$job_id
	 * @param int		$call_id
	 * @param failure	$failure
	 * @param bool		$is_billed	Whether the API already answered a part of the conversation
	 * @return void
	 */
	protected function handle_failure($job_id, $call_id, failure $failure, $is_billed)
	{
		$this->ledger->fail($call_id, $failure->get_reason(), $is_billed || $failure->may_be_billed());
		$this->report($failure->getMessage());

		if (!$failure->is_temporary())
		{
			$this->jobs->fail($job_id, $failure->get_reason());

			return;
		}

		$this->jobs->retry($job_id, $failure->get_reason(), $failure->get_wait());
		$failures = (int) $this->settings->get('failures') + 1;

		if ($failures >= self::MAX_FAILURES || $failure->needs_administrator())
		{
			$this->settings->set('pause_until', time() + max(self::PAUSE, $failure->get_wait()));
			$failures = 0;
		}

		$this->settings->set('failures', $failures);
	}

	/**
	 * Keeps the last problem for the page of the administrator. The messages of the API hold no text of the board.
	 *
	 * @param string $message
	 * @return void
	 */
	protected function report($message)
	{
		$message = utf8_substr(utf8_encode_ucr($message), 0, 200);

		$this->settings->set('last_error', $message);
		$this->settings->set('last_error_time', time());
		$this->log->add('critical', ANONYMOUS, '', 'LOG_BRYXFR_AIASSISTANT_FAILED', false, array(utf8_htmlspecialchars($message)));
	}
}
