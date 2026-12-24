<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Recounts after a restore (restorer::restore()): forum tree and moderators, topics and forums (phpBB sync), topics
 * where members posted, user post counts, board statistics, attachments, private message folders, search index of the
 * restored posts and caches.
 */
final class resync
{
	/** Name of phpBB's lock on the order of the forums. */
	private const TREE_LOCK = 'phpbb_nestedset_lock';

	private $db;
	private $config;
	private $cache;
	private $auth;
	private $user;
	private $dispatcher;
	private $root_path;
	private $php_ext;
	private $prefix;

	public function __construct(
		\phpbb\db\driver\driver_interface $db,
		\phpbb\config\config $config,
		\phpbb\cache\driver\driver_interface $cache,
		\phpbb\auth\auth $auth,
		\phpbb\user $user,
		\phpbb\event\dispatcher_interface $dispatcher,
		string $root_path,
		string $php_ext,
		string $prefix
	)
	{
		$this->db = $db;
		$this->config = $config;
		$this->cache = $cache;
		$this->auth = $auth;
		$this->user = $user;
		$this->dispatcher = $dispatcher;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
		$this->prefix = $prefix;
	}

	/**
	 * Recounts after a restore.
	 *
	 * @param array $done Result of restorer::restore()
	 */
	public function run(array $done): void
	{
		$this->load();

		try
		{
			if ($done['forums'])
			{
				$this->forums($done['forums'], $done['followers']);
			}
		}
		finally
		{
			// Even when another page holds the order of the forums
			$this->content($done);
		}
	}

	/** Recounts of the content put back. */
	private function content(array $done): void
	{
		$topics = array_values(array_unique(array_merge(array_column($done['topics'], 'topic_id'), array_column($done['posts'], 'topic_id'))));
		$forums = array_values(array_unique(array_merge(array_column($done['forums'], 'forum_id'), array_column($done['topics'], 'forum_id'),
			array_column($done['posts'], 'forum_id'))));

		$this->counters($done);
		$this->attachments($done['attachments'], $done['files'], $done['size']);

		if ($topics)
		{
			$topics = array_map('intval', $topics);

			$reported = array_filter($done['posts'], function ($row)
			{
				return (bool) $row['post_reported'];
			});

			if ($reported)
			{
				// The report of a member deleted since is not put back, and phpBB trusts the mark of the post.
				sync('post_reported', 'post_id', array_map('intval', array_column($reported, 'post_id')));
			}
			sync('topic', 'topic_id', $topics, false, true);
			update_posted_info($topics);
		}

		if ($forums)
		{
			sync('forum', 'forum_id', array_map('intval', $forums), false, true);
		}
		$this->folders($done['privmsgs_to']);
		$this->index($done['posts']);

		if ($topics)
		{
			$topic_ids = $topics;

			/**
			 * Topics and posts put back, the counters of phpBB included
			 *
			 * @event bryxfr.recyclebin.restored
			 * @var	array	topic_ids	Topics put back, or that got posts back
			 * @since 1.0.12
			 */
			$vars = array('topic_ids');
			extract($this->dispatcher->trigger_event('bryxfr.recyclebin.restored', compact($vars)));
		}
	}

	private function load(): void
	{
		if (!function_exists('sync'))
		{
			include_once $this->root_path . 'includes/functions_admin.' . $this->php_ext;
		}
	}

	/**
	 * Order, permissions and moderators of the forums after the return of the forums $forums (see tree()); without them, only
	 * a check of the current order.
	 */
	public function forums(array $forums = array(), array $followers = array()): void
	{
		$this->load();

		try
		{
			$this->tree($forums, $followers);
		}
		finally
		{
			$this->cache->destroy('sql', $this->prefix . 'forums');
			$this->auth->acl_clear_prefetch();
			phpbb_cache_moderators($this->db, $this->cache, $this->auth);
		}
	}

