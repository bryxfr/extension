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

use bryxfr\aiassistant\jobs;
use bryxfr\aiassistant\task\improvement;

/**
 * Texts of the board: the assistant writes a new version, the administrator reads it, changes it and applies it, or not.
 */
class texts_page extends page
{
	/** Longest instructions of a request, in characters */
	const MAX_INSTRUCTIONS = 2000;

	/** @var string */
	public $tpl_name = 'acp_bryxfr_aiassistant_texts';

	/** @var \bryxfr\aiassistant\content\board_texts */
	protected $board_texts;

	/** @var jobs */
	protected $jobs;

	/**
	 * {@inheritdoc}
	 */
	protected function show()
	{
		$this->board_texts = $this->container->get('bryxfr.aiassistant.content.board_texts');
		$this->jobs = $this->container->get('bryxfr.aiassistant.jobs');

		// Messages of the text parser of phpBB
		$this->language->add_lang('posting');

		$texts = $this->board_texts->all();
		$job = $this->current_job(jobs::IMPROVEMENT);

		if ($job)
		{
			$this->show_proposal($job, $texts);

			return;
		}

		$form = array(
			'key'			=> $this->request->variable('text', '', true),
			'goal'			=> $this->request->variable('goal', 'clarify'),
			'instructions'	=> trim($this->request->variable('instructions', '', true)),
		);

		if ($this->is_sent('improve'))
		{
			$this->ask($form, $texts);
		}

		$this->show_form($form, $texts);
		$this->show_latest();
	}

	/**
	 * Asks the assistant for a new version.
	 *
	 * @param array $form	key, goal and instructions, escaped
	 * @param array $texts
	 * @return void
	 */
	protected function ask(array $form, array $texts)
	{
		if (!isset($texts[$form['key']]) || !isset(improvement::GOALS[$form['goal']]))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_CHOOSE_TEXT');

			return;
		}

		$text = $texts[$form['key']];

