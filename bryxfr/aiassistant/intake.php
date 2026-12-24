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

use bryxfr\aiassistant\content\reader;

/**
 * Decides which messages the assistant answers, and says why when it does not.
 */
class intake
{
	/** Reasons not to answer a member, also the end of their language keys */
	const NO_PERMISSION = 'PERMISSION';
	const MINOR = 'MINOR';
	const CONDITIONS = 'CONDITIONS';
	const LIMIT = 'LIMIT';

	/** A member who did not call the assistant and may accept its conditions */
	const OFFER = 'OFFER';

	/** Seconds left to the browser of the member before the scheduled task runs the job */
	const HEAD_START = 60;

	/** A topic without a reply is answered during these days after the chosen delay: older ones are left alone */
	const UNANSWERED_DAYS = 3;

	/** Topics without a reply answered at each run of the scheduled task */
	const UNANSWERED_TOPICS = 3;

	/** @var account */
	protected $account;

	/** @var answers */
	protected $answers;

	/** @var jobs */
	protected $jobs;

	/** @var members */
	protected $members;

	/** @var reader */
	protected $reader;

	/** @var settings */
	protected $settings;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\textformatter\utils_interface */
	protected $text_utils;

	/**
	 * Constructor
	 *
	 * @param account								$account
	 * @param jobs									$jobs
	 * @param members								$members
	 * @param reader								$reader
	 * @param settings								$settings
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\textformatter\utils_interface	$text_utils
	 */
	public function __construct(account $account, jobs $jobs, members $members, reader $reader, settings $settings, \phpbb\db\driver\driver_interface $db, \phpbb\textformatter\utils_interface $text_utils)
	{
		$this->account = $account;
		$this->jobs = $jobs;
		$this->members = $members;
		$this->reader = $reader;
		$this->settings = $settings;
		$this->db = $db;
		$this->text_utils = $text_utils;
		$this->answers = new answers($settings, $reader);
	}

	/**
	 * When the assistant answers in a forum.
	 *
	 * @param int $forum_id
	 * @return int One of the choices of the answers class
	 */
	public function mode($forum_id)
	{
		$mode = $this->settings->ready() ? $this->answers->mode((int) $forum_id) : answers::NEVER;

		return $mode !== answers::NEVER && $this->account->row() ? $mode : answers::NEVER;
	}

	/**
	 * Adds the answer to a visible message to the queue, when the assistant has to answer it.
	 *
	 * @param int $post_id
	 * @param int $author_id	Only when the message is from this member, 0 for any author
	 * @return void
	 */
	public function receive($post_id, $author_id = 0)
	{
		$post = $this->post($post_id);
		$request = $post && (!$author_id || (int) $post['poster_id'] === $author_id) ? $this->request($post) : null;

		if ($request && $this->objection((int) $post['poster_id']) === '')
		{
			$this->jobs->add($request['type'], array(
				'forum_id'	=> (int) $post['forum_id'],
				'topic_id'	=> (int) $post['topic_id'],
				'post_id'	=> (int) $post['post_id'],
				'user_id'	=> (int) $post['poster_id'],
				'job_key'	=> $request['key'],
			));
			$this->settings->wake(time() + self::HEAD_START);
		}
	}

	/**
	 * Adds the topics nobody has answered to the queue.
	 *
	 * @return void
	 */
	public function receive_unanswered()
	{
		$delay = (int) $this->settings->get('answer_delay') * 3600;
		$forum_ids = $this->answers->forums(answers::UNANSWERED);

		if (!$delay || !$forum_ids)
		{
			return;
		}

		$sql = 'SELECT topic_id, forum_id, topic_poster, topic_first_post_id
			FROM ' . TOPICS_TABLE . '
			WHERE ' . $this->db->sql_in_set('forum_id', $forum_ids) . '
				AND topic_visibility = ' . ITEM_APPROVED . '
				AND topic_status = ' . ITEM_UNLOCKED . '
				AND topic_type = ' . POST_NORMAL . '
				AND topic_posts_approved = 1
				AND topic_poster <> ' . (int) $this->account->id() . '
				AND topic_time <= ' . (time() - $delay) . '
				AND topic_time > ' . (time() - $delay - self::UNANSWERED_DAYS * 86400) . '
			ORDER BY topic_time ASC';
		$result = $this->db->sql_query($sql);
		$topics = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if (!$topics)
		{
			return;
		}

		$known = $this->jobs->known_topics(array_map('intval', array_column($topics, 'topic_id')));
		$accepted = $this->members->accepted(array_column($topics, 'topic_poster'));
		$added = 0;

		foreach ($topics as $topic)
		{
			if ($added === self::UNANSWERED_TOPICS)
			{
				break;
			}

			$poster_id = (int) $topic['topic_poster'];

			if (in_array((int) $topic['topic_id'], $known, true) || !in_array($poster_id, $accepted, true) || $this->objection($poster_id) !== '')
			{
				continue;
			}

			$this->jobs->add(jobs::QUESTION, array(
				'forum_id'	=> (int) $topic['forum_id'],
				'topic_id'	=> (int) $topic['topic_id'],
				'post_id'	=> (int) $topic['topic_first_post_id'],
				'user_id'	=> $poster_id,
				'job_key'	=> task\question::UNASKED,
			));
			$added++;
		}
	}

