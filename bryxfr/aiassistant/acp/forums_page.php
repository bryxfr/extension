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

use bryxfr\aiassistant\answers;
use bryxfr\aiassistant\settings;

/**
 * When the assistant answers: in all the forums, forum by forum, and for which kinds of topics.
 */
class forums_page extends settings_page
{
	const FORM_KEY = 'bryxfr_aiassistant_forums';
	const INTRO = 'ACP_BRYXFR_AIASSISTANT_FORUMS_EXPLAIN';

	/** Names of the fields that are not plain settings of phpBB */
	const ALL = 'all_forums';
	const FORUMS = 'forums';
	const TOPICS = 'topics';

	/** Choice of a forum that follows the one of all the forums */
	const SAME = -1;

	/** Choices, with the end of their language keys */
	const CHOICES = array(
		answers::NEVER		=> 'NEVER',
		answers::CALLED		=> 'CALLED',
		answers::UNANSWERED	=> 'UNANSWERED',
		answers::QUESTIONS	=> 'QUESTIONS',
		answers::TOPICS		=> 'TOPICS',
		answers::MESSAGES	=> 'MESSAGES',
	);

	/** Longest time before the assistant answers a topic without a reply, in hours */
	const MAX_DELAY = 720;

	/** @var settings */
	protected $store;

	/** @var array Forums that hold topics, in the order of the board: id, name with its parent, and whether guests read it */
	protected $forums;

	/** @var array all and forums, as answers::unpack() gives them */
	protected $choices;

	/** @var string Kinds of topics, escaped */
	protected $topics;

	/**
	 * {@inheritdoc}
	 */
	protected function load()
	{
		global $phpbb_container;

		parent::load();

		$this->store = $phpbb_container->get('bryxfr.aiassistant.settings');
		$this->forums = $this->board_forums($phpbb_container->get('dbal.conn'), $phpbb_container->get('bryxfr.aiassistant.content.reader')->public_forums());

		$is_sent = $this->request->is_set_post('submit');
		$this->choices = $is_sent ? $this->sent_choices() : $this->store->answers();
		$this->topics = $is_sent ? trim($this->request->variable(self::TOPICS, '', true)) : utf8_htmlspecialchars($this->store->topics());
	}

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_unanswered'					=> 'ACP_BRYXFR_AIASSISTANT_UNANSWERED_TOPICS',
			settings::PREFIX . 'answer_delay'	=> $this->number('ACP_BRYXFR_AIASSISTANT_ANSWER_DELAY', 1, self::MAX_DELAY, ' ' . $this->language->lang('HOURS')),

			'legend_members'					=> 'ACP_BRYXFR_AIASSISTANT_MEMBERS',
			settings::PREFIX . 'daily_limit'	=> array_merge($this->number('ACP_BRYXFR_AIASSISTANT_DAILY_LIMIT', 1, 1000), array(
				'explain'	=> $this->members_note(),
			)),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function receive(array &$values)
	{
		if (strlen($this->packed_choices()) > settings::MAX_LIST)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_TOO_MANY_FORUMS');
		}

