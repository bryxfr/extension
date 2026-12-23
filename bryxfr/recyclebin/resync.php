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
		if (!function_exists('sync'))
		{
			include_once $this->root_path . 'includes/functions_admin.' . $this->php_ext;
		}

		if ($done['forums'])
		{
			$lock = new \phpbb\lock\db('phpbb_nestedset_lock', $this->config, $this->db);
			$tree = new \phpbb\tree\nestedset_forum($this->db, $lock, $this->prefix . 'forums');
			$tree->regenerate_left_right_ids(1);
			$this->cache->destroy('sql', $this->prefix . 'forums');
			$this->auth->acl_clear_prefetch();
			phpbb_cache_moderators($this->db, $this->cache, $this->auth);
		}
		$topics = array_values(array_unique(array_merge(array_column($done['topics'], 'topic_id'), array_column($done['posts'], 'topic_id'))));
		$forums = array_values(array_unique(array_merge(array_column($done['forums'], 'forum_id'), array_column($done['topics'], 'forum_id'),
			array_column($done['posts'], 'forum_id'))));

		$this->counters($done);
		$this->attachments($done['attachments'], $done['files'], $done['size']);

		if ($topics)
		{
			$topics = array_map('intval', $topics);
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
			$indexed = array();
			$result = $this->db->sql_query('SELECT forum_id
				FROM ' . $this->prefix . 'forums
				WHERE enable_indexing = 1');

			while ($row = $this->db->sql_fetchrow($result))
			{
				$indexed[(int) $row['forum_id']] = true;
			}
			$this->db->sql_freeresult($result);

			$error = false;
			$search = new $class($error, $this->root_path, $this->php_ext, $this->auth, $this->config, $this->db, $this->user, $this->dispatcher);

			if ($error)
			{
				return;
			}

			foreach ($posts as $row)
			{
				if (!isset($indexed[(int) $row['forum_id']]))
				{
					continue;
				}
				// Text and subject are passed by reference (fulltext_native::index()).
				$text = (string) $row['post_text'];
				$subject = (string) $row['post_subject'];
				$search->index('post', (int) $row['post_id'], $text, $subject, (int) $row['poster_id'], (int) $row['forum_id']);
			}
		}
		catch (\Throwable $error)
		{
			// The index can be rebuilt from the ACP (Maintenance > Search index) if needed.
		}
	}
}