	/**
	 * Order of the forums after the return of the forums $forums.
	 *
	 * @param array $forums		Restored rows
	 * @param array $followers	Forums that followed each of them, by forum (none for an item kept before version 1.0.13)
	 */
	private function tree(array $forums, array $followers): void
	{
		if (!isset($this->config[self::TREE_LOCK]))
		{
			// First use: another restore may create it at the same moment
			$this->db->sql_return_on_error(true);
			$this->config->set(self::TREE_LOCK, '0', false);
			$this->db->sql_return_on_error(false);
		}

		// Taken and given back in the transaction: another restore waits for its end, and a page that is stopped leaves
		// nothing locked
		$lock = new \phpbb\lock\db(self::TREE_LOCK, $this->config, $this->db);
		$this->db->sql_transaction('begin');

		if (!$lock->acquire())
		{
			$this->db->sql_transaction('rollback');

			throw new \RuntimeException('recyclebin_lock');
		}
		$this->db->sql_query('UPDATE ' . $this->prefix . "forums SET forum_parents = ''");

		foreach ($this->places($forums, $followers) as $forum_ids)
		{
			foreach ($forum_ids as $place => $forum_id)
			{
				$this->db->sql_query('UPDATE ' . $this->prefix . 'forums SET left_id = ' . ($place + 1) . ' WHERE forum_id = ' . (int) $forum_id);
			}
		}
		// phpBB only compares the forums of a same parent.
		$tree = new \phpbb\tree\nestedset_forum($this->db, $lock, $this->prefix . 'forums');
		$tree->regenerate_left_right_ids(1);

		$lock->release();
		$this->db->sql_transaction('commit');
	}

