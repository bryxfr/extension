<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\reactions;

use bryxfr\membertoolkit\ext;
use bryxfr\membertoolkit\features;

/**
 * Reactions storage and rules: who may see or add a reaction, counters, latest members, most appreciated posts.
 */
class manager
{
	/** @var string Prefix of the settings */
	public const CONFIG_PREFIX = features::REACTIONS . '_';

	/** @var string Prefix of the cache entries */
	public const CACHE_PREFIX = '_bryxfr_mtk_reactions_';

	/** @var int Lifetime of the most appreciated posts of a topic in the cache */
	public const TOP_TTL = 300;

	/** @var int Time during which a member who reacts again to a post does not make phpBB send another e-mail */
	public const TOLD_TTL = 86400;

	/** @var int Posts remembered for that, per member */
	public const TOLD_MAX = 500;

	/** @var int Reactions a post needs to be listed among the most appreciated posts */
	public const TOP_MIN_REACTIONS = 2;

	/** @var string Results of a change: added, changed, removed, or nothing done (double click, concurrent request) */
	public const ADDED = 'added';
	public const CHANGED = 'changed';
	public const REMOVED = 'removed';
	public const UNCHANGED = 'unchanged';

	/** @var array Reaction types and their emoji, in display order */
	public const TYPES = array(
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
		$this->table = $table_prefix . 'bryxfr_mtk_reactions';
	}

	/**
	 * Name of the table of the reactions.
	 *
	 * @return string
	 */
	public function table()
	{
		return $this->table;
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
	 * Whether the current user may react to a post: members with the permission, in their own session, never on
	 * their own posts, only on approved posts, and outside locked topics and forums unless they moderate the forum.
	 *
	 * @param array $post Fields poster_id, forum_id, post_visibility, topic_status and forum_status
	 * @return bool
	 */
	public function can_react(array $post)
	{
		// Never while testing the permissions of another member: the reaction would be theirs
		if (empty($this->user->data['is_registered']) || !empty($this->user->data['is_bot']) || !empty($this->user->data['user_perm_from'])
			|| !$this->auth->acl_get('u_bryxfr_membertoolkit_react'))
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

		$name = 'rate_' . (int) $this->user->data['user_id'];
		$key = self::CACHE_PREFIX . $name;
		$now = time();

		$lock = $this->lock($name);
		$window = $this->cache->get($key);

		if (!is_array($window) || $window['start'] <= $now - 60)
		{
			$window = array('start' => $now, 'count' => 0);
		}

		$limited = $window['count'] >= $limit;

		if (!$limited)
		{
			$window['count']++;
			$this->cache->put($key, $window, 60);
		}

		$lock->release();

		return $limited;
	}

	/**
	 * Waits for the other requests that read and write the same data at the same moment.
	 *
	 * @param string $name
	 * @return \phpbb\lock\flock To release once the data is written
	 */
	protected function lock($name)
	{
		// The lock has a file of its own, as the cache already locks the one of its entry to write it
		$lock = new \phpbb\lock\flock($this->cache->cache_dir . 'data' . self::CACHE_PREFIX . $name . '_count');

		// The dummy cache of phpBB has no folder
		if ($this->cache->cache_dir !== '')
		{
			$lock->acquire();
		}

		return $lock;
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
	 * extensions know. Each query only applies to the reaction read just before, so that a double click or two
	 * concurrent requests change it once.
	 *
	 * @param array		$post	Row of post()
	 * @param string	$type	Reaction type, empty to remove it
	 * @return string self::ADDED, self::CHANGED, self::REMOVED or self::UNCHANGED
	 */
	public function set(array $post, $type)
	{
		$post_id = (int) $post['post_id'];
		$user_id = (int) $this->user->data['user_id'];
		$old = $this->get($post_id, $user_id);

		if ($old === $type)
		{
			return self::UNCHANGED;
		}

		$where = ' WHERE post_id = ' . (int) $post_id . '
				AND user_id = ' . (int) $user_id . "
				AND reaction_type = '" . $this->db->sql_escape($old) . "'";

		if ($type === '')
		{
			$status = self::REMOVED;
			$this->db->sql_query('DELETE FROM ' . $this->table . $where);
		}
		else if ($old === '')
		{
			// A concurrent insert hits the primary key: nothing more to do
			$status = self::ADDED;
			$this->db->sql_return_on_error(true);
			$this->db->sql_query('INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', array(
				'post_id'		=> $post_id,
				'user_id'		=> $user_id,
				'reaction_type'	=> $type,
				'reaction_time'	=> time(),
			)));
			$this->db->sql_return_on_error(false);
		}
		else
		{
			$status = self::CHANGED;
			$this->db->sql_query('UPDATE ' . $this->table . '
				SET ' . $this->db->sql_build_array('UPDATE', array(
					'reaction_type'	=> $type,
					'reaction_time'	=> time(),
				)) . $where);
		}

