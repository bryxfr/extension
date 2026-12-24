<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\urls;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Titles of the readable addresses during the request: forums and groups read at once, topics given by the lists
 * (forum, search, topic) or read one by one (TOPIC_LOOKUPS at most, then number alone, redirected to the title later),
 * posts of the topic page (topic and offset). A forum name or topic title read here is only given to a reader allowed
 * to see it (f_list, f_read, and m_approve for an unapproved topic), or when a guest is, otherwise the number alone; the
 * name of a hidden group is never written. A title has the same words for every reader: the sitemap is written once for all.
 */
class names
{
	/** Topics read one by one at most per request. */
	const TOPIC_LOOKUPS = 50;

	/** @var array|null forum_id => name */
	private $forums;

	/** @var array|null group_id => array(name, type) */
	private $groups;

	/** @var array topic_id => title */
	private $topics = array();

	/** @var array post_id => array('topic' => id, 'start' => offset) */
	private $posts = array();

	/** @var array topic_id => forum_id of the topics read one by one */
	private $topic_forums = array();

	/** @var int */
	private $lookups = 0;

	/** @var array|null forum_id => permissions, of the forums that a guest can list */
	private $guest_forums;

	/** @var \phpbb\db\driver\driver_interface */
	private $db;

	/** @var \phpbb\auth\auth */
	private $auth;

	/** @var \phpbb\cache\service|null */
	private $cache;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface	$db		Database
	 * @param \phpbb\auth\auth					$auth	Permissions of the current user
	 * @param \phpbb\cache\service|null			$cache	Censored words; null until the cache is purged after an update
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db, \phpbb\auth\auth $auth, ?\phpbb\cache\service $cache = null)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->cache = $cache;
	}

	/**
	 * Raw title of a forum, topic or group, or topic and offset of a post.
	 *
	 * @param string $type	forum, topic, group or post
	 * @param int $id		Id
	 * @return string|array|null Title ('' when unknown or not allowed), or for a post array('topic', 'start') or null
	 */
	public function get(string $type, int $id)
	{
		switch ($type)
		{
			case 'forum':
				return $this->auth->acl_get('f_list', $id) || isset($this->guest_forums()[$id]) ? ($this->forums()[$id] ?? '') : '';

			case 'group':
				// Group whose page is not shown to the reader: number alone, its name is never written in an address.
				return $this->group_public($id) ? ($this->groups()[$id][0] ?? '') : '';

			case 'topic':
				return $this->censored($this->topic($id));

			case 'post':
				return $this->posts[$id] ?? null;
		}

		return '';
	}

	/**
	 * Existing group whose page is shown to the reader: not a hidden one, nor any group without the permission that
	 * phpBB asks for on the pages of the groups (otherwise the requested address is kept).
	 *
	 * @param int $id	Group id
	 * @return bool
	 */
	public function group_public(int $id): bool
	{
		$group = $this->groups()[$id] ?? null;

		return $group !== null && (int) $group[1] !== GROUP_HIDDEN && $this->auth->acl_gets('u_viewprofile', 'a_user', 'a_useradd', 'a_userdel');
	}

	/**
	 * Topics of a list shown to the reader.
	 *
	 * @param array $rows	Topic rows (topic_id, topic_title, topic_moved_id)
	 * @return void
	 */
	public function register_topics(array $rows): void
	{
		foreach ($rows as $row)
		{
			if (!is_array($row) || !isset($row['topic_id'], $row['topic_title']))
			{
				continue;
			}
			// A shadow topic does not give the title of the moved topic, whose forum may be forbidden to the reader:
			// that one is read with a permission check (topic()).
			if (empty($row['topic_moved_id']))
			{
				$this->topics[(int) $row['topic_id']] = (string) $row['topic_title'];
			}
		}
	}

	/**
	 * Posts of the page of a topic.
	 *
	 * @param array $post_ids	Post ids
	 * @param int $topic_id		Topic id
	 * @param int $start		Offset of the page
	 * @return void
	 */
	public function register_posts(array $post_ids, int $topic_id, int $start): void
	{
		foreach ($post_ids as $post_id)
		{
			$this->posts[(int) $post_id] = array('topic' => $topic_id, 'start' => $start);
		}
	}

	/**
	 * Title of a topic, read once and only given to a reader allowed to see it.
	 *
	 * @param int $id	Topic id
	 * @return string
	 */
	private function topic(int $id): string
	{
		if (!array_key_exists($id, $this->topics))
		{
			if ($this->lookups >= self::TOPIC_LOOKUPS)
			{
				return '';
			}
			$this->lookups++;
			$result = $this->db->sql_query('SELECT t.topic_title, t.forum_id, t.topic_visibility, f.forum_password
				FROM ' . TOPICS_TABLE . ' t
				LEFT JOIN ' . FORUMS_TABLE . ' f ON (f.forum_id = t.forum_id)
				WHERE t.topic_id = ' . (int) $id);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			$this->topics[$id] = $row === false ? '' : (string) $row['topic_title'];
			$this->topic_forums[$id] = $row === false ? 0 : (int) $row['forum_id'];

			// Unapproved or soft deleted topic: title only for readers who can see it (m_approve). Forum with a password: its
			// topics are registered by the pages that show them, once the password is given.
			if ($row !== false && ((string) $row['forum_password'] !== ''
				|| ((int) $row['topic_visibility'] !== ITEM_APPROVED && !$this->auth->acl_get('m_approve', (int) $row['forum_id']))))
			{
				$this->topics[$id] = '';
			}
		}

		if (isset($this->topic_forums[$id]) && !$this->auth->acl_get('f_read', $this->topic_forums[$id]))
		{
			return '';
		}

		return $this->topics[$id];
	}

	/**
	 * Title as a guest reads it on the page of the topic, even for a member who turned the word censor off.
	 *
	 * @param string $title	Topic title
	 * @return string
	 */
	private function censored(string $title): string
	{
		if ($this->cache === null)
		{
			return function_exists('censor_text') ? censor_text($title) : $title;
		}
		$words = $title !== '' ? $this->cache->obtain_word_list() : array();

		return $words ? (string) preg_replace($words['match'], $words['replace'], $title) : $title;
	}

	/**
	 * Forums that a guest can list, read once: their names are no secret for a member who does not see them.
	 *
	 * @return array
	 */
	private function guest_forums(): array
	{
		if ($this->guest_forums === null)
		{
			$this->guest_forums = $this->auth->acl_get_list(ANONYMOUS, 'f_list');
		}

		return $this->guest_forums;
	}

	/**
	 * Forum names, read once.
	 *
	 * @return array
	 */
	private function forums(): array
	{
		if ($this->forums === null)
		{
			$this->forums = array();
			$result = $this->db->sql_query('SELECT forum_id, forum_name FROM ' . FORUMS_TABLE);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->forums[(int) $row['forum_id']] = (string) $row['forum_name'];
			}
			$this->db->sql_freeresult($result);
		}

		return $this->forums;
	}

	/**
	 * Group names and types, read once.
	 *
	 * @return array
	 */
	private function groups(): array
	{
		if ($this->groups === null)
		{
			$this->groups = array();
			$result = $this->db->sql_query('SELECT group_id, group_name, group_type FROM ' . GROUPS_TABLE);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->groups[(int) $row['group_id']] = array((string) $row['group_name'], (int) $row['group_type']);
			}
			$this->db->sql_freeresult($result);
		}

		return $this->groups;
	}
}