		if (settings::is_too_long($this->topics, settings::MAX_TOPICS))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS_TOO_LONG', settings::MAX_TOPICS);
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function save(array $values)
	{
		$this->store->set_topics(html_entity_decode($this->topics, ENT_QUOTES, 'UTF-8'));
		$this->config->set(settings::PREFIX . 'answers', $this->packed_choices());

		parent::save($values);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function display(array $settings, array $values)
	{
		$this->show_section('ACP_BRYXFR_AIASSISTANT_ALL_FORUMS');
		$this->show_field(
			self::ALL,
			$this->language->lang('ACP_BRYXFR_AIASSISTANT_ANSWERS'),
			$this->language->lang('ACP_BRYXFR_AIASSISTANT_ALL_FORUMS_EXPLAIN'),
			$this->choice_list(self::ALL, self::ALL, $this->choices['all'], array())
		);

		$this->show_section('ACP_BRYXFR_AIASSISTANT_EACH_FORUM');

		foreach ($this->forums as $forum_id => $forum)
		{
			$this->show_field(
				self::FORUMS . '_' . $forum_id,
				$forum['name'],
				$forum['is_public'] ? '' : $this->language->lang('ACP_BRYXFR_AIASSISTANT_PRIVATE_FORUM'),
				$this->choice_list(
					self::FORUMS . '_' . $forum_id,
					self::FORUMS . '[' . $forum_id . ']',
					isset($this->choices['forums'][$forum_id]) ? $this->choices['forums'][$forum_id] : self::SAME,
					// The choice for all the forums does not hold for a private one.
					$forum['is_public'] ? array(self::SAME => 'SAME') : array(self::SAME => 'NEVER')
				)
			);
		}

		$this->show_section('ACP_BRYXFR_AIASSISTANT_TOPICS');
		$this->show_field(
			self::TOPICS,
			$this->language->lang('ACP_BRYXFR_AIASSISTANT_TOPICS'),
			$this->language->lang('ACP_BRYXFR_AIASSISTANT_TOPICS_EXPLAIN'),
			'<textarea id="' . self::TOPICS . '" name="' . self::TOPICS . '" rows="3" cols="60" maxlength="' . settings::MAX_TOPICS . '">' . $this->topics . '</textarea>'
		);

		parent::display($settings, $values);
	}

	/**
	 * Starts a section of the page.
	 *
	 * @param string $title Language key
	 * @return void
	 */
	protected function show_section($title)
	{
		global $phpbb_container;

		$phpbb_container->get('template')->assign_block_vars('bryxfr_sections', array(
			'TITLE'	=> $this->language->lang($title),
		));
	}

	/**
	 * Adds a field to the section.
	 *
	 * @param string $id
	 * @param string $title
	 * @param string $explain
	 * @param string $content HTML
	 * @return void
	 */
	protected function show_field($id, $title, $explain, $content)
	{
		global $phpbb_container;

		$phpbb_container->get('template')->assign_block_vars('bryxfr_sections.settings', array(
			'KEY'		=> $id,
			'TITLE'		=> $title,
			'EXPLAIN'	=> $explain,
			'CONTENT'	=> $content,
		));
	}

	/**
	 * List of the choices.
	 *
	 * @param string	$id
	 * @param string	$name
	 * @param int		$selected
	 * @param string[]	$first	Choice shown before the others, in place of the one with the same name
	 * @return string HTML
	 */
	protected function choice_list($id, $name, $selected, array $first)
	{
		$options = '';

		foreach ($first + array_diff(self::CHOICES, $first) as $mode => $key)
		{
			$options .= '<option value="' . $mode . '"' . ($mode === $selected ? ' selected="selected"' : '') . '>' . $this->language->lang('ACP_BRYXFR_AIASSISTANT_CHOICE_' . $key) . '</option>';
		}

		return '<select id="' . $id . '" name="' . $name . '">' . $options . '</select>';
	}

	/**
	 * Choices of the form.
	 *
	 * @return array all and forums, as answers::unpack() gives them
	 */
	protected function sent_choices()
	{
		$all = $this->request->variable(self::ALL, answers::NEVER);
		$sent = $this->request->variable(self::FORUMS, array(0 => 0));
		$choices = array('all' => isset(self::CHOICES[$all]) ? $all : answers::NEVER, 'forums' => array());

		foreach (array_intersect_key($sent, $this->forums) as $forum_id => $mode)
		{
			if (isset(self::CHOICES[$mode]))
			{
				$choices['forums'][$forum_id] = $mode;
			}
		}

		return $choices;
	}

	/**
	 * Choices as phpBB saves them.
	 *
	 * @return string
	 */
	protected function packed_choices()
	{
		return answers::pack($this->choices['all'], $this->choices['forums']);
	}

	/**
	 * Forums that hold topics, in the order of the board.
	 *
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param int[]								$public_forums
	 * @return array name, with the one of its parent, and is_public, by forum id
	 */
	protected function board_forums(\phpbb\db\driver\driver_interface $db, array $public_forums)
	{
		$sql = 'SELECT forum_id, parent_id, forum_name, forum_type
			FROM ' . FORUMS_TABLE . '
			ORDER BY left_id ASC';
		$result = $db->sql_query($sql);
		$rows = array_column($db->sql_fetchrowset($result), null, 'forum_id');
		$db->sql_freeresult($result);

		$forums = array();

		foreach ($rows as $forum_id => $row)
		{
			if ((int) $row['forum_type'] === FORUM_POST)
			{
				$forums[(int) $forum_id] = array(
					'name'		=> (isset($rows[$row['parent_id']]) ? $rows[$row['parent_id']]['forum_name'] . ' › ' : '') . $row['forum_name'],
					'is_public'	=> in_array((int) $forum_id, $public_forums, true),
				);
			}
		}

		return $forums;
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
