<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\content;

use bryxfr\aiassistant\members;

/**
 * Public topics close to a question, found with the search of phpBB, whichever one the board uses.
 */
class finder
{
	/** Topics read in the results of the search, and topics kept */
	const MAX_RESULTS = 50;
	const MAX_TOPICS = 4;

	/** Words of the title searched for */
	const MAX_WORDS = 8;

	/** Shortest word searched for */
	const MIN_LENGTH = 4;

	/** Characters kept of the first message of a topic */
	const EXCERPT = 700;

	/** @var members */
	protected $members;

	/** @var reader */
	protected $reader;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\event\dispatcher_interface */
	protected $dispatcher;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param members							$members
	 * @param reader							$reader
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\event\dispatcher_interface	$dispatcher
	 * @param \phpbb\user						$user
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(members $members, reader $reader, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\event\dispatcher_interface $dispatcher, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->members = $members;
		$this->reader = $reader;
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->dispatcher = $dispatcher;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Public topics close to another one.
	 *
	 * @param int		$topic_id	Topic left out of the results
	 * @param string	$title		Title of the topic, not escaped
	 * @return array title, url and excerpt of each topic; the excerpt is empty when its author did not accept the conditions
	 */
	public function similar($topic_id, $title)
	{
		$words = $this->words($title);
		$rows = $words ? $this->topics($this->search($words), $topic_id) : array();
		$scores = array();

		foreach ($rows as $index => $row)
		{
			$scores[$index] = 0;
			$subject = utf8_clean_string($this->reader->title($row['topic_title']));
			$text = utf8_clean_string($this->reader->plain($row['post_text'], reader::MAX_POST_CHARS));

			foreach ($words as $word)
			{
				$scores[$index] += (strpos($subject, $word) !== false ? 2 : 0) + (strpos($text, $word) !== false ? 1 : 0);
			}
		}

		// One common word in the text alone says little.
		$scores = array_filter($scores, function ($score) {
			return $score > 1;
		});
		arsort($scores);

		$best = array_slice(array_keys($scores), 0, self::MAX_TOPICS);
		$accepted = $this->members->accepted(array_column($rows, 'topic_poster'));
		$topics = array();

		foreach ($best as $index)
		{
			$row = $rows[$index];
			$topics[] = array(
				'title'		=> $this->reader->title($row['topic_title']),
				'url'		=> generate_board_url() . '/viewtopic.' . $this->php_ext . '?t=' . (int) $row['topic_id'],
				'excerpt'	=> in_array((int) $row['topic_poster'], $accepted, true) ? $this->reader->message($row['post_text'], self::EXCERPT) : '',
			);
		}

		return $topics;
	}

	/**
	 * Words of a title worth searching for, the longest first.
	 *
	 * @param string $title
	 * @return string[]
	 */
	protected function words($title)
	{
		$words = preg_split('/[^\p{L}\p{N}]+/u', utf8_clean_string($title), -1, PREG_SPLIT_NO_EMPTY);
		$words = array_filter(array_unique($words), function ($word) {
			return utf8_strlen($word) >= self::MIN_LENGTH;
		});
		usort($words, function ($one, $two) {
			return utf8_strlen($two) - utf8_strlen($one);
		});

		return array_slice($words, 0, self::MAX_WORDS);
	}

	/**
	 * Topics of the public forums that hold one of the words.
	 *
	 * @param string[] $words
	 * @return int[]
	 */
	protected function search(array $words)
	{
		$public = $this->reader->public_forums();
		$class = $this->config['search_type'];

		if (!$public || !class_exists($class))
		{
			return array();
		}

		$error = false;
		$search = new $class($error, $this->root_path, $this->php_ext, $this->auth, $this->config, $this->db, $this->user, $this->dispatcher);

		if ($error)
		{
			return array();
		}

		// The search engines of phpBB may take the words by reference. They stop the page above the limit of words of the
		// board, and one of them counts each Chinese or Japanese character as a word: no limit for these few words.
		$keywords = implode(' ', $words);
		$limit = $this->config['max_num_search_keywords'];
		$this->config['max_num_search_keywords'] = 0;

		try
		{
			$has_words = $search->split_keywords($keywords, 'any');
		}
		finally
		{
			$this->config['max_num_search_keywords'] = $limit;
		}

		if (!$has_words)
		{
			return array();
		}

		$topic_ids = array();
		$start = 0;
		$search->keyword_search(
			'topics',
			'all',
			'any',
			array('t' => 't.topic_last_post_time'),
			't',
			'd',
			0,
			$this->other_forums($public),
			'p.post_visibility = ' . ITEM_APPROVED,
			0,
			array(),
			'',
			$topic_ids,
			$start,
			self::MAX_RESULTS
		);

		return array_map('intval', $topic_ids);
	}

	/**
	 * Forums left out of the search.
	 *
	 * @param int[] $public
	 * @return int[]
	 */
	protected function other_forums(array $public)
	{
		$sql = 'SELECT forum_id
			FROM ' . FORUMS_TABLE . '
			WHERE ' . $this->db->sql_in_set('forum_id', $public, true);
		$result = $this->db->sql_query($sql);
		$forum_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'forum_id'));
		$this->db->sql_freeresult($result);

		return $forum_ids;
	}

	/**
	 * Topics with their first message. The forums are checked again: the results of a search may be kept for a while.
	 *
	 * @param int[]	$topic_ids
	 * @param int	$left_out	Topic left out
	 * @return array
	 */
	protected function topics(array $topic_ids, $left_out)
	{
		$topic_ids = array_diff($topic_ids, array((int) $left_out));

		if (!$topic_ids)
		{
			return array();
		}

		$sql = 'SELECT t.topic_id, t.topic_title, t.topic_poster, p.post_text
			FROM ' . TOPICS_TABLE . ' t, ' . POSTS_TABLE . ' p
			WHERE ' . $this->db->sql_in_set('t.topic_id', $topic_ids) . '
				AND ' . $this->db->sql_in_set('t.forum_id', $this->reader->public_forums()) . '
				AND t.topic_visibility = ' . ITEM_APPROVED . '
				AND p.post_id = t.topic_first_post_id';
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}
}
