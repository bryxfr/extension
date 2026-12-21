<?php
/**
 *
 * Reactions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\reactions;

/**
 * Reactions storage and rules: who may see or add a reaction, counters, latest members, most appreciated posts.
 */
class manager
{
	/** @var string Prefix of the settings */
	const CONFIG_PREFIX = 'bryxfr_reactions_';

	/** @var string Prefix of the cache entries */
	const CACHE_PREFIX = '_bryxfr_reactions_';

	/** @var int Lifetime of the most appreciated posts of a topic in the cache */
	const TOP_TTL = 300;

	/** @var array Reaction types and their emoji, in display order */
	const TYPES = array(
		'like'	=> '👍',
		'love'	=> '❤️',
		'laugh'	=> '😂',
		'wow'	=> '😮',
		'sad'	=> '😢',
		'angry'	=> '😠',
	);

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\event\dispatcher_interface */
	protected $dispatcher;

	/** @var \phpbb\notification\manager */
	protected $notifications;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth						$auth
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\event\dispatcher_interface		$dispatcher
	 * @param \phpbb\notification\manager			$notifications
	 * @param \phpbb\user							$user
	 * @param string								$table_prefix
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\event\dispatcher_interface $dispatcher, \phpbb\notification\manager $notifications, \phpbb\user $user, $table_prefix)
	{
		$this->auth = $auth;
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
		$this->dispatcher = $dispatcher;
		$this->notifications = $notifications;
		$this->user = $user;
		$this->table = $table_prefix . 'bryxfr_reactions';
	}

	/**
	 * Post with the topic and forum fields the rules need.
	 *
	 * @param int $post_id
	 * @return array|null
	 */
	public function post($post_id)
	{
		$sql = 'SELECT p.post_id, p.topic_id, p.forum_id, p.poster_id, p.post_subject, p.post_visibility,
				t.topic_status, t.topic_title, f.forum_status, f.forum_password
			FROM ' . POSTS_TABLE . ' p, ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE p.post_id = ' . (int) $post_id . '
				AND t.topic_id = p.topic_id
				AND f.forum_id = p.forum_id';
		$result = $this->db->sql_query($sql);
		$post = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $post ?: null;
	}

	/**
	 * Whether the current user may see the reactions of a post.
	 *
	 * @param array $post Row of post()
	 * @return bool
	 */
	public function can_view(array $post)
	{
		$forum_id = (int) $post['forum_id'];

		if (!$this->auth->acl_get('f_read', $forum_id))
		{
			return false;
		}

		if ((int) $post['post_visibility'] !== ITEM_APPROVED && !$this->auth->acl_get('m_approve', $forum_id))
		{
			return false;
		}

		return $post['forum_password'] === '' || $this->forum_password_given((int) $post['forum_id']);
	}

	/**
	 * Whether the current user may react to a post: members with the permission, never on their own posts, only on
	 * approved posts, and outside locked topics and forums unless they moderate the forum.
	 *
	 * @param array $post Fields poster_id, forum_id, post_visibility, topic_status and forum_status
	 * @return bool
	 */
	public function can_react(array $post)
	{
		if (empty($this->user->data['is_registered']) || !empty($this->user->data['is_bot']) || !$this->auth->acl_get('u_bryxfr_reactions'))
		{
			return false;
		}

		$forum_id = (int) $post['forum_id'];

		if ((int) $post['poster_id'] === (int) $this->user->data['user_id'] || (int) $post['post_visibility'] !== ITEM_APPROVED || !$this->auth->acl_get('f_read', $forum_id))
		{
			return false;
		}

		$locked = (int) $post['topic_status'] === ITEM_LOCKED || (int) $post['forum_status'] === ITEM_LOCKED;

		return !$locked || $this->auth->acl_get('m_', $forum_id);
	}

	/**
	 * Whether the current user made too many changes during the last minute. Counts this change otherwise.
	 *
	 * @return bool
	 */
	public function rate_limited()
	{
		$limit = (int) $this->config[self::CONFIG_PREFIX . 'rate'];
		if ($limit <= 0)
		{
			return false;
		}

		$key = self::CACHE_PREFIX . 'rate_' . (int) $this->user->data['user_id'];
		$now = time();
		$window = $this->cache->get($key);

		if (!is_array($window) || $window['start'] <= $now - 60)
		{
			$window = array('start' => $now, 'count' => 0);
		}

		if ($window['count'] >= $limit)
		{
			return true;
		}

		$window['count']++;
		$this->cache->put($key, $window, 60);

		return false;
	}

	/**
	 * Reaction of a member to a post.
	 *
	 * @param int $post_id
	 * @param int $user_id
	 * @return string Reaction type, empty when none
	 */
	public function get($post_id, $user_id)
	{
		$sql = 'SELECT reaction_type
			FROM ' . $this->table . '
			WHERE post_id = ' . (int) $post_id . '
				AND user_id = ' . (int) $user_id;
		$result = $this->db->sql_query($sql);
		$type = (string) $this->db->sql_fetchfield('reaction_type');
		$this->db->sql_freeresult($result);

		return $type;
	}

	/**
	 * Adds, changes or removes the reaction of the current user, then notifies the author and lets other
	 * extensions know.
	 *
	 * @param array		$post	Row of post()
	 * @param string	$type	Reaction type, empty to remove it
	 * @return string The former reaction type, empty when there was none
	 */
	public function set(array $post, $type)
	{
		$post_id = (int) $post['post_id'];
		$user_id = (int) $this->user->data['user_id'];
		$old = $this->get($post_id, $user_id);

		if ($old === $type)
		{
			return $old;
		}

		if ($type === '')
		{
			$sql = 'DELETE FROM ' . $this->table . '
				WHERE post_id = ' . (int) $post_id . '
					AND user_id = ' . (int) $user_id;
		}
		else if ($old === '')
		{
			$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', array(
				'post_id'		=> $post_id,
				'user_id'		=> $user_id,
				'reaction_type'	=> $type,
				'reaction_time'	=> time(),
			));
		}
		else
		{
			$sql = 'UPDATE ' . $this->table . '
				SET ' . $this->db->sql_build_array('UPDATE', array(
					'reaction_type'	=> $type,
					'reaction_time'	=> time(),
				)) . '
				WHERE post_id = ' . (int) $post_id . '
					AND user_id = ' . (int) $user_id;
		}
		$this->db->sql_query($sql);

		$this->cache->destroy(self::CACHE_PREFIX . 'top_' . (int) $post['topic_id']);
		$this->notify($post, $type);

		$poster_id = (int) $post['poster_id'];
		$new = $type;

		/**
		 * After a member added, changed or removed a reaction to a post.
		 *
		 * @event bryxfr.reactions.reaction_after
		 * @var int		post_id		Post
		 * @var int		poster_id	Author of the post
		 * @var int		user_id		Member who reacted
		 * @var string	old			Former reaction type, empty when there was none
		 * @var string	new			New reaction type, empty when the reaction was removed
		 * @since 1.0.0
		 */
		$vars = array('post_id', 'poster_id', 'user_id', 'old', 'new');
		extract($this->dispatcher->trigger_event('bryxfr.reactions.reaction_after', compact($vars)));

		return $old;
	}

	/**
	 * Number of reactions of each type to some posts.
	 *
	 * @param array $post_ids
	 * @return array [post_id => [type => count]]
	 */
	public function counts(array $post_ids)
	{
		$counts = array();
		if (!$post_ids)
		{
			return $counts;
		}

		$sql = 'SELECT post_id, reaction_type, COUNT(user_id) AS total
			FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('post_id', array_map('intval', $post_ids)) . '
			GROUP BY post_id, reaction_type';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$counts[(int) $row['post_id']][$row['reaction_type']] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		return $counts;
	}

	/**
	 * Reactions of a member to some posts.
	 *
	 * @param array	$post_ids
	 * @param int	$user_id
	 * @return array [post_id => type]
	 */
	public function own(array $post_ids, $user_id)
	{
		$own = array();
		if (!$post_ids || $user_id == ANONYMOUS)
		{
			return $own;
		}

		$sql = 'SELECT post_id, reaction_type
			FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('post_id', array_map('intval', $post_ids)) . '
				AND user_id = ' . (int) $user_id;
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$own[(int) $row['post_id']] = $row['reaction_type'];
		}
		$this->db->sql_freeresult($result);

		return $own;
	}

	/**
	 * Latest members who reacted to a post.
	 *
	 * @param int	$post_id
	 * @param int	$limit
	 * @return array Rows with user_id, username, user_colour and reaction_type
	 */
	public function latest($post_id, $limit)
	{
		$sql = 'SELECT r.user_id, r.reaction_type, u.username, u.user_colour
			FROM ' . $this->table . ' r, ' . USERS_TABLE . ' u
			WHERE r.post_id = ' . (int) $post_id . '
				AND u.user_id = r.user_id
			ORDER BY r.reaction_time DESC, r.user_id DESC';
		$result = $this->db->sql_query_limit($sql, (int) $limit);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * One page of the members who reacted to a post.
	 *
	 * @param int		$post_id
	 * @param string	$type	Only this reaction type, or all when empty
	 * @param int		$start
	 * @param int		$limit
	 * @return array Rows with user_id, username, user_colour, reaction_type and reaction_time
	 */
	public function who($post_id, $type, $start, $limit)
	{
		$sql = 'SELECT r.user_id, r.reaction_type, r.reaction_time, u.username, u.user_colour
			FROM ' . $this->table . ' r, ' . USERS_TABLE . ' u
			WHERE r.post_id = ' . (int) $post_id .
				(($type !== '') ? " AND r.reaction_type = '" . $this->db->sql_escape($type) . "'" : '') . '
				AND u.user_id = r.user_id
			ORDER BY r.reaction_time DESC, r.user_id DESC';
		$result = $this->db->sql_query_limit($sql, (int) $limit, (int) $start);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Most appreciated approved posts of a topic, kept a few minutes in the cache.
	 *
	 * @param int $topic_id
	 * @return array Rows with post_id, total, poster_id, post_username, post_time, username and user_colour
	 */
	public function top($topic_id)
	{
		$limit = (int) $this->config[self::CONFIG_PREFIX . 'top_count'];
		if ($limit <= 0)
		{
			return array();
		}

		$key = self::CACHE_PREFIX . 'top_' . (int) $topic_id;
		$top = $this->cache->get($key);
		if ($top !== false)
		{
			return $top;
		}

		$sql = 'SELECT r.post_id, COUNT(r.user_id) AS total
			FROM ' . $this->table . ' r, ' . POSTS_TABLE . ' p
			WHERE p.topic_id = ' . (int) $topic_id . '
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND r.post_id = p.post_id
			GROUP BY r.post_id
			ORDER BY total DESC, r.post_id ASC';
		$result = $this->db->sql_query_limit($sql, $limit);
		$totals = array();
		while ($row = $this->db->sql_fetchrow($result))
		{
			$totals[(int) $row['post_id']] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		$top = array();
		if ($totals)
		{
			$sql = 'SELECT p.post_id, p.poster_id, p.post_username, p.post_time, u.username, u.user_colour
				FROM ' . POSTS_TABLE . ' p, ' . USERS_TABLE . ' u
				WHERE ' . $this->db->sql_in_set('p.post_id', array_keys($totals)) . '
					AND u.user_id = p.poster_id';
			$result = $this->db->sql_query($sql);
			$posts = array();
			while ($row = $this->db->sql_fetchrow($result))
			{
				$posts[(int) $row['post_id']] = $row;
			}
			$this->db->sql_freeresult($result);

			foreach ($totals as $post_id => $total)
			{
				if (isset($posts[$post_id]))
				{
					$top[] = array_merge($posts[$post_id], array('total' => $total));
				}
			}
		}

		$this->cache->put($key, $top, self::TOP_TTL);

		return $top;
	}

	/**
	 * Forgets the reactions to deleted posts.
	 *
	 * @param array $post_ids
	 * @return void
	 */
	public function delete_posts(array $post_ids)
	{
		if (!$post_ids)
		{
			return;
		}

		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('post_id', array_map('intval', $post_ids));
		$this->db->sql_query($sql);
	}

	/**
	 * Forgets the reactions to the posts of deleted topics.
	 *
	 * @param array $topic_ids
	 * @return void
	 */
	public function delete_topics(array $topic_ids)
	{
		if (!$topic_ids)
		{
			return;
		}

		$sql = 'SELECT post_id
			FROM ' . POSTS_TABLE . '
			WHERE ' . $this->db->sql_in_set('topic_id', array_map('intval', $topic_ids));
		$result = $this->db->sql_query($sql);
		$post_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'post_id'));
		$this->db->sql_freeresult($result);

		$this->delete_posts($post_ids);
	}

	/**
	 * Forgets the reactions of deleted members.
	 *
	 * @param array $user_ids
	 * @return void
	 */
	public function delete_users(array $user_ids)
	{
		if (!$user_ids)
		{
			return;
		}

		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('user_id', array_map('intval', $user_ids));
		$this->db->sql_query($sql);
	}

	/**
	 * Notifies the author of a new reaction, or withdraws the notification once no reaction is left.
	 *
	 * @param array		$post
	 * @param string	$type New reaction type, empty when removed
	 * @return void
	 */
	protected function notify(array $post, $type)
	{
		$post_id = (int) $post['post_id'];

		if ($type === '')
		{
			if (!$this->counts(array($post_id)))
			{
				$this->notifications->delete_notifications(ext::NOTIFICATION_TYPE, $post_id);
			}

			return;
		}

		$latest = $this->latest($post_id, 3);
		$counts = $this->counts(array($post_id));
		$total = isset($counts[$post_id]) ? array_sum($counts[$post_id]) : 0;

		// One notification per post, renewed on each reaction so that it shows the latest members.
		$this->notifications->delete_notifications(ext::NOTIFICATION_TYPE, $post_id);
		$this->notifications->add_notifications(ext::NOTIFICATION_TYPE, array(
			'post_id'		=> $post_id,
			'topic_id'		=> (int) $post['topic_id'],
			'forum_id'		=> (int) $post['forum_id'],
			'poster_id'		=> (int) $post['poster_id'],
			'post_subject'	=> $post['post_subject'],
			'user_id'		=> (int) $this->user->data['user_id'],
			'reaction_type'	=> $type,
			'reactor_ids'	=> array_map('intval', array_column($latest, 'user_id')),
			'total'			=> $total,
		));
	}

	/**
	 * Whether the current session gave the password of a protected forum.
	 *
	 * @param int $forum_id
	 * @return bool
	 */
	protected function forum_password_given($forum_id)
	{
		$sql = 'SELECT forum_id
			FROM ' . FORUMS_ACCESS_TABLE . '
			WHERE forum_id = ' . (int) $forum_id . '
				AND user_id = ' . (int) $this->user->data['user_id'] . "
				AND session_id = '" . $this->db->sql_escape($this->user->session_id) . "'";
		$result = $this->db->sql_query($sql);
		$given = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $given;
	}
}