	/**
	 * Forums in their order, for each parent of a restored one. This one goes back before the first of its followers still
	 * there. Without its followers: before the forum that has taken its place since, whose left_id is now its own.
	 */
	private function places(array $forums, array $followers): array
	{
		$restored = array_column($forums, null, 'forum_id');
		$siblings = array_fill_keys(array_map('intval', array_column($forums, 'parent_id')), array());
		$left_ids = array();
		$result = $this->db->sql_query('SELECT forum_id, parent_id, left_id
			FROM ' . $this->prefix . 'forums
			ORDER BY left_id, forum_id');

		while ($row = $this->db->sql_fetchrow($result))
		{
			if (!isset($restored[(int) $row['forum_id']]) && isset($siblings[(int) $row['parent_id']]))
			{
				$siblings[(int) $row['parent_id']][] = (int) $row['forum_id'];
				$left_ids[(int) $row['forum_id']] = (int) $row['left_id'];
			}
		}
		$this->db->sql_freeresult($result);

		// The last one first: the others of the item go before it.
		usort($forums, function ($first, $second)
		{
			return (int) $second['left_id'] - (int) $first['left_id'];
		});

		foreach ($forums as $row)
		{
			$forum_id = (int) $row['forum_id'];
			$left_id = (int) $row['left_id'];
			$next = $followers[$forum_id] ?? array_keys(array_filter($left_ids, function ($value) use ($left_id)
			{
				return $value >= $left_id;
			}));
			$siblings[(int) $row['parent_id']] = store::place($siblings[(int) $row['parent_id']], $forum_id, $next);
			$left_ids[$forum_id] = $left_id;
			asort($left_ids);
		}

		return $siblings;
	}

	/**
	 * User post counts and board statistics (approved posts and topics). phpBB has kept counting the posts of the forums it
	 * pruned.
	 */
	private function counters(array $done): void
	{
		$counts = array();
		$posts = 0;

		foreach ($done['recount'] ? $done['posts'] : array() as $row)
		{
			if ((int) $row['post_visibility'] !== ITEM_APPROVED)
			{
				continue;
			}
			$posts++;

			if ((int) $row['post_postcount'] && (int) $row['poster_id'] !== ANONYMOUS)
			{
				$counts[(int) $row['poster_id']] = ($counts[(int) $row['poster_id']] ?? 0) + 1;
			}
		}

		foreach ($counts as $user_id => $count)
		{
			$this->db->sql_query('UPDATE ' . $this->prefix . 'users SET user_posts = user_posts + ' . $count . ' WHERE user_id = ' . (int) $user_id);
		}
		$topics = count(array_filter($done['topics'], function ($row)
		{
			return (int) $row['topic_visibility'] === ITEM_APPROVED && !(int) $row['topic_moved_id'];
		}));

		if ($posts)
		{
			$this->config->increment('num_posts', $posts, false);
		}

		if ($topics)
		{
			$this->config->increment('num_topics', $topics, false);
		}
	}

	/** Restored attachments: post and topic flags, statistics ($count files put back, of a total size $size). */
	private function attachments(array $rows, int $count, int $size): void
	{
		if (!$rows)
		{
			return;
		}
		$posts = $messages = $topics = array();

		foreach ($rows as $row)
		{
			if ((int) $row['in_message'])
			{
				$messages[] = (int) $row['post_msg_id'];
			}
			else
			{
				$posts[] = (int) $row['post_msg_id'];
				$topics[] = (int) $row['topic_id'];
			}
		}

		foreach (array('posts' => array('post_attachment', 'post_id', $posts), 'topics' => array('topic_attachment', 'topic_id', $topics),
			'privmsgs' => array('message_attachment', 'msg_id', $messages)) as $short => [$flag, $column, $ids])
		{
			if ($ids)
			{
				$this->db->sql_query('UPDATE ' . $this->prefix . $short . ' SET ' . $flag . ' = 1 WHERE ' . $this->db->sql_in_set($column, array_unique($ids)));
			}
		}

		if ($count)
		{
			$this->config->increment('num_files', $count, false);
			$this->config->increment('upload_dir_size', $size, false);
		}
	}

	/** Private messages put back in a custom folder: folder counter. */
	private function folders(array $rows): void
	{
		$folders = array();

		foreach ($rows as $row)
		{
			if ((int) $row['folder_id'] > 0)
			{
				$folders[(int) $row['folder_id']] = ($folders[(int) $row['folder_id']] ?? 0) + 1;
			}
		}

		foreach ($folders as $folder_id => $count)
		{
			$this->db->sql_query('UPDATE ' . $this->prefix . 'privmsgs_folder SET pm_count = pm_count + ' . $count . ' WHERE folder_id = ' . (int) $folder_id);
		}
	}

	/**
	 * Search index of the restored posts (board search backend), except in the forums left out of the index; a failure
	 * does not cancel the restore.
	 */
	private function index(array $posts): void
	{
		$class = (string) ($this->config['search_type'] ?? '');

		if (!$posts || $class === '' || !class_exists($class))
		{
			return;
		}

		try
		{
			$error = false;
			$search = new $class($error, $this->root_path, $this->php_ext, $this->auth, $this->config, $this->db, $this->user, $this->dispatcher);

			if ($error)
			{
				return;
			}
			$native = $search instanceof \phpbb\search\fulltext_native;

			if ($native)
			{
				$this->forget_searches();
			}

			// The texts are read again, by batches: those of a large forum would fill the memory of PHP.
			foreach (array_chunk(array_map('intval', array_column($posts, 'post_id')), 100) as $post_ids)
			{
				$post_ids = $native ? array_diff($post_ids, $this->indexed($post_ids)) : $post_ids;

				if (!$post_ids)
				{
					continue;
				}
				$result = $this->db->sql_query('SELECT p.post_id, p.forum_id, p.poster_id, p.post_subject, p.post_text
					FROM ' . $this->prefix . 'posts p, ' . $this->prefix . 'forums f
					WHERE ' . $this->db->sql_in_set('p.post_id', $post_ids) . '
						AND f.forum_id = p.forum_id
						AND f.enable_indexing = 1');
				$rows = $this->db->sql_fetchrowset($result);
				$this->db->sql_freeresult($result);

				foreach ($rows as $row)
				{
					// Text and subject are passed by reference (fulltext_native::index()).
					$text = (string) $row['post_text'];
					$subject = (string) $row['post_subject'];
					$search->index('post', (int) $row['post_id'], $text, $subject, (int) $row['poster_id'], (int) $row['forum_id']);
				}
			}
		}
		catch (\Throwable $error)
		{
			// The index can be rebuilt from the ACP (Maintenance > Search index) if needed.
		}
	}

	/**
	 * Posts of a list that are still in phpBB's own index: on MySQL, phpBB leaves there those of a deleted forum. Added
	 * again, their words would count twice, and phpBB no longer finds the words that it takes for too common.
	 */
	private function indexed(array $post_ids): array
	{
		$result = $this->db->sql_query('SELECT DISTINCT post_id
			FROM ' . $this->prefix . 'search_wordmatch
			WHERE ' . $this->db->sql_in_set('post_id', $post_ids));
		$indexed = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'post_id'));
		$this->db->sql_freeresult($result);

		return $indexed;
	}

	/** Forgets the searches kept in the cache, made without the restored posts. */
	private function forget_searches(): void
	{
		$result = $this->db->sql_query('SELECT search_key FROM ' . $this->prefix . 'search_results');

		while ($row = $this->db->sql_fetchrow($result))
		{
			$this->cache->destroy('_search_results_' . $row['search_key']);
		}
		$this->db->sql_freeresult($result);
	}
}
