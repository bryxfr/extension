<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\mentions;

/**
 * Notifies the members mentioned in visible posts, within the hourly limit of each author.
 */
class notifier
{
	/** @var string Notification type */
	const TYPE = 'bryxfr.mentions.notification.type.mention';

	/** @var string Cache name of the members an author notified in the last hour */
	const QUOTA_KEY = '_bryxfr_mentions_quota_';

	/** @var int Length of the quota window, in seconds */
	const QUOTA_WINDOW = 3600;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\notification\manager */
	protected $notification_manager;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\notification\manager			$notification_manager
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\notification\manager $notification_manager)
	{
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
	 * @return void
	 */
	public function submitted(array $post, $edit)
	{
		$ids = array_slice(array_diff(parser::ids($post['post_text']), array((int) $post['poster_id'])), 0, max(1, (int) $this->config['bryxfr_mentions_per_post']));
		$old = $edit ? array_map('intval', array_keys($this->notification_manager->get_notified_users(self::TYPE, array('item_id' => (int) $post['post_id'])))) : array();

		if (!$ids && !$old)
		{
			return;
		}

		$new = $this->quota((int) $post['poster_id'], array_diff($ids, $old));
		$post['bryxfr_mentions_ids'] = array_values(array_intersect($ids, array_merge($old, $new)));

		if ($edit)
		{
			$this->notification_manager->update_notifications(self::TYPE, $post);
		}
		else if ($post['bryxfr_mentions_ids'])
		{
			$this->notification_manager->add_notifications(self::TYPE, $post);
		}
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
		$sent = array_filter((array) $this->cache->get($key), function ($time) use ($now) {
			return $time > $now - self::QUOTA_WINDOW;
		});

		$ids = array_slice(array_values($ids), 0, max(0, (int) $this->config['bryxfr_mentions_per_hour'] - count($sent)));
		if ($ids)
		{
			$this->cache->put($key, array_merge($sent, array_fill(0, count($ids), $now)), self::QUOTA_WINDOW);
		}

		return $ids;
	}
}