	/**
	 * Why the assistant does not answer a member.
	 *
	 * @param int $user_id
	 * @return string One of the constants above, empty when it answers
	 */
	public function objection($user_id)
	{
		if (!$this->members->may_use($user_id))
		{
			return self::NO_PERMISSION;
		}

		if (!$this->members->has_accepted($user_id))
		{
			return $this->members->is_minor($user_id) ? self::MINOR : self::CONDITIONS;
		}

		return $this->jobs->asked_today($user_id) >= (int) $this->settings->get('daily_limit') ? self::LIMIT : '';
	}

	/**
	 * What to tell a member who reads a topic.
	 *
	 * @param array	$topic		Row of the topic
	 * @param int	$user_id
	 * @return array|null job (array or null) and objection (string)
	 */
	public function state(array $topic, $user_id)
	{
		$job = $this->jobs->of_topic((int) $topic['topic_id']);

		if ($job && in_array((int) $job['job_status'], array(jobs::WAITING, jobs::RUNNING), true))
		{
			return array('job' => $job, 'objection' => '');
		}

		if ((int) $topic['topic_last_poster_id'] !== (int) $user_id)
		{
			return null;
		}

		if ($job && (int) $job['post_id'] === (int) $topic['topic_last_post_id'])
		{
			return (int) $job['job_status'] === jobs::FAILED && $job['job_key'] === '' ? array('job' => $job, 'objection' => '') : null;
		}

		$post = $this->post((int) $topic['topic_last_post_id']);

		$request = $post ? $this->request($post) : null;

		if (!$request)
		{
			return null;
		}

		$objection = $this->objection($user_id);

		// A member who did not call the assistant only hears about its conditions.
		if ($request['key'] !== '')
		{
			$objection = $objection === self::CONDITIONS ? self::OFFER : '';
		}

		return $objection === '' ? null : array('job' => null, 'objection' => $objection);
	}

	/**
	 * Latest message of a topic.
	 *
	 * @param int $topic_id
	 * @return int
	 */
	public function last_post($topic_id)
	{
		$topic = $this->reader->topic($topic_id);

		return $topic ? (int) $topic['topic_last_post_id'] : 0;
	}

	/**
	 * Kind of answer a message asks for.
	 *
	 * @param array $post
	 * @return array|null type and key of the job, null when the assistant has nothing to answer
	 */
	protected function request(array $post)
	{
		if ((int) $post['poster_id'] === $this->account->id() || (int) $post['topic_status'] !== ITEM_UNLOCKED)
		{
			return null;
		}

		$mode = $this->mode((int) $post['forum_id']);

		if ($mode === answers::NEVER)
		{
			return null;
		}

		if ($mode === answers::MESSAGES)
		{
			return array('type' => jobs::DISCUSSION, 'key' => '');
		}

		if ($this->calls($post['post_text']))
		{
			return array('type' => jobs::QUESTION, 'key' => '');
		}

		$keys = array(
			answers::QUESTIONS	=> task\question::NEW_QUESTION,
			answers::TOPICS		=> task\question::NEW_TOPIC,
		);
		$is_new_topic = (int) $post['post_id'] === (int) $post['topic_first_post_id'] && (int) $post['topic_type'] === POST_NORMAL;

		return $is_new_topic && isset($keys[$mode]) ? array('type' => jobs::QUESTION, 'key' => $keys[$mode]) : null;
	}

	/**
	 * Whether a message calls the assistant: its name after an @, or a quote of what it wrote. Its name inside the quote of
	 * another message does not count.
	 *
	 * @param string $text As phpBB keeps it
	 * @return bool
	 */
	protected function calls($text)
	{
		$name = html_entity_decode($this->account->name(), ENT_QUOTES, 'UTF-8');

		if ($name === '')
		{
			return false;
		}

		$text = $this->reader->valid($text);
		$outside = $this->text_utils->unparse($this->text_utils->remove_bbcode($text, 'quote'));

		return preg_match('/(?<![\p{L}\p{N}_])@"?' . preg_quote($name, '/') . '(?![\p{L}\p{N}_])/iu', $outside)
			|| in_array($name, $this->text_utils->get_outermost_quote_authors($text), true);
	}

	/**
	 * A visible message with the state of its topic.
	 *
	 * @param int $post_id
	 * @return array|null
	 */
	protected function post($post_id)
	{
		$sql = 'SELECT p.post_id, p.topic_id, p.forum_id, p.poster_id, p.post_text, t.topic_status, t.topic_type, t.topic_first_post_id
			FROM ' . POSTS_TABLE . ' p, ' . TOPICS_TABLE . ' t
			WHERE p.post_id = ' . (int) $post_id . '
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND t.topic_id = p.topic_id';
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? $row : null;
	}
}
