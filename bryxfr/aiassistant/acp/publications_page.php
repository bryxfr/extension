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
use bryxfr\aiassistant\publications;
use bryxfr\aiassistant\settings;
use bryxfr\aiassistant\task\publication;

/**
 * Topics the assistant writes on a schedule.
 */
class publications_page extends page
{
	/** Longest themes and instructions, in characters */
	const MAX_TEXT = 4000;

	/** @var string */
	public $tpl_name = 'acp_bryxfr_aiassistant_publications';

	/** @var jobs */
	protected $jobs;

	/** @var publications */
	protected $publications;

	/**
	 * {@inheritdoc}
	 */
	protected function show()
	{
		$this->jobs = $this->container->get('bryxfr.aiassistant.jobs');
		$this->publications = $this->container->get('bryxfr.aiassistant.publications');

		$publication_id = $this->request->variable('publication', 0);
		$publication = $publication_id ? $this->publications->get($publication_id) : null;

		if ($publication && $this->request->is_set_post('delete'))
		{
			$this->delete($publication);
			$publication = null;
		}

		if ($publication && $this->is_sent('publish') && $this->is_ready())
		{
			$this->open_job($this->jobs->add(jobs::PUBLICATION, array(
				'forum_id'	=> (int) $publication['forum_id'],
				'user_id'	=> (int) $this->user->data['user_id'],
				'job_key'	=> (string) $publication['publication_id'],
			)));
		}

		if ($this->is_sent('save'))
		{
			$publication = $this->save($publication);
		}

		if ($publication || $this->request->variable('action', '') === 'add')
		{
			$this->show_form($publication ? $publication : $this->blank());

			return;
		}

		$job = $this->current_job(jobs::PUBLICATION);

		if ($job)
		{
			$this->show_result($job);
		}

		$this->show_list();
	}

	/**
	 * Checks and saves a schedule.
	 *
	 * @param array|null $current Saved schedule, null for a new one
	 * @return array Values of the form, when they are refused
	 */
	protected function save($current)
	{
		$publication_id = $current ? (int) $current['publication_id'] : 0;
		$values = array(
			'forum_id'					=> $this->request->variable('forum_id', 0),
			'publication_enabled'		=> $this->request->variable('enabled', 0) ? 1 : 0,
			'publication_themes'		=> trim($this->request->variable('themes', '', true)),
			'publication_instructions'	=> trim($this->request->variable('instructions', '', true)),
			'publication_days'			=> $this->request->variable('days', 0),
			'publication_mode'			=> $this->request->variable('online', 0) ? publications::AT_ONCE : publications::TO_APPROVE,
			'publication_search'		=> $this->request->variable('search', 0) ? 1 : 0,
		);
		$forum = $this->container->get('bryxfr.aiassistant.content.reader')->forum($values['forum_id']);

		if (!$forum)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_CHOOSE_FORUM');
		}

