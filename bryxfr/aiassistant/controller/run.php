<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\controller;

use bryxfr\aiassistant\jobs;
use bryxfr\aiassistant\members;
use bryxfr\aiassistant\runner;
use bryxfr\aiassistant\settings;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Runs a job from the page of the member who waits for it, and says where it stands.
 */
class run
{
	/** Name of the token of the requests */
	const TOKEN = 'bryxfr_aiassistant_run';

	/** @var jobs */
	protected $jobs;

	/** @var runner */
	protected $runner;

	/** @var settings */
	protected $settings;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param jobs								$jobs
	 * @param runner							$runner
	 * @param settings							$settings
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\user						$user
	 * @param string							$php_ext
	 */
	public function __construct(jobs $jobs, runner $runner, settings $settings, \phpbb\auth\auth $auth, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\user $user, $php_ext)
	{
		$this->jobs = $jobs;
		$this->runner = $runner;
		$this->settings = $settings;
		$this->auth = $auth;
		$this->language = $language;
		$this->request = $request;
		$this->user = $user;
		$this->php_ext = $php_ext;
	}

	/**
	 * Runs a job if nothing else has, and tells its state.
	 *
	 * @param int $job_id
	 * @return JsonResponse
	 */
	public function job($job_id)
	{
		$job = $this->jobs->get($job_id);

		if (!$job || !$this->is_allowed($job))
		{
			return new JsonResponse(array('state' => 'none'), 403);
		}

		if ((int) $job['job_status'] === jobs::WAITING && (int) $job['job_next'] <= time())
		{
			$this->runner->run($job);
			$job = $this->jobs->get($job_id);
		}

		return new JsonResponse($job ? $this->describe($job) : array('state' => 'none'));
	}

	/**
	 * Whether the current user may run a job: members who read the topic, or administrators of the assistant.
	 *
	 * @param array $job
	 * @return bool
	 */
	protected function is_allowed(array $job)
	{
		if (!$this->request->is_set_post('hash') || !check_link_hash($this->request->variable('hash', ''), self::TOKEN) || !members::is_member($this->user))
		{
			return false;
		}

		return $job['topic_id'] ? (bool) $this->auth->acl_get('f_read', (int) $job['forum_id']) : (bool) $this->auth->acl_get('a_bryxfr_aiassistant');
	}

	/**
	 * State of a job for the script of the page.
	 *
	 * @param array $job
	 * @return array
	 */
	protected function describe(array $job)
	{
		$this->language->add_lang('common', 'bryxfr/aiassistant');

		$status = (int) $job['job_status'];
		$is_late = $status === jobs::WAITING && ($job['job_error'] !== '' || $this->settings->paused_until());

		// Nobody called the assistant: nothing to say when it does not answer.
		if ($job['topic_id'] && $job['job_key'] !== '' && ($status === jobs::FAILED || $is_late))
		{
			return array('state' => 'done', 'url' => '');
		}

		switch ($status)
		{
			case jobs::RUNNING:
				return array('state' => 'running');

			case jobs::WAITING:
				// After a failure or during a pause, the scheduled task of the board tries again.
				return $is_late
					? array('state' => 'later', 'message' => $this->language->lang('BRYXFR_AIASSISTANT_LATER'))
					: array('state' => 'running');

			case jobs::FAILED:
				return array('state' => 'failed', 'message' => $this->language->lang($job['job_error'] === 'BUDGET' ? 'BRYXFR_AIASSISTANT_BUDGET' : 'BRYXFR_AIASSISTANT_FAILED'));
		}

		$post_id = $job['topic_id'] ? (int) $job['job_result'] : 0;

		return array(
			'state'	=> 'done',
			'url'	=> $post_id ? generate_board_url() . '/viewtopic.' . $this->php_ext . '?p=' . $post_id . '#p' . $post_id : '',
		);
	}
}
