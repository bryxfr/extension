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

use bryxfr\aiassistant\account;
use bryxfr\aiassistant\members;

/**
 * What the assistant may read on the board, as plain text.
 *
 * Only approved messages of members who accepted the conditions leave the board, without what they quote from others.
 * Hidden content, attachments, names of members and e-mail addresses never do.
 */
class reader
{
	/** Messages of a topic that are read: the first one and the latest */
	const MAX_POSTS = 20;

	/** Characters read in a message, and in a whole topic */
	const MAX_POST_CHARS = 6000;
	const MAX_TOPIC_CHARS = 24000;

	/** What replaces the start and the end of a quote of the assistant */
	const OWN_QUOTE = array('s' => '[you wrote]', 'e' => '[/you wrote]');

	/** @var account */
	protected $account;

	/** @var members */
	protected $members;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\textformatter\utils_interface */
	protected $text_utils;

	/** @var public_forums */
	protected $public_forums;

	/**
	 * Constructor
	 *
	 * @param account								$account
	 * @param members								$members
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\textformatter\utils_interface	$text_utils
	 */
	public function __construct(account $account, members $members, \phpbb\db\driver\driver_interface $db, \phpbb\textformatter\utils_interface $text_utils)
	{
		$this->account = $account;
		$this->members = $members;
		$this->db = $db;
		$this->text_utils = $text_utils;
		$this->public_forums = new public_forums($db);
	}

	/**
	 * A visible topic with the texts and the settings of its forum.
	 *
	 * @param int $topic_id
	 * @return array|null
	 */
	public function topic($topic_id)
	{
		$sql = 'SELECT t.topic_id, t.topic_title, t.topic_poster, t.topic_status, t.topic_first_post_id, t.topic_last_post_id, t.topic_last_poster_id, f.*
			FROM ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE t.topic_id = ' . (int) $topic_id . '
				AND t.topic_visibility = ' . ITEM_APPROVED . '
				AND f.forum_id = t.forum_id';
		$result = $this->db->sql_query($sql);
		$topic = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $topic ? $topic : null;
	}

	/**
	 * A forum that holds topics.
	 *
	 * @param int $forum_id
	 * @return array|null
	 */
	public function forum($forum_id)
	{
		$sql = 'SELECT *
			FROM ' . FORUMS_TABLE . '
			WHERE forum_id = ' . (int) $forum_id . '
				AND forum_type = ' . FORUM_POST;
		$result = $this->db->sql_query($sql);
		$forum = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $forum ? $forum : null;
	}

	/**
	 * Messages of a topic the assistant may read, in their order.
	 *
	 * @param array $topic
	 * @return array post_id, is_assistant, author (number of the member in the topic) and text of each message
	 */
	public function messages(array $topic)
	{
		$rows = $this->post_rows($topic);
		$accepted = $this->members->accepted(array_column($rows, 'poster_id'));
		$authors = $messages = array();
		$chars = 0;

		// From the latest one, so that a long topic loses its middle, not its end
		foreach (array_reverse($rows) as $row)
		{
			$poster_id = (int) $row['poster_id'];
			$is_assistant = $poster_id === $this->account->id();

			if (!$is_assistant && !in_array($poster_id, $accepted, true))
			{
				continue;
			}

			$text = $is_assistant ? $this->plain($row['post_text'], self::MAX_POST_CHARS) : $this->message($row['post_text'], self::MAX_POST_CHARS);
			$chars += utf8_strlen($text);

			if ($text === '' || ($messages && $chars > self::MAX_TOPIC_CHARS && (int) $row['post_id'] !== (int) $topic['topic_first_post_id']))
			{
				continue;
			}

			$messages[] = array(
				'post_id'		=> (int) $row['post_id'],
				'poster_id'		=> $poster_id,
				'is_assistant'	=> $is_assistant,
				'text'			=> $text,
			);
		}

		$messages = array_reverse($messages);

		foreach ($messages as $index => $message)
		{
			if (!$message['is_assistant'] && !isset($authors[$message['poster_id']]))
			{
				$authors[$message['poster_id']] = count($authors) + 1;
			}

			$messages[$index]['author'] = $message['is_assistant'] ? 0 : $authors[$message['poster_id']];
			unset($messages[$index]['poster_id']);
		}

		return $messages;
	}

	/**
	 * Texts of the forum of a topic: its name, its description and its rules.
	 *
	 * @param array $forum
	 * @return array name, description and rules, as plain text
	 */
	public function forum_texts(array $forum)
	{
		return array(
			'name'			=> $this->title($forum['forum_name']),
			'description'	=> $this->plain($forum['forum_desc'], self::MAX_POST_CHARS),
			'rules'			=> $this->plain($forum['forum_rules'], self::MAX_POST_CHARS),
		);
	}

	/**
	 * Forums that everybody can read without a password.
	 *
	 * @return int[]
	 */
	public function public_forums()
	{
		return $this->public_forums->ids();
	}

	/**
	 * Latest titles of a forum, so that the assistant does not write about the same subject again. Those that wait for a
	 * moderator are only read when the assistant wrote them.
	 *
	 * @param int $forum_id
	 * @param int $count
	 * @return string[]
	 */
	public function titles($forum_id, $count)
	{
		$sql = 'SELECT topic_title
			FROM ' . TOPICS_TABLE . '
			WHERE forum_id = ' . (int) $forum_id . '
				AND (topic_visibility = ' . ITEM_APPROVED . '
					OR (topic_visibility = ' . ITEM_UNAPPROVED . ' AND topic_poster = ' . (int) $this->account->id() . '))
			ORDER BY topic_time DESC';
		$result = $this->db->sql_query_limit($sql, $count);
		$titles = array_column($this->db->sql_fetchrowset($result), 'topic_title');
		$this->db->sql_freeresult($result);

		return array_map(array($this, 'title'), $titles);
	}

