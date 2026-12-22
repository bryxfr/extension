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

use bryxfr\aiassistant\settings;

/**
 * Forums where the assistant writes: conversations and answers to questions.
 */
class forums_page extends settings_page
{
	const FORM_KEY = 'bryxfr_aiassistant_forums';
	const INTRO = 'ACP_BRYXFR_AIASSISTANT_FORUMS_EXPLAIN';

	/** Setting of the forums of the questions */
	const ANSWER_FORUMS = settings::PREFIX . 'answer_forums';

	/** Longest time before the assistant answers a topic without a reply, in hours */
	const MAX_DELAY = 720;

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_talk'						=> 'ACP_BRYXFR_AIASSISTANT_TALK',
			settings::PREFIX . 'talk_forum'		=> array(
				'lang'		=> 'ACP_BRYXFR_AIASSISTANT_TALK_FORUM',
				'validate'	=> 'int:0',
				'type'		=> 'select',
				'function'	=> array($this, 'talk_forum_options'),
			),

			'legend_answers'					=> 'ACP_BRYXFR_AIASSISTANT_ANSWERS',
			self::ANSWER_FORUMS					=> array(
				'lang'		=> 'ACP_BRYXFR_AIASSISTANT_ANSWER_FORUMS',
				'validate'	=> 'string',
				'type'		=> 'custom',
				'function'	=> array($this, 'answer_forums_field'),
			),
			settings::PREFIX . 'answer_delay'	=> $this->number('ACP_BRYXFR_AIASSISTANT_ANSWER_DELAY', 0, self::MAX_DELAY, ' ' . $this->language->lang('HOURS')),

			'legend_members'					=> 'ACP_BRYXFR_AIASSISTANT_MEMBERS',
			settings::PREFIX . 'daily_limit'	=> array_merge($this->number('ACP_BRYXFR_AIASSISTANT_DAILY_LIMIT', 1, 1000), array(
				'explain'	=> $this->members_note(),
			)),
		);
	}

	/**
	 * Options of the forum of the conversations.
	 *
	 * @param string $selected
	 * @return string HTML
	 */
	public function talk_forum_options($selected)
	{
		return '<option value="0">' . $this->language->lang('ACP_BRYXFR_AIASSISTANT_NO_FORUM') . '</option>' . $this->forum_options(array((int) $selected));
	}

	/**
	 * List of the forums of the questions.
	 *
	 * @param string $value
	 * @param string $key
	 * @return string HTML
	 */
	public function answer_forums_field($value, $key)
	{
		$selected = $this->request->is_set_post('submit') ? $this->sent_forums() : settings::ids($value);

		return '<select id="' . $key . '" name="answer_forums[]" multiple="multiple" size="10">' . $this->forum_options($selected) . '</select>';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function receive(array &$values)
	{
		$forum_ids = $this->sent_forums();
		$talk_forum = (int) $values[settings::PREFIX . 'talk_forum'];

		if ($talk_forum && in_array($talk_forum, $forum_ids, true))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_SAME_FORUM');
		}

		$values[self::ANSWER_FORUMS] = implode(',', $forum_ids);

		if (strlen($values[self::ANSWER_FORUMS]) > settings::MAX_LIST)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_TOO_MANY_FORUMS');
		}
	}

	/**
	 * Forums chosen in the form.
	 *
	 * @return int[]
	 */
	protected function sent_forums()
	{
		return settings::ids(implode(',', $this->request->variable('answer_forums', array(0))));
	}

	/**
	 * Options of a list of forums, categories and links left out.
	 *
	 * @param int[] $selected
	 * @return string HTML
	 */
	protected function forum_options(array $selected)
	{
		return make_forum_select($selected, false, true, true);
	}

	/**
	 * Explanation of the last section: who may talk with the assistant, and how many members accepted its conditions.
	 *
	 * @return string
	 */
	protected function members_note()
	{
		global $phpbb_container;

		return $this->language->lang('ACP_BRYXFR_AIASSISTANT_DAILY_LIMIT_EXPLAIN', $phpbb_container->get('bryxfr.aiassistant.members')->count());
	}
}
