<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\acp;

use bryxfr\aiassistant\controller\run;
use bryxfr\aiassistant\jobs;

/**
 * What the pages of the assistant that are not made of settings share.
 */
abstract class page
{
	/** Jobs shown in the list of a page */
	const LIST_SIZE = 10;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var \Symfony\Component\DependencyInjection\ContainerInterface */
	protected $container;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string[] Error messages */
	protected $errors = array();

	/** @var string Confirmation message */
	protected $success = '';

	/**
	 * Handles the forms of the page and fills its template.
	 *
	 * @return void
	 */
	abstract protected function show();

	/**
	 * Shows the page.
	 *
	 * @return void
	 */
	public function main()
	{
		global $phpbb_container;

		$this->container = $phpbb_container;
		$this->language = $phpbb_container->get('language');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');

		add_form_key(static::class);
		$this->show();

		$this->template->assign_vars(array(
			'BRYXFR_ERROR'		=> implode('<br />', $this->errors),
			'BRYXFR_SUCCESS'	=> $this->success,
			'U_ACTION'			=> $this->u_action,
		));
	}

	/**
	 * Whether a button of the page was pressed, in a valid form.
	 *
	 * @param string $name Name of the button
	 * @return bool
	 */
	protected function is_sent($name)
	{
		if (!$this->request->is_set_post($name))
		{
			return false;
		}

		if (!check_form_key(static::class))
		{
			$this->errors[] = $this->language->lang('FORM_INVALID');

			return false;
		}

		return true;
	}

	/**
	 * Whether the assistant can work; explains why when it cannot.
	 *
	 * @return bool
	 */
	protected function is_ready()
	{
		$ready = $this->container->get('bryxfr.aiassistant.settings')->ready() && $this->container->get('bryxfr.aiassistant.account')->row();

		if (!$ready)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_NOT_READY');
		}

		return $ready;
	}

	/**
	 * Adds an entry to the administrator log.
	 *
	 * @param string	$key
	 * @param array		$values
	 * @return void
	 */
	protected function log($key, array $values = array())
	{
		$this->container->get('log')->add('admin', $this->user->data['user_id'], $this->user->ip, $key, false, $values);
	}

	/**
	 * Opens the page of a job.
	 *
	 * @param int $job_id
	 * @return void
	 */
	protected function open_job($job_id)
	{
		redirect($this->job_url($job_id));
	}

	/**
	 * Address of the page of a job.
	 *
	 * @param int $job_id
	 * @return string
	 */
	protected function job_url($job_id)
	{
		return $this->u_action . '&amp;job=' . (int) $job_id;
	}

	/**
	 * Job named in the address of the page.
	 *
	 * @param string $type
	 * @return array|null
	 */
	protected function current_job($type)
	{
		$job_id = $this->request->variable('job', 0);
		$job = $job_id ? $this->container->get('bryxfr.aiassistant.jobs')->get($job_id) : null;

		return $job && $job['job_type'] === $type ? $job : null;
	}

	/**
	 * Shows where a job stands. The page runs it when nothing else has.
	 *
	 * @param array $job
	 * @return void
	 */
	protected function show_state(array $job)
	{
		$status = (int) $job['job_status'];

		if ($status === jobs::FAILED)
		{
			$this->errors[] = $this->state_text($job);
		}
		else if ($status !== jobs::DONE)
		{
			$script = $this->container->getParameter('core.root_path') . 'ext/bryxfr/aiassistant/styles/all/template/aiassistant.js';

			$this->template->assign_vars(array(
				'BRYXFR_AIASSISTANT_RUN_HASH'	=> generate_link_hash(run::TOKEN),
				'BRYXFR_AIASSISTANT_STATE'		=> $this->state_text($job),
				'U_BRYXFR_AIASSISTANT_RUN'		=> $this->container->get('controller.helper')->route('bryxfr_aiassistant_run', array('job_id' => (int) $job['job_id'])),
				'U_BRYXFR_AIASSISTANT_SCRIPT'	=> $script . '?assets_version=' . (int) $this->container->get('config')['assets_version'],
			));
		}
	}

	/**
	 * Where a job stands, in words.
	 *
	 * @param array $job
	 * @return string
	 */
	protected function state_text(array $job)
	{
		$status = (int) $job['job_status'];

		if ($status === jobs::DONE)
		{
			return $this->language->lang('ACP_BRYXFR_AIASSISTANT_DONE');
		}

		$problem = $job['job_error'] !== '' ? $this->language->lang('ACP_BRYXFR_AIASSISTANT_OUTCOME_' . $job['job_error']) : '';

		if ($status === jobs::FAILED)
		{
			return $this->language->lang('ACP_BRYXFR_AIASSISTANT_FAILED', $problem);
		}

		return $problem === ''
			? $this->language->lang('ACP_BRYXFR_AIASSISTANT_WRITING')
			: $this->language->lang('ACP_BRYXFR_AIASSISTANT_RETRY', $this->user->format_date((int) $job['job_next']), $problem);
	}
}