	/**
	 * Title without its HTML entities.
	 *
	 * @param string $title
	 * @return string
	 */
	public function title($title)
	{
		return $this->mask(html_entity_decode($title, ENT_QUOTES, 'UTF-8'));
	}

	/**
	 * Plain text of the message of a member, without what it quotes from other members: they may not have accepted the
	 * conditions.
	 *
	 * @param string	$text	As phpBB keeps it
	 * @param int		$chars	Characters kept
	 * @return string
	 */
	public function message($text, $chars)
	{
		$text = $this->valid($text);

		// A message that phpBB has not converted since version 3.1 is not XML
		if (preg_match('#^<[rt][ >]#', $text))
		{
			$text = $this->remove_quotes($text);
		}

		$text = $this->read($text);

		// Quotes left as text, as in such a message or in one without BBCodes: from the inner ones to the outer ones
		do
		{
			$text = preg_replace('#\[quote\b[^\]]*\](?:[^\[]++|\[(?!/?quote\b))*+\[/quote[^\]]*\]#i', '', $text, -1, $count);
		}
		while ($count);

		return $this->cut($text, $chars);
	}

	/**
	 * Message without its quotes. Those of the assistant stay, between marks of their own: quoting it is a way to call it.
	 *
	 * @param string $xml Message as phpBB keeps it
	 * @return string
	 */
	protected function remove_quotes($xml)
	{
		if (strpos($xml, '<QUOTE') === false)
		{
			return $xml;
		}

		$name = html_entity_decode($this->account->name(), ENT_QUOTES, 'UTF-8');
		$document = new \DOMDocument();
		$document->loadXML($xml, LIBXML_NONET | LIBXML_PARSEHUGE);
		$xpath = new \DOMXPath($document);

		foreach ($xpath->query('//QUOTE') as $quote)
		{
			if ($name === '' || $quote->getAttribute('author') !== $name)
			{
				$quote->parentNode->removeChild($quote);

				continue;
			}

			foreach ($quote->childNodes as $node)
			{
				if (isset(self::OWN_QUOTE[$node->nodeName]))
				{
					$node->textContent = self::OWN_QUOTE[$node->nodeName];
				}
			}
		}

		return $document->saveXML($document->documentElement);
	}

	/**
	 * Plain text of a text of the board, with its quotes.
	 *
	 * @param string	$text	As phpBB keeps it
	 * @param int		$chars	Characters kept
	 * @return string
	 */
	public function plain($text, $chars)
	{
		return $this->cut($this->read($this->valid($text)), $chars);
	}

	/**
	 * Text that XML can hold. phpBB keeps two characters that XML refuses, which come with the texts copied from some
	 * documents: because of one of them, the whole text would be lost.
	 *
	 * @param string $text As phpBB keeps it
	 * @return string
	 */
	public function valid($text)
	{
		return str_replace(array("\xEF\xBF\xBE", "\xEF\xBF\xBF"), '', $text);
	}

	/**
	 * Text as it was typed: hidden content, attachments, names of members and e-mail addresses are taken out.
	 *
	 * @param string $text As phpBB keeps it
	 * @return string
	 */
	protected function read($text)
	{
		// Hidden content, and the note that a moderator left in the message of a member. Not with a regular expression: it
		// fails on a long block, and the whole text would be lost
		foreach (array('hidden', 'mod') as $bbcode)
		{
			if (strpos($text, '<' . strtoupper($bbcode)) !== false)
			{
				$text = $this->text_utils->remove_bbcode($text, $bbcode);
			}
		}

		$text = preg_replace('#<ATTACHMENT\b[^>]*>.*?</ATTACHMENT>#s', '', $text);
		$text = preg_replace('#<MENTION\b[^>]*>.*?</MENTION>#s', '@member', $text);

		return $this->mask(preg_replace('/\[quote=[^\]]*\]/i', '[quote]', $this->text_utils->unparse($text)));
	}

	/**
	 * Beginning of a text.
	 *
	 * @param string	$text
	 * @param int		$chars	Characters kept
	 * @return string
	 */
	protected function cut($text, $chars)
	{
		return trim(utf8_strlen($text) > $chars ? utf8_substr($text, 0, $chars) . "\n[…]" : $text);
	}

	/**
	 * Text without e-mail addresses.
	 *
	 * @param string $text
	 * @return string
	 */
	protected function mask($text)
	{
		return preg_replace('/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u', '[e-mail]', $text);
	}

	/**
	 * First message of a topic and its latest ones, in their order.
	 *
	 * @param array $topic
	 * @return array
	 */
	protected function post_rows(array $topic)
	{
		$rows = array();
		$queries = array(
			array('AND post_id = ' . (int) $topic['topic_first_post_id'], 1),
			array('', self::MAX_POSTS),
		);

		foreach ($queries as list($where, $limit))
		{
			$sql = 'SELECT post_id, poster_id, post_text
				FROM ' . POSTS_TABLE . '
				WHERE topic_id = ' . (int) $topic['topic_id'] . '
					AND post_visibility = ' . ITEM_APPROVED . "
					$where
				ORDER BY post_time DESC, post_id DESC";
			$result = $this->db->sql_query_limit($sql, $limit);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$rows[(int) $row['post_id']] = $row;
			}
			$this->db->sql_freeresult($result);
		}

		ksort($rows);

		return array_values($rows);
	}
}