		if (!publication::themes($values['publication_themes']))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_THEMES_NEEDED');
		}

		if ($values['publication_days'] < 1 || $values['publication_days'] > publications::MAX_DAYS)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_DAYS_INVALID', publications::MAX_DAYS);
		}

		foreach (array('publication_themes', 'publication_instructions') as $column)
		{
			if (settings::is_too_long($values[$column], self::MAX_TEXT))
			{
				$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS_TOO_LONG', self::MAX_TEXT);
				break;
			}
		}

		if ($this->errors)
		{
			return $values + array('publication_id' => $publication_id);
		}

		foreach (array('publication_themes', 'publication_instructions') as $column)
		{
			$values[$column] = utf8_encode_ucr($values[$column]);
		}

		// The next topic never comes later than one whole period from now, nor at once.
		$period_end = time() + $values['publication_days'] * 86400;
		$next = $current && $current['publication_enabled'] ? (int) $current['publication_next'] : 0;
		$values['publication_next'] = $next > time() ? min($next, $period_end) : $period_end;

		$this->publications->save($publication_id, $values);
		$this->container->get('bryxfr.aiassistant.settings')->wake($values['publication_next']);
		$this->log('LOG_BRYXFR_AIASSISTANT_PUBLICATION', array($forum['forum_name']));

		trigger_error($this->language->lang('ACP_BRYXFR_AIASSISTANT_PUBLICATION_SAVED', $this->user->format_date($values['publication_next'])) . adm_back_link($this->u_action));
	}

	/**
	 * Deletes a schedule, once the administrator has confirmed it.
	 *
	 * @param array $publication
	 * @return void
	 */
	protected function delete(array $publication)
	{
		$publication_id = (int) $publication['publication_id'];
		$forum = $this->container->get('bryxfr.aiassistant.content.reader')->forum((int) $publication['forum_id']);
		$forum_name = $forum ? $forum['forum_name'] : '';

		if (confirm_box(true))
		{
			$this->publications->delete($publication_id);
			$this->log('LOG_BRYXFR_AIASSISTANT_PUBLICATION_DELETED', array($forum_name));

			trigger_error($this->language->lang('ACP_BRYXFR_AIASSISTANT_PUBLICATION_DELETED') . adm_back_link($this->u_action));
		}

		confirm_box(false, $this->language->lang('ACP_BRYXFR_AIASSISTANT_PUBLICATION_DELETE_CONFIRM', $forum_name), build_hidden_fields(array(
			'publication'	=> $publication_id,
			'delete'		=> 1,
		)));
	}

	/**
	 * Values of a new schedule.
	 *
	 * @return array
	 */
	protected function blank()
	{
		return array(
			'publication_id'			=> 0,
			'forum_id'					=> 0,
			'publication_enabled'		=> 1,
			'publication_themes'		=> '',
			'publication_instructions'	=> '',
			'publication_days'			=> 7,
			'publication_mode'			=> publications::TO_APPROVE,
			'publication_search'		=> 0,
		);
	}

	/**
	 * Fills the form of a schedule.
	 *
	 * @param array $publication
	 * @return void
	 */
	protected function show_form(array $publication)
	{
		$publication_id = (int) $publication['publication_id'];

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_DAYS'			=> (int) $publication['publication_days'],
			'BRYXFR_AIASSISTANT_ENABLED'		=> (bool) $publication['publication_enabled'],
			'BRYXFR_AIASSISTANT_INSTRUCTIONS'	=> $publication['publication_instructions'],
			'BRYXFR_AIASSISTANT_MAX_DAYS'		=> publications::MAX_DAYS,
			'BRYXFR_AIASSISTANT_MAX_TEXT'		=> self::MAX_TEXT,
			'BRYXFR_AIASSISTANT_MODE'			=> (int) $publication['publication_mode'],
			'BRYXFR_AIASSISTANT_SEARCH'			=> (bool) $publication['publication_search'],
			'BRYXFR_AIASSISTANT_THEMES'			=> $publication['publication_themes'],
			'S_BRYXFR_AIASSISTANT_FORM'			=> true,
			'S_BRYXFR_AIASSISTANT_FORUMS'		=> make_forum_select(array((int) $publication['forum_id']), false, true, true),
			'U_BRYXFR_AIASSISTANT_BACK'			=> $this->u_action,
			'U_BRYXFR_AIASSISTANT_SAVE'			=> $this->u_action . ($publication_id ? '&amp;publication=' . $publication_id : '&amp;action=add'),
		));
	}

	/**
	 * Says what became of a topic asked from the page.
	 *
	 * @param array $job
	 * @return void
	 */
	protected function show_result(array $job)
	{
		$this->show_state($job);

		if ((int) $job['job_status'] === jobs::DONE && $job['job_result'] !== '')
		{
			$this->success = $this->state_text($job) . ' <a href="' . $this->post_url($job) . '">' . $this->language->lang('ACP_BRYXFR_AIASSISTANT_SHOW_TOPIC') . '</a>';
		}
	}

	/**
	 * Fills the list of the schedules and of the latest topics.
	 *
	 * @return void
	 */
	protected function show_list()
	{
		foreach ($this->publications->all() as $publication)
		{
			$publication_id = (int) $publication['publication_id'];
			$themes = publication::themes($publication['publication_themes']);

			$this->template->assign_block_vars('publications', array(
				'COUNT'			=> (int) $publication['publication_count'],
				'DAYS'			=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_EVERY_DAYS', (int) $publication['publication_days']),
				'FORUM'			=> (string) $publication['forum_name'],
				'ID'			=> $publication_id,
				'MODE'			=> $this->language->lang((int) $publication['publication_mode'] === publications::AT_ONCE ? 'ACP_BRYXFR_AIASSISTANT_AT_ONCE' : 'ACP_BRYXFR_AIASSISTANT_TO_APPROVE'),
				'NEXT'			=> $publication['publication_enabled'] ? $this->user->format_date((int) $publication['publication_next']) : '',
				'THEME'			=> $themes ? utf8_htmlspecialchars($themes[(int) $publication['publication_count'] % count($themes)]) : '',
				'U_ACTION'		=> $this->u_action . '&amp;publication=' . $publication_id,
			));
		}

		/** @var \bryxfr\aiassistant\content\reader $reader */
		$reader = $this->container->get('bryxfr.aiassistant.content.reader');
		$forums = array();

		foreach ($this->jobs->of_type(jobs::PUBLICATION, self::LIST_SIZE) as $job)
		{
			$forum_id = (int) $job['forum_id'];

			// Forum of the topic itself: its schedule may have been deleted, or may use another forum by now
			if (!isset($forums[$forum_id]))
			{
				$forum = $reader->forum($forum_id);
				$forums[$forum_id] = $forum ? $forum['forum_name'] : '';
			}

			$this->template->assign_block_vars('jobs', array(
				'FORUM'		=> $forums[$forum_id],
				'STATE'		=> $this->state_text($job),
				'TIME'		=> $this->user->format_date((int) $job['job_created']),
				'U_TOPIC'	=> (int) $job['job_status'] === jobs::DONE && $job['job_result'] !== '' ? $this->post_url($job) : '',
			));
		}

		$this->template->assign_var('U_BRYXFR_AIASSISTANT_ADD', $this->u_action . '&amp;action=add');
	}

	/**
	 * Address of the first message of a topic.
	 *
	 * @param array $job
	 * @return string
	 */
	protected function post_url(array $job)
	{
		$post_id = (int) $job['job_result'];

		return append_sid($this->container->getParameter('core.root_path') . 'viewtopic.' . $this->container->getParameter('core.php_ext'), 'p=' . $post_id) . '#p' . $post_id;
	}
}
