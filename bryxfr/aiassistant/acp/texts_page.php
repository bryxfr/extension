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

use bryxfr\aiassistant\content\board_texts;
use bryxfr\aiassistant\jobs;
use bryxfr\aiassistant\settings;
use bryxfr\aiassistant\task\improvement;

/**
 * Texts of the board: the assistant writes a new version, the administrator reads it, changes it and applies it, or not.
 */
class texts_page extends page
{
	/** Longest instructions of a request, in characters */
	const MAX_INSTRUCTIONS = 2000;

	/** The texts that were replaced are found again in the list */
	const LIST_SIZE = 50;

	/** @var string */
	public $tpl_name = 'acp_bryxfr_aiassistant_texts';

	/** @var board_texts */
	protected $board_texts;

	/** @var jobs */
	protected $jobs;

	/** @var array Texts of the board, by key */
	protected $all;

	/**
	 * {@inheritdoc}
	 */
	protected function show()
	{
		$this->board_texts = $this->container->get('bryxfr.aiassistant.content.board_texts');
		$this->jobs = $this->container->get('bryxfr.aiassistant.jobs');

		// Messages of the text parser of phpBB
		$this->language->add_lang('posting');

		$this->all = $this->board_texts->all();
		$texts = array_filter($this->all, array($this, 'can_change'));
		$job = $this->current_job(jobs::IMPROVEMENT);

		if ($job)
		{
			if (!$this->can_see($job))
			{
				trigger_error($this->language->lang('NOT_AUTHORISED') . adm_back_link($this->u_action), E_USER_WARNING);
			}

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
	 * Whether this administrator can change a text elsewhere in the administration: this page gives no other right.
	 *
	 * @param array $text
	 * @return bool
	 */
	protected function can_change(array $text)
	{
		return (bool) $this->container->get('auth')->acl_get($text['auth'] ?? 'a_board');
	}

	/**
	 * Whether this administrator can see a suggestion. When its text is gone, the permission of this text still holds.
	 *
	 * @param array $job
	 * @return bool
	 */
	protected function can_see(array $job)
	{
		$text = $this->all[$job['job_key']] ?? (array) json_decode($job['job_data'], true);

		// Suggestions older than version 1.0.4 do not have it.
		if (!isset($text['auth']) && preg_match('/^(?:rules|desc)_\d+$/D', $job['job_key']))
		{
			$text['auth'] = board_texts::FORUM_AUTH;
		}

		return $this->can_change($text);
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

		if (settings::is_too_long($form['instructions'], self::MAX_INSTRUCTIONS))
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
		$data = (array) json_decode($job['job_data'], true);
		$name = utf8_htmlspecialchars($data['group'] . $this->language->lang('COLON') . ' ' . $data['label']);
		$proposal = (int) $job['job_status'] === jobs::DONE ? (string) json_decode($job['job_result']) : '';
		$exists = isset($texts[$key]);
		$current = $exists ? $texts[$key]['text'] : '';

		if ($this->is_sent('delete'))
		{
			$this->jobs->delete((int) $job['job_id']);
			redirect($this->u_action);
		}

		if ($this->is_sent('apply'))
		{
			// What this suggestion has put on the board; version 1.0.3 and earlier did not keep it.
			$applied = $data['applied'] ?? $proposal;
			$proposal = html_entity_decode(trim($this->request->variable('proposal', '', true)), ENT_QUOTES, 'UTF-8');

			// The text it takes the place of can be restored, unless it comes from this suggestion too.
			if (!in_array($current, array($applied, $proposal), true))
			{
				$data['text'] = $current;
			}

			$this->apply($job, $data, $name, $proposal, $data['limit']);
		}
		else if ($this->is_sent('restore'))
		{
			// It was on the board, whatever its length.
			$this->apply($job, $data, $name, $data['text'], 0);
		}

		$this->show_state($job);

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
	 * Puts a text on the board, and keeps the one that can be restored.
	 *
	 * @param array		$job
	 * @param array		$data	Data of the job, with the text to restore
	 * @param string	$name	Escaped
	 * @param string	$text
	 * @param int		$limit	In characters, 0 for none
	 * @return void
	 */
	protected function apply(array $job, array $data, $name, $text, $limit)
	{
		$key = $job['job_key'];

		if ($limit && $this->board_texts->length($key, $text) > $limit)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_TEXT_TOO_LONG', (int) $limit);
		}
		else if (!isset($this->all[$key]) || !$this->board_texts->save($key, $text))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_TEXT_GONE');
		}
		else
		{
			// As the board gives it back: phpBB may write its BBCodes in another way.
			$data['applied'] = $this->board_texts->all()[$key]['text'] ?? $text;

			$this->jobs->keep((int) $job['job_id'], json_encode($data));
			$this->log('LOG_BRYXFR_AIASSISTANT_TEXT', array(utf8_encode_ucr($name)));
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
			if (!$this->can_see($job))
			{
				continue;
			}

			$data = (array) json_decode($job['job_data'], true);

			$this->template->assign_block_vars('jobs', array(
				'NAME'	=> utf8_htmlspecialchars($data['group'] . $this->language->lang('COLON') . ' ' . $data['label']),
				'STATE'	=> $this->state_text($job),
				'TIME'	=> $this->user->format_date((int) $job['job_created']),
				'U_JOB'	=> $this->job_url($job['job_id']),
			));
		}
	}
}