		if ($this->db->sql_affectedrows() < 1)
		{
			return self::UNCHANGED;
		}

		$this->cache->destroy(self::CACHE_PREFIX . 'totals_' . (int) $post['topic_id']);
		$this->notify($post, $status);

		$poster_id = (int) $post['poster_id'];
		$new = $type;

		/**
		 * After a member added, changed or removed a reaction to a post.
		 *
		 * @event bryxfr.membertoolkit.reaction_after
		 * @var int		post_id		Post
		 * @var int		poster_id	Author of the post
		 * @var int		user_id		Member who reacted
		 * @var string	old			Former reaction type, empty when there was none
		 * @var string	new			New reaction type, empty when the reaction was removed
		 * @since 1.0.0
		 */
		$vars = array('post_id', 'poster_id', 'user_id', 'old', 'new');
		extract($this->dispatcher->trigger_event('bryxfr.membertoolkit.reaction_after', compact($vars)));

		return $status;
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
	 * Latest members who reacted to each of some posts, read with one query.
	 *
	 * @param array	$post_ids
	 * @param int	$limit	Members kept for each reaction of a post
	 * @return array [post_id => rows of latest()]
	 */
	public function latest_by_post(array $post_ids, $limit)
	{
		$latest = $kept = array();
		if (!$post_ids)
		{
			return $latest;
		}

		$sql = 'SELECT r.post_id, r.user_id, r.reaction_type, u.username, u.user_colour
			FROM ' . $this->table . ' r, ' . USERS_TABLE . ' u
			WHERE ' . $this->db->sql_in_set('r.post_id', array_map('intval', $post_ids)) . '
				AND u.user_id = r.user_id
			ORDER BY r.reaction_time DESC, r.user_id DESC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$post_id = (int) $row['post_id'];
			$type = $row['reaction_type'];
			$kept[$post_id][$type] = isset($kept[$post_id][$type]) ? $kept[$post_id][$type] + 1 : 1;

			if ($kept[$post_id][$type] <= $limit)
			{
				$latest[$post_id][] = $row;
			}
		}
		$this->db->sql_freeresult($result);

		return $latest;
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
	 * Most appreciated approved posts of a topic (at least self::TOP_MIN_REACTIONS reactions), without those of the members
	 * that the current user ignores, as phpBB folds their posts. Only the numbers of reactions are kept a few minutes in the
	 * cache: a post edited, deleted or moved since is never shown as it was.
	 *
	 * @param int $topic_id
	 * @return array Rows with post_id, total, poster_id, post_username, post_time, post_subject, post_text,
	 *               bbcode_uid, username and user_colour
	 */
	public function top($topic_id)
	{
		$limit = (int) $this->config[self::CONFIG_PREFIX . 'top_count'];
		if ($limit <= 0)
		{
			return array();
		}

		$totals = $this->totals((int) $topic_id, $limit);
		if (!$totals)
		{
			return array();
		}

		$sql = $this->db->sql_build_query('SELECT', array(
			'SELECT'	=> 'p.post_id, p.poster_id, p.post_username, p.post_time, p.post_subject, p.post_text, p.bbcode_uid, u.username, u.user_colour',
			'FROM'		=> array(
				POSTS_TABLE	=> 'p',
				USERS_TABLE	=> 'u',
			),
			'LEFT_JOIN'	=> array(
				array(
					'FROM'	=> array(ZEBRA_TABLE => 'z'),
					'ON'	=> 'z.user_id = ' . (int) $this->user->data['user_id'] . '
						AND z.zebra_id = p.poster_id
						AND z.foe = 1',
				),
			),
			'WHERE'		=> $this->db->sql_in_set('p.post_id', array_keys($totals)) . '
				AND p.topic_id = ' . (int) $topic_id . '
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND u.user_id = p.poster_id
				AND z.zebra_id IS NULL',
		));
		$result = $this->db->sql_query($sql);
		$posts = array();
		while ($row = $this->db->sql_fetchrow($result))
		{
			$posts[(int) $row['post_id']] = $row;
		}
		$this->db->sql_freeresult($result);

		$top = array();
		foreach ($totals as $post_id => $total)
		{
			if (isset($posts[$post_id]))
			{
				$top[] = array_merge($posts[$post_id], array('total' => $total));
			}
		}

		return $top;
	}