		if (utf8_strlen($form['instructions']) > self::MAX_INSTRUCTIONS)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS_TOO_LONG', self::MAX_INSTRUCTIONS);
		}

		if ($form['instructions'] === '' && ($text['text'] === '' || $form['goal'] === 'write'))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS_NEEDED');
		}

		if (!$this->errors && $this->is_ready())
		{
			// An empty text can only be written.
			$this->open_job($this->jobs->add(jobs::IMPROVEMENT, array(
				'user_id'	=> (int) $this->user->data['user_id'],
				'job_key'	=> $form['key'],
				'job_data'	=> json_encode(array_merge($text, array(
					'goal'			=> $text['text'] === '' ? 'write' : $form['goal'],
					'instructions'	=> html_entity_decode($form['instructions'], ENT_QUOTES, 'UTF-8'),
				))),
			)));
		}
	}

	/**
	 * Page of a new version: the current text on one side, the new one on the other.
	 *
	 * @param array $job
	 * @param array $texts
	 * @return void
	 */
	protected function show_proposal(array $job, array $texts)
	{
		$key = $job['job_key'];
		$data = json_decode($job['job_data'], true);
		$name = utf8_htmlspecialchars($data['group'] . $this->language->lang('COLON') . ' ' . $data['label']);
		$proposal = (int) $job['job_status'] === jobs::DONE ? (string) json_decode($job['job_result']) : '';

		if ($this->is_sent('delete'))
		{
			$this->jobs->delete((int) $job['job_id']);
			redirect($this->u_action);
		}

		if ($this->is_sent('apply'))
		{
			$proposal = html_entity_decode(trim($this->request->variable('proposal', '', true)), ENT_QUOTES, 'UTF-8');
			$this->apply($key, $name, $proposal, $data['limit']);
		}
		else if ($this->is_sent('restore'))
		{
			$this->apply($key, $name, $data['text'], $data['limit']);
		}

		$this->show_state($job);

		$exists = isset($texts[$key]);
		$current = $exists ? $texts[$key]['text'] : '';

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_CURRENT'	=> utf8_htmlspecialchars($current),
			'BRYXFR_AIASSISTANT_LIMIT'		=> (int) $data['limit'],
			'BRYXFR_AIASSISTANT_NAME'		=> $name,
			'BRYXFR_AIASSISTANT_PROPOSAL'	=> utf8_htmlspecialchars($proposal),
			'S_BRYXFR_AIASSISTANT_CHANGED'	=> $exists && $current !== $data['text'],
			'S_BRYXFR_AIASSISTANT_DONE'		=> (int) $job['job_status'] === jobs::DONE,
			'S_BRYXFR_AIASSISTANT_EXISTS'	=> $exists,
			'S_BRYXFR_AIASSISTANT_JOB'		=> true,
			'U_BRYXFR_AIASSISTANT_BACK'		=> $this->u_action,
			'U_BRYXFR_AIASSISTANT_JOB'		=> $this->job_url($job['job_id']),
		));
	}

	/**
	 * Puts a text on the board.
	 *
	 * @param string	$key
	 * @param string	$name	Escaped
	 * @param string	$text
	 * @param int		$limit
	 * @return void
	 */
	protected function apply($key, $name, $text, $limit)
	{
		if (utf8_strlen($text) > $limit)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_TEXT_TOO_LONG', (int) $limit);
		}
		else if (!$this->board_texts->save($key, $text))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_TEXT_GONE');
		}
		else
		{
			$this->log('LOG_BRYXFR_AIASSISTANT_TEXT', array($name));
			trigger_error($this->language->lang('ACP_BRYXFR_AIASSISTANT_TEXT_SAVED') . adm_back_link($this->u_action));
		}
	}

	/**
	 * Fills the form of a request.
	 *
	 * @param array $form
	 * @param array $texts
	 * @return void
	 */
	protected function show_form(array $form, array $texts)
	{
		$group = null;

		foreach ($this->by_group($texts) as $key => $text)
		{
			if ($text['group'] !== $group)
			{
				$group = $text['group'];
				$this->template->assign_block_vars('groups', array('NAME' => $group));
			}

			$this->template->assign_block_vars('groups.texts', array(
				'KEY'			=> utf8_htmlspecialchars($key),
				'LABEL'			=> utf8_htmlspecialchars($text['label']),
				'S_EMPTY'		=> $text['text'] === '',
				'S_SELECTED'	=> $key === $form['key'],
			));
		}

		foreach (array_keys(improvement::GOALS) as $goal)
		{
			$this->template->assign_block_vars('goals', array(
				'GOAL'			=> $goal,
				'LABEL'			=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_GOAL_' . strtoupper($goal)),
				'S_SELECTED'	=> $goal === $form['goal'],
			));
		}

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_INSTRUCTIONS'		=> $form['instructions'],
			'BRYXFR_AIASSISTANT_MAX_INSTRUCTIONS'	=> self::MAX_INSTRUCTIONS,
		));
	}

	/**
	 * Texts of the same kind together, the order kept inside each kind.
	 *
	 * @param array $texts
	 * @return array
	 */
	protected function by_group(array $texts)
	{
		$groups = array();

		foreach ($texts as $key => $text)
		{
			$groups[$text['group']][$key] = $text;
		}

		return $groups ? array_merge(...array_values($groups)) : array();
	}

	/**
	 * Fills the list of the latest requests.
	 *
	 * @return void
	 */
	protected function show_latest()
	{
		foreach ($this->jobs->of_type(jobs::IMPROVEMENT, self::LIST_SIZE) as $job)
		{
			$data = json_decode($job['job_data'], true);

			$this->template->assign_block_vars('jobs', array(
				'NAME'	=> utf8_htmlspecialchars($data['group'] . $this->language->lang('COLON') . ' ' . $data['label']),
				'STATE'	=> $this->state_text($job),
				'TIME'	=> $this->user->format_date((int) $job['job_created']),
				'U_JOB'	=> $this->job_url($job['job_id']),
			));
		}
	}
}
