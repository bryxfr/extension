<?php

/**
 * Corbeille : recalcul après une restauration (restorer::restore()) : arbre des forums, sujets et forums (sync de
 * phpBB), messages des membres, statistiques du forum, pièces jointes, dossiers des messages privés, index de
 * recherche des messages remis, caches.
 */
namespace bryxfr\recyclebin;

if (!defined('IN_PHPBB'))
{
	exit;
}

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

	/** $done : retour de restorer::restore() ; $size : taille des fichiers remis. */
	public function run(array $done, int $size): void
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
		}
		$topics = array_values(array_unique(array_merge(array_column($done['topics'], 'topic_id'), array_column($done['posts'], 'topic_id'))));
		$forums = array_values(array_unique(array_merge(array_column($done['forums'], 'forum_id'), array_column($done['topics'], 'forum_id'),
			array_column($done['posts'], 'forum_id'))));

		$this->counters($done);
		$this->attachments($done['attachments'], $size);

		if ($topics)
		{
			sync('topic', 'topic_id', array_map('intval', $topics));
		}

		if ($forums)
		{
			sync('forum', 'forum_id', array_map('intval', $forums), false, true);
		}
		$this->folders($done['privmsgs_to']);
		$this->index($done['posts']);
	}

	/** Messages des membres et statistiques du forum (messages et sujets approuvés). */
	private function counters(array $done): void
	{
		$counts = array();
		$posts = 0;

		foreach ($done['posts'] as $row)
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

	/** Pièces jointes remises : repères des messages et sujets, statistiques. */
	private function attachments(array $rows, int $size): void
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
		$this->config->increment('num_files', count($rows), false);

		if ($size)
		{
			$this->config->increment('upload_dir_size', $size, false);
		}
	}

	/** Messages privés remis dans un dossier personnel : compteur du dossier. */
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

	/** Index de recherche des messages remis (moteur choisi par le forum) ; un échec n'annule pas la restauration. */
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

			foreach ($posts as $row)
			{
				// Texte et sujet passés par référence (fulltext_native::index()).
				$text = (string) $row['post_text'];
				$subject = (string) $row['post_subject'];
				$search->index('post', (int) $row['post_id'], $text, $subject, (int) $row['poster_id'], (int) $row['forum_id']);
			}
		}
		catch (\Throwable $error)
		{
			// Recherche reconstruite au besoin depuis l'ACP (Maintenance > Index de recherche).
		}
	}
}