	/**
	 * Number of reactions of the most appreciated posts of a topic, from the cache when it has them.
	 *
	 * @param int $topic_id
	 * @param int $limit	Posts read at most
	 * @return array post_id => number of reactions, most appreciated first
	 */
	protected function totals($topic_id, $limit)
	{
		$key = self::CACHE_PREFIX . 'totals_' . (int) $topic_id;
		$totals = $this->cache->get($key);
		if ($totals !== false)
		{
			return $totals;
		}

		$sql = 'SELECT r.post_id, COUNT(r.user_id) AS total
			FROM ' . $this->table . ' r, ' . POSTS_TABLE . ' p
			WHERE p.topic_id = ' . (int) $topic_id . '
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND r.post_id = p.post_id
			GROUP BY r.post_id
			HAVING COUNT(r.user_id) >= ' . self::TOP_MIN_REACTIONS . '
			ORDER BY total DESC, r.post_id ASC';
		$result = $this->db->sql_query_limit($sql, (int) $limit);
		$totals = array();
		while ($row = $this->db->sql_fetchrow($result))
		{
			$totals[(int) $row['post_id']] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		$this->cache->put($key, $totals, self::TOP_TTL);

		return $totals;
	}

	/**
	 * Forgets the reactions to deleted posts and the notifications about them.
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

		$post_ids = array_map('intval', $post_ids);

		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('post_id', $post_ids);
		$this->db->sql_query($sql);

		// Notifications of the authors about these posts go too
		$this->withdraw($post_ids);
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
	 * Forgets the reactions to the posts of a deleted forum.
	 *
	 * @param int $forum_id
	 * @return void
	 */
	public function delete_forum($forum_id)
	{
		$sql = 'SELECT DISTINCT r.post_id
			FROM ' . $this->table . ' r, ' . POSTS_TABLE . ' p
			WHERE p.forum_id = ' . (int) $forum_id . '
				AND r.post_id = p.post_id';
		$result = $this->db->sql_query($sql);
		$post_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'post_id'));
		$this->db->sql_freeresult($result);

