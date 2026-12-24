<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\mentions;

use bryxfr\posttoolkit\counter_lock;

/**
 * Notifies the members mentioned in visible posts, within the hourly limit of each author.
 */
class notifier
{
	/** @var string Notification type */
	const TYPE = 'bryxfr.posttoolkit.notification.type.mention';

	/** @var string Cache name of the members an author notified in the last hour */
	const QUOTA_KEY = '_bryxfr_posttoolkit_mentions_quota_';

	/** @var int Length of the quota window, in seconds */
	const QUOTA_WINDOW = 3600;

	/** @var string Name of the lock around the notifications of the mentions of an author */
	const LOCK_KEY = '_bryxfr_posttoolkit_mentions_author_';

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\notification\manager */
	protected $notification_manager;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\notification\manager			$notification_manager
	 * @param \phpbb\user							$user
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\notification\manager $notification_manager, \phpbb\user $user)
	{
		$this->user = $user;
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
		$this->notification_manager = $notification_manager;
	}

	/**
	 * A post was written or edited.
	 *
	 * @param array	$post		Notification data of submit_post()
	 * @param bool	$edit		Whether the post was edited
	 * @param array	$mentioned	Members mentioned before the edit
	 * @return void
	 */
	public function submitted(array $post, $edit, array $mentioned = array())
	{
		$ids = array_slice(array_diff(parser::ids($post['post_text']), array((int) $post['poster_id'])), 0, max(1, (int) $this->config['bryxfr_posttoolkit_mentions_per_post']));

		if (!$ids && !$edit)
		{
			return;
		}

		// An edit sent twice at the same moment, with a double click for example, would notify the same members twice, or
		// withdraw the notifications that the other request is adding
		$lock = counter_lock::acquire($this->cache, self::LOCK_KEY . (int) $post['poster_id']);
		$old = $edit ? array_map('intval', array_keys($this->notification_manager->get_notified_users(self::TYPE, array('item_id' => (int) $post['post_id'])))) : array();

		if ($ids || $old)
		{
			$new = $this->quota((int) $post['poster_id'], array_diff($ids, $old, $mentioned));
			$post['bryxfr_posttoolkit_mentions_ids'] = array_values(array_intersect($ids, array_merge($old, $new)));

			if ($edit)
			{
				$this->notification_manager->update_notifications(self::TYPE, $post);
			}
			else if ($post['bryxfr_posttoolkit_mentions_ids'])
			{
				$this->notification_manager->add_notifications(self::TYPE, $post);
			}
		}

		$lock->release();
	}

	/**
	 * Members mentioned in the saved text of a visible post.
	 *
	 * @param int $post_id
	 * @return array User IDs
	 */
	public function mentioned($post_id)
	{
		$sql = 'SELECT post_text
			FROM ' . POSTS_TABLE . '
			WHERE post_id = ' . (int) $post_id . '
				AND post_visibility = ' . ITEM_APPROVED;
		$result = $this->db->sql_query($sql);
		$text = $this->db->sql_fetchfield('post_text');
		$this->db->sql_freeresult($result);

		return parser::ids($text);
	}

	/**
	 * Posts were approved by a moderator: they become visible and their mentions are notified.
	 *
	 * @param array $post_ids
	 * @return void
	 */
	public function approved(array $post_ids)
	{
		if (!$post_ids)
		{
			return;
		}

		$sql = 'SELECT p.post_id, p.topic_id, p.forum_id, p.poster_id, p.post_username, p.post_subject, p.post_text, p.post_time,
				t.topic_title, f.forum_name
			FROM ' . POSTS_TABLE . ' p, ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE ' . $this->db->sql_in_set('p.post_id', array_map('intval', $post_ids)) . '
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND t.topic_id = p.topic_id
				AND f.forum_id = p.forum_id';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			if (strpos($row['post_text'], '<' . parser::TAG . ' ') !== false)
			{
				$this->submitted($row, true);
			}
		}
		$this->db->sql_freeresult($result);
	}

	/**
	 * Posts were deleted.
	 *
	 * @param array $post_ids
	 * @return void
	 */
	public function forget(array $post_ids)
	{
		if ($post_ids)
		{
			$this->notification_manager->delete_notifications(self::TYPE, array_map('intval', $post_ids));
		}
	}

	/**
	 * The posts of a forum are about to be deleted with it.
	 *
	 * @param int $forum_id
	 * @return void
	 */
	public function forget_forum($forum_id)
	{
		$sql = 'SELECT DISTINCT n.item_id
			FROM ' . NOTIFICATIONS_TABLE . ' n, ' . POSTS_TABLE . ' p
			WHERE p.forum_id = ' . (int) $forum_id . '
				AND n.item_id = p.post_id
				AND n.notification_type_id = ' . (int) $this->notification_manager->get_notification_type_id(self::TYPE);
		$result = $this->db->sql_query($sql);
		$post_ids = array_column($this->db->sql_fetchrowset($result), 'item_id');
		$this->db->sql_freeresult($result);

		foreach (array_chunk($post_ids, 500) as $chunk)
		{
			$this->forget($chunk);
		}
	}

	/**
	 * Mention notifications marked read when the member marks topics, forums or the whole board read, or reads a
	 * topic up to its last post.
	 *
	 * @param string	$mode		all, topics (forums) or topic
	 * @param int|array	$forum_id	Forum IDs for topics
	 * @param int|array	$topic_id	Topic ID for topic
	 * @param int		$post_time	Notifications up to this time
	 * @param int		$user_id	Member, 0 for the current user
	 * @return void
	 */
	public function mark_read($mode, $forum_id, $topic_id, $post_time, $user_id)
	{
		$user_id = $user_id ?: (int) $this->user->data['user_id'];

		if ($user_id === ANONYMOUS)
		{
			return;
		}

		$post_time = $post_time ?: false;

		switch ($mode)
		{
			case 'all':
				$this->notification_manager->mark_notifications(self::TYPE, false, $user_id, $post_time);
			break;

			case 'topic':
				$this->notification_manager->mark_notifications_by_parent(self::TYPE, array_map('intval', (array) $topic_id), $user_id, $post_time);
			break;

			case 'topics':
				$this->mark_forums_read(array_map('intval', (array) $forum_id), $user_id, $post_time);
			break;
		}
	}

	/**
	 * Mention notifications of forums marked read: only the topics where the member has an unread mention are read
	 * from their notifications, instead of every topic of the forums.
	 *
	 * @param array		$forum_ids
	 * @param int		$user_id
	 * @param int|false	$post_time
	 * @return void
	 */
	protected function mark_forums_read(array $forum_ids, $user_id, $post_time)
	{
		if (!$forum_ids)
		{
			return;
		}

		$sql = 'SELECT DISTINCT n.item_parent_id
			FROM ' . NOTIFICATIONS_TABLE . ' n, ' . TOPICS_TABLE . ' t
			WHERE n.user_id = ' . (int) $user_id . '
				AND n.notification_read = 0
				AND n.notification_type_id = ' . (int) $this->notification_manager->get_notification_type_id(self::TYPE) . '
				AND t.topic_id = n.item_parent_id
				AND ' . $this->db->sql_in_set('t.forum_id', $forum_ids);
		$result = $this->db->sql_query($sql);
		$topic_ids = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$topic_ids[] = (int) $row['item_parent_id'];
		}
		$this->db->sql_freeresult($result);

		if ($topic_ids)
		{
			$this->notification_manager->mark_notifications_by_parent(self::TYPE, $topic_ids, $user_id, $post_time);
		}
	}

	/**
	 * Keeps the members an author may still notify this hour, and counts them.
	 *
	 * @param int	$user_id	Author
	 * @param array	$ids		Members to notify
	 * @return array
	 */
	protected function quota($user_id, array $ids)
	{
		if (!$ids)
		{
			return array();
		}

		$now = time();
		$key = self::QUOTA_KEY . $user_id;
		$lock = counter_lock::acquire($this->cache, $key);
		$sent = array_filter((array) $this->cache->get($key), function ($time) use ($now) {
			return $time > $now - self::QUOTA_WINDOW;
		});

		$ids = array_slice(array_values($ids), 0, max(0, (int) $this->config['bryxfr_posttoolkit_mentions_per_hour'] - count($sent)));
		if ($ids)
		{
			$this->cache->put($key, array_merge($sent, array_fill(0, count($ids), $now)), self::QUOTA_WINDOW);
		}

		$lock->release();

		return $ids;
	}
}