		foreach (array_chunk($post_ids, 500) as $chunk)
		{
			$this->delete_posts($chunk);
		}
	}

	/**
	 * Forgets the reactions of deleted members, and brings the notifications about them up to date.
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

		$in = $this->db->sql_in_set('user_id', array_map('intval', $user_ids));

		$sql = 'SELECT DISTINCT post_id
			FROM ' . $this->table . '
			WHERE ' . $in;
		$result = $this->db->sql_query($sql);
		$post_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'post_id'));
		$this->db->sql_freeresult($result);

		$this->db->sql_query('DELETE FROM ' . $this->table . ' WHERE ' . $in);

		foreach (array_chunk($post_ids, 500) as $chunk)
		{
			$alone = array_diff($chunk, array_keys($this->counts($chunk)));
			if ($alone)
			{
				$this->withdraw(array_values($alone));
			}

			// The unread notifications about the other posts no longer name the deleted members
			foreach ($this->unread(array_diff($chunk, $alone)) as $post_id)
			{
				$post = $this->post($post_id);
				if ($post !== null)
				{
					$this->notify($post, self::REMOVED);
				}
			}
		}
	}

	/**
	 * Keeps the notification of the author up to date: one notification per post, showing the latest members.
	 * An unread notification is updated in place (and moves to the top of the list); a read one is replaced only by
	 * a new reaction, so that the author is told again. It is withdrawn once no reaction is left.
	 *
	 * @param array		$post
	 * @param string	$status self::ADDED, self::CHANGED or self::REMOVED
	 * @return void
	 */
	protected function notify(array $post, $status)
	{
		if ((int) $post['poster_id'] === ANONYMOUS)
		{
			return;
		}

		// Members who react at the same moment would each create the notification: the e-mail method of phpBB ends the
		// page with an SQL error on the second one
		$lock = $this->lock('notify_' . (int) $post['poster_id']);
		$this->refresh_notification($post, $status);
		$lock->release();
	}

	/**
	 * Creates, updates or withdraws the notification about a post, after its reactions.
	 *
	 * @param array		$post
	 * @param string	$status self::ADDED, self::CHANGED or self::REMOVED
	 * @return void
	 */
	protected function refresh_notification(array $post, $status)
	{
		$post_id = (int) $post['post_id'];
		$poster_id = (int) $post['poster_id'];
		$type = ext::REACTION_NOTIFICATION;

		$counts = $this->counts(array($post_id));
		if (empty($counts[$post_id]))
		{
			$this->withdraw($post_id);

			return;
		}

		$latest = $this->latest($post_id, 3);
		if (!$latest)
		{
			// Last reaction withdrawn by another request since the count
			return;
		}

		$data = array(
			'post_id'		=> $post_id,
			'topic_id'		=> (int) $post['topic_id'],
			'forum_id'		=> (int) $post['forum_id'],
			'poster_id'		=> $poster_id,
			'post_subject'	=> $post['post_subject'],
			'user_id'		=> (int) $latest[0]['user_id'],
			'reaction_type'	=> (string) $latest[0]['reaction_type'],
			'reactor_ids'	=> array_map('intval', array_column($latest, 'user_id')),
			'total'			=> array_sum($counts[$post_id]),
		);

		if ($this->unread(array($post_id), $poster_id))
		{
			// phpBB only looks at this permission when it creates the notification: the topic may have moved since
			if (!$this->auth->acl_get_list($poster_id, 'f_read', (int) $post['forum_id']))
			{
				$this->withdraw($post_id);

				return;
			}

			$this->notifications->update_notifications($type, $data, array(
				'item_id'	=> $post_id,
				'user_id'	=> $poster_id,
				'read'		=> 0,
			));

			return;
		}

		if ($status === self::ADDED)
		{
			// phpBB sends nothing to a member already notified for the item: the read notification is replaced
			$this->withdraw($post_id);
			$this->tell($type, $data);
		}
	}

	/**
	 * Sends the notification of a new reaction. A member who takes a reaction back and adds it again does not make phpBB
	 * send an e-mail each time: the author is then told on the board only. An author who has chosen the e-mail alone has no
	 * notification to read on the board, that would hold back the next ones: one e-mail for a post is enough.
	 *
	 * @param string	$type
	 * @param array		$data
	 * @return void
	 */
	protected function tell($type, array $data)
	{
		$key = self::CACHE_PREFIX . 'told_' . $data['user_id'];
		$mailed_key = self::CACHE_PREFIX . 'mailed_' . $data['post_id'];
		$told = $this->cache->get($key) ?: array();
		$data['board_only'] = isset($told[$data['post_id']]) || $this->cache->get($mailed_key) !== false;

		$notified = $this->notifications->add_notifications($type, $data);

		if (!empty($notified[$data['poster_id']]) && array_diff($notified[$data['poster_id']], array(ext::BOARD_METHOD)))
		{
			$told[$data['post_id']] = true;
			$this->cache->put($key, array_slice($told, -self::TOLD_MAX, null, true), self::TOLD_TTL);

			if (!in_array(ext::BOARD_METHOD, $notified[$data['poster_id']], true))
			{
				$this->cache->put($mailed_key, true, self::TOLD_TTL);
			}
		}
	}

	/**
	 * Removes the notifications about some posts. The e-mail method of phpBB only forgets those it has sent once they are
	 * marked as read; until then, the author would never be told again about the post.
	 *
	 * @param int|array $post_ids
	 * @return void
	 */
	protected function withdraw($post_ids)
	{
		$this->notifications->mark_notifications(ext::REACTION_NOTIFICATION, $post_ids, false);
		$this->notifications->delete_notifications(ext::REACTION_NOTIFICATION, $post_ids);
	}

	/**
	 * Posts whose author has an unread notification about them.
	 *
	 * @param array	$post_ids
	 * @param int	$poster_id	Only the notifications of this member, 0 for any member
	 * @return array
	 */
	protected function unread(array $post_ids, $poster_id = 0)
	{
		if (!$post_ids)
		{
			return array();
		}

		$sql = 'SELECT DISTINCT item_id
			FROM ' . NOTIFICATIONS_TABLE . '
			WHERE notification_type_id = ' . (int) $this->notifications->get_notification_type_id(ext::REACTION_NOTIFICATION) . '
				AND ' . $this->db->sql_in_set('item_id', array_map('intval', $post_ids)) .
				($poster_id ? ' AND user_id = ' . (int) $poster_id : '') . '
				AND notification_read = 0';
		$result = $this->db->sql_query($sql);
		$unread = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'item_id'));
		$this->db->sql_freeresult($result);

		return $unread;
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
