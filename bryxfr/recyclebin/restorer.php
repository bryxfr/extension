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
 * Puts an item back in the database with its original ids, in a transaction, after checks; extension tables are
 * written afterwards, on a best effort basis, outside the transaction.
 * Refused (nothing written): row already present (forum, topic, post, attachment), missing parent topic or forum
 * (to restore first), forum turned into a category or a link, deleted recipient of a private message. Author whose
 * account no longer exists: restored as a guest under their username; rows of a missing member or group (votes,
 * bookmarks, subscriptions, permissions) dropped; forum whose parent no longer exists or is now a link: put back at the
 * root. Content moved since the deletion: the post follows its topic, even merged into another one, and the attachment
 * its post; post of a topic soft deleted since: hidden with it; private message whose folder no longer exists: put back
 * in the inbox.
 * Counters (topics, forums, members, statistics) are recounted afterwards by resync, outside this class.
 */
final class restorer
{
	/** Write order of the known tables, in the transaction; the others (extension tables) follow its commit. */
	private const ORDER = array('forums', 'acl_groups', 'acl_users', 'forums_access', 'forums_watch', 'topics', 'posts', 'poll_options',
		'poll_votes', 'topics_posted', 'topics_watch', 'bookmarks', 'reports', 'warnings', 'privmsgs', 'privmsgs_to', 'attachments');
	/** Unique key of the tables where a row already present prevents the restore. */
	private const UNIQUE = array('forums' => 'forum_id', 'topics' => 'topic_id', 'posts' => 'post_id', 'attachments' => 'attach_id');
	/** Author columns set to guest when the account no longer exists. */
	private const AUTHORS = array('topics' => array('topic_poster', 'topic_last_poster_id'), 'posts' => array('poster_id'),
		'attachments' => array('poster_id'), 'privmsgs' => array('author_id'));
	/** Rows dropped when the member (column) no longer exists. */
	private const MEMBER_ROWS = array('acl_users' => 'user_id', 'forums_access' => 'user_id', 'forums_watch' => 'user_id', 'poll_votes' => 'vote_user_id',
		'topics_posted' => 'user_id', 'topics_watch' => 'user_id', 'bookmarks' => 'user_id', 'reports' => 'user_id', 'warnings' => 'user_id');

	/**
	 * Keys of the other known tables: a row already present is skipped without blocking the restore. The folder of a
	 * private message only tells the sent copy from the received one (key()).
	 */
	private const KEYS = array('reports' => array('report_id'), 'warnings' => array('warning_id'), 'poll_options' => array('topic_id', 'poll_option_id'),
		'poll_votes' => array('topic_id', 'poll_option_id', 'vote_user_id'), 'bookmarks' => array('topic_id', 'user_id'),
		'topics_watch' => array('topic_id', 'user_id'), 'topics_posted' => array('user_id', 'topic_id'), 'forums_watch' => array('forum_id', 'user_id'),
		'forums_access' => array('forum_id', 'user_id', 'session_id'), 'acl_groups' => array('group_id', 'forum_id', 'auth_option_id', 'auth_role_id'),
		'acl_users' => array('user_id', 'forum_id', 'auth_option_id', 'auth_role_id'), 'privmsgs_to' => array('msg_id', 'user_id', 'folder_id'));

	/** @var array Existing members (user_id => bool), read when needed. */
	private $users = array();

	private $db;
	private $store;
	private $prefix;

	public function __construct(
		\phpbb\db\driver\driver_interface $db,
		store $store,
		string $prefix
	)
	{
		$this->db = $db;
		$this->store = $store;
		$this->prefix = $prefix;
	}

	/**
	 * Checks the item: list of refusals (language key and arguments), empty when the restore is possible.
	 */
	public function check(int $item): array
	{
		$errors = array();
		$own = array();

		foreach (array('forums' => 'forum_id', 'topics' => 'topic_id', 'posts' => 'post_id', 'privmsgs' => 'msg_id') as $short => $column)
		{
			$own[$short] = array_flip($this->store->column($item, $short, $column));
		}

		foreach (self::UNIQUE as $short => $column)
		{
			$ids = $short === 'attachments' ? $this->attachment_ids($item) : $this->store->column($item, $short, $column);

			if ($ids && $this->existing($short, $column, $ids))
			{
				$errors[] = array('BRYXFR_RECYCLEBIN_ERROR_PRESENT');
				break;
			}
		}

		$forums = array_diff($this->store->column($item, 'topics', 'forum_id'), array_keys($own['forums']));

		if (count($this->existing('forums', 'forum_id', $forums)) < count($forums))
		{
			$errors[] = array('BRYXFR_RECYCLEBIN_ERROR_FORUM');
		}

		// phpBB does not list the topics of a category or of a link.
		if (array_diff($this->values('forums', 'forum_id', 'forum_type', $forums), array(FORUM_POST)))
		{
			$errors[] = array('BRYXFR_RECYCLEBIN_ERROR_FORUM_TYPE');
		}

		// The forum of a post is not checked: it is that of its topic, which may have been moved since (prepare()).
		$topics = array_diff($this->store->column($item, 'posts', 'topic_id'), array_keys($own['topics']), array_keys($this->merged($item)));

		if (count($this->existing('topics', 'topic_id', $topics)) < count($topics))
		{
			$errors[] = array('BRYXFR_RECYCLEBIN_ERROR_TOPIC');
		}

		foreach ($this->store->rows($item, 'attachments') as $batch)
		{
			foreach ($batch as $row)
			{
				$parent = (int) $row['in_message'] ? 'privmsgs' : 'posts';
				$id = (int) $row['post_msg_id'];

				if (!isset($own[$parent][$id]) && !$this->existing($parent, $parent === 'posts' ? 'post_id' : 'msg_id', array($id)))
				{
					$errors[] = array('BRYXFR_RECYCLEBIN_ERROR_PARENT');
					break 2;
				}
			}
		}
		$owners = $this->store->column($item, 'privmsgs_to', 'user_id');

		if ($owners && count($this->members($owners)) < count($owners))
		{
			$errors[] = array('BRYXFR_RECYCLEBIN_ERROR_RECIPIENT');
		}

		return array_values(array_unique($errors, SORT_REGULAR));
	}

	/**
	 * Restores the item (after check()). Returns the restored rows by table (forums, topics, posts, private messages,
	 * attachments, recipients, used for the counters and the search index), plus 'recount' (whether the posts count again
	 * for the members and the board), 'files' and 'size' (number and size of the files put back) and 'skipped' (extension
	 * table rows not put back).
	 * phpBB tables are written in a transaction; the attachment files are put back before the commit: if a query, a
	 * copy or the commit fails, the files put back are removed, the transaction is rolled back and the exception thrown.
	 * Extension tables are written after the commit, on a best effort basis (extension_insert()), refused rows counted.
	 */
	public function restore(int $item): array
	{
		$names = array();

		foreach ($this->store->rows($item, '_names') as $batch)
		{
			foreach ($batch as $row)
			{
				$names[(int) $row['user_id']] = (string) $row['username'];
			}
		}
		$tables = $this->store->tables($item);
		$order = array_values(array_intersect(self::ORDER, $tables));
		// Before the transaction: sql_table_exists() switches to return_on_error, and an error there would cancel everything.
		$columns = $this->columns($tables);
		$extensions = array_diff_key($columns, array_flip(self::ORDER));
		$done = array('forums' => array(), 'topics' => array(), 'posts' => array(), 'privmsgs' => array(), 'attachments' => array(), 'privmsgs_to' => array());
		$forums = array_flip($this->store->column($item, 'forums', 'forum_id'));
		$merged = $this->merged($item);
		$copied = array();
		$this->db->sql_transaction('begin');
		// Otherwise phpBB stops the page on an SQL error, and the item stays claimed. The errors are read after the queries.
		$this->db->sql_return_on_error(true);

		try
		{
			foreach ($order as $short)
			{
				foreach ($this->store->rows($item, $short) as $batch)
				{
					$rows = $this->prepare($short, $batch, $names, $forums, $merged);
					$rows = isset($columns[$short]) ? $this->known($rows, $columns[$short]) : $rows;

					if (!$rows)
					{
						continue;
					}
					$this->verify();
					$this->db->sql_multi_insert($this->store->table($short), $rows);
					$this->verify();

					if (isset($done[$short]))
					{
						array_push($done[$short], ...$rows);
					}
				}
			}

			$this->republish($item, $done['privmsgs_to']);
			$this->verify();
			[$count, $size, $copied, $failed] = $this->store->restore_files($item, $done['attachments']);

			if ($failed)
			{
				throw new \RuntimeException('recyclebin_files');
			}

			if (!$this->db->sql_transaction('commit'))
			{
				throw new \RuntimeException('recyclebin_commit');
			}
		}
		catch (\Throwable $error)
		{
			$this->db->sql_transaction('rollback');
			$this->store->unrestore_files($copied);

			throw $error;
		}
		finally
		{
			$this->db->sql_return_on_error(false);
		}
		$done['recount'] = !$this->store->column($item, store::NOT_COUNTED, 'posts');
		$done['files'] = $count;
		$done['size'] = $size;
		$done['skipped'] = 0;

		foreach ($extensions as $short => $columns)
		{
			foreach ($this->store->rows($item, $short) as $batch)
			{
				$done['skipped'] += $this->extension_insert($short, $batch, $columns);
			}
		}

		return $done;
	}

	/**
	 * Topics where the posts of the item would go because theirs was merged into another one: title and name of the forum.
	 */
	public function destinations(int $item): array
	{
		$merged = $this->merged($item);

		if (!$merged)
		{
			return array();
		}
		$result = $this->db->sql_query('SELECT t.topic_title, f.forum_name
			FROM ' . $this->store->table('topics') . ' t, ' . $this->store->table('forums') . ' f
			WHERE ' . $this->db->sql_in_set('t.topic_id', array_unique($merged)) . '
				AND f.forum_id = t.forum_id');
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/** Stops the restore after an SQL error: phpBB has already cancelled the transaction, any other query would be kept. */
	private function verify(): void
	{
		if ($this->db->get_sql_error_triggered())
		{
			throw new \RuntimeException('recyclebin_sql');
		}
	}

	/** Rows without the columns that their table no longer has (data of an extension deleted since). */
	private function known(array $rows, array $columns): array
	{
		$columns = array_flip($columns);

		return array_values(array_filter(array_map(function ($row) use ($columns)
		{
			return array_intersect_key(array_change_key_case($row, CASE_LOWER), $columns);
		}, $rows)));
	}

	/**
	 * Columns (lower case) of the tables $tables still present, by short name; a missing table (data deleted, extension
	 * removed) is left out.
	 */
	private function columns(array $tables): array
	{
		$tools = (new \phpbb\db\tools\factory())->get($this->db);
		$columns = array();

		foreach ($tables as $short)
		{
			$table = $this->store->table($short);

			if ($tools->sql_table_exists($table))
			{
				$columns[$short] = array_values((array) $tools->sql_list_columns($table));
			}
		}

		return $columns;
	}

	/**
	 * Writes a batch of an extension table, after the commit and outside the transaction, on a best effort basis:
	 * columns missing from the table removed, rows refused by the database (already present) skipped, the rest
	 * written. Returns the number of rows not written.
	 */
	private function extension_insert(string $short, array $rows, array $columns): int
	{
		$table = $this->store->table($short);
		$ready = $this->known($rows, $columns);
		$skipped = count($rows) - count($ready);

		if (!$ready)
		{
			return $skipped;
		}
		$this->db->sql_return_on_error(true);

		try
		{
			if (!$this->db->sql_multi_insert($table, $ready))
			{
				foreach ($ready as $row)
				{
					if (!$this->db->sql_query('INSERT INTO ' . $table . ' ' . $this->db->sql_build_array('INSERT', $row)))
					{
						$skipped++;
					}
				}
			}
		}
		finally
		{
			$this->db->sql_return_on_error(false);
		}

		return $skipped;
	}

	/**
	 * Rows ready to write: missing authors set to guest, orphan rows dropped, adjustments per table.
	 *
	 * @param string $short Table
	 * @param array $rows Kept rows
	 * @param array $names Usernames of the authors, by member
	 * @param array $forums Forums of the item (keys)
	 * @param array $merged Current topic of the topics merged since, by former topic
	 */
	private function prepare(string $short, array $rows, array $names, array $forums, array $merged): array
	{
		if ($short === 'posts' && $merged)
		{
			$rows = array_map(function ($row) use ($merged)
			{
				$row['topic_id'] = $merged[(int) $row['topic_id']] ?? (int) $row['topic_id'];

				return $row;
			}, $rows);
		}

		// Members read at once for the batch.
		$columns = array_merge(self::AUTHORS[$short] ?? array(), isset(self::MEMBER_ROWS[$short]) ? array(self::MEMBER_ROWS[$short]) : array());
		$ids = array();

		foreach ($rows as $row)
		{
			foreach ($columns as $column)
			{
				$ids[] = (int) ($row[$column] ?? 0);
			}
		}
		$this->members($ids);
		// Rows already present read with one query per batch (not one per row).
		$present = isset(self::KEYS[$short]) ? $this->present_keys($short, self::KEYS[$short], $rows) : array();
		$groups = $short === 'acl_groups' ? array_flip($this->existing('groups', 'group_id', array_column($rows, 'group_id'))) : array();
		$messages = in_array($short, array('privmsgs', 'attachments'), true)
			? array_flip($this->existing($short, $short === 'privmsgs' ? 'msg_id' : 'attach_id', array_column($rows, $short === 'privmsgs' ? 'msg_id' : 'attach_id')))
			: array();
		$places = $this->places($short, $rows);
		$hidden = $short === 'posts' ? $this->hidden_topics(array_column($rows, 'topic_id')) : array();
		$ready = array();

		foreach ($rows as $row)
		{
			if (isset(self::MEMBER_ROWS[$short]) && !$this->member((int) ($row[self::MEMBER_ROWS[$short]] ?? 0)))
			{
				continue;
			}

			foreach (self::AUTHORS[$short] ?? array() as $column)
			{
				$id = (int) ($row[$column] ?? ANONYMOUS);

				if ($id !== ANONYMOUS && !$this->member($id))
				{
					$row[$column] = ANONYMOUS;

					if ($short === 'posts' && (string) ($row['post_username'] ?? '') === '')
					{
						$row['post_username'] = $names[$id] ?? '';
					}
				}
			}

			if (isset(self::KEYS[$short]) && isset($present[$this->key(self::KEYS[$short], $row)]))
			{
				continue;
			}

			switch ($short)
			{
				case 'acl_groups':
					if (!isset($groups[(int) $row['group_id']]))
					{
						continue 2;
					}
				break;

				case 'forums':
					$parent = (int) $row['parent_id'];

					if ($parent && !isset($forums[$parent]) && ($places[$parent] ?? FORUM_LINK) === FORUM_LINK)
					{
						$row['parent_id'] = 0;
						$row['forum_parents'] = '';
					}
				break;

				case 'privmsgs':
					if (isset($messages[(int) $row['msg_id']]))
					{
						continue 2;
					}
				break;

				case 'posts':
					$row['forum_id'] = $places[(int) $row['topic_id']] ?? (int) $row['forum_id'];

					// Topic soft deleted since: an approved post would show it again.
					if ((int) $row['post_visibility'] === ITEM_APPROVED && isset($hidden[(int) $row['topic_id']]))
					{
						$row = array_merge($row, $hidden[(int) $row['topic_id']]);
					}
				break;

				case 'attachments':
					if (!(int) $row['in_message'])
					{
						$row['topic_id'] = $places[(int) $row['post_msg_id']] ?? (int) $row['topic_id'];
					}
					else if (isset($messages[(int) $row['attach_id']]))
					{
						// Attachment of a private message still kept by another member: left in place (attachment_ids()).
						continue 2;
					}
				break;

				case 'privmsgs_to':
					$folder = (int) $row['folder_id'];

					// Folder deleted since, or message not filed yet: nobody would see it there.
					if ($folder < PRIVMSGS_OUTBOX || ($folder > PRIVMSGS_INBOX && ($places[$folder] ?? 0) !== (int) $row['user_id']))
					{
						$row['folder_id'] = PRIVMSGS_INBOX;
					}
					// Put back as read: the member's unread message counters stay right.
					$row['pm_new'] = 0;
					$row['pm_unread'] = 0;
				break;
			}
			$ready[] = $row;
		}

		return $ready;
	}

	/**
	 * Current state of the parents of $rows, which may have been changed, moved or deleted since: type of the parent
	 * forums (forums), forum of the topics (posts), topic of the posts (attachments), owner of the folders (private
	 * messages), by id.
	 */
	private function places(string $short, array $rows): array
	{
		switch ($short)
		{
			case 'forums':
				return $this->values('forums', 'forum_id', 'forum_type', array_column($rows, 'parent_id'));

			case 'posts':
				return $this->values('topics', 'topic_id', 'forum_id', array_column($rows, 'topic_id'));

			case 'attachments':
				return $this->values('posts', 'post_id', 'topic_id', array_column($rows, 'post_msg_id'));

			case 'privmsgs_to':
				return $this->values('privmsgs_folder', 'folder_id', 'user_id', array_column($rows, 'folder_id'));
		}

		return array();
	}

	/**
	 * Topics of the kept posts that are no longer on the board because they were merged into another one: current topic, by
	 * former topic. It is the topic of the post that remained when these ones were deleted.
	 */
	private function merged(int $item): array
	{
		$posts = array();

		foreach ($this->store->rows($item, store::REMAINING_POSTS) as $batch)
		{
			$posts += array_column($batch, 'post_id', 'topic_id');
		}
		$posts = array_diff_key($posts, array_flip($this->existing('topics', 'topic_id', array_keys($posts))));
		$topics = $this->values('posts', 'post_id', 'topic_id', $posts);

		return array_filter(array_map(function ($post_id) use ($topics)
		{
			return $topics[(int) $post_id] ?? 0;
		}, $posts));
	}

	/** Soft deletion of the topics $ids, as the columns of their posts, by topic (only the topics soft deleted). */
	private function hidden_topics(array $ids): array
	{
		$hidden = array();

		foreach (array_chunk(array_values(array_unique(array_map('intval', $ids))), 500) as $chunk)
		{
			$result = $this->db->sql_query('SELECT topic_id, topic_delete_time, topic_delete_user
				FROM ' . $this->store->table('topics') . '
				WHERE ' . $this->db->sql_in_set('topic_id', $chunk) . '
					AND topic_visibility = ' . ITEM_DELETED);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$hidden[(int) $row['topic_id']] = array(
					'post_visibility' => ITEM_DELETED,
					'post_delete_time' => (int) $row['topic_delete_time'],
					'post_delete_user' => (int) $row['topic_delete_user'],
				);
			}
			$this->db->sql_freeresult($result);
		}

		return $hidden;
	}

	/**
	 * Private messages withdrawn from the outbox (deleted before anyone read them): phpBB leaves them to the recipients,
	 * emptied and marked as deleted. Their text is written again and the mark removed. The sent copy goes to the sent
	 * messages when a recipient has received the message since, as phpBB does.
	 */
	private function republish(int $item, array $copies): void
	{
		$ids = array();

		foreach ($copies as $row)
		{
			if ((int) $row['folder_id'] === PRIVMSGS_OUTBOX)
			{
				$ids[(int) $row['msg_id']] = true;
			}
		}

		if (!$ids)
		{
			return;
		}

		foreach ($this->store->rows($item, 'privmsgs') as $batch)
		{
			foreach ($batch as $row)
			{
				if (isset($ids[(int) $row['msg_id']]))
				{
					$this->verify();
					$this->db->sql_query('UPDATE ' . $this->store->table('privmsgs') . '
						SET ' . $this->db->sql_build_array('UPDATE', array('message_text' => (string) $row['message_text'])) . '
						WHERE msg_id = ' . (int) $row['msg_id']);
				}
			}
		}
		$table = $this->store->table('privmsgs_to');
		$in = $this->db->sql_in_set('msg_id', array_keys($ids));
		$this->verify();
		$this->db->sql_query('UPDATE ' . $table . ' SET pm_deleted = 0 WHERE ' . $in);
		$this->verify();
		$result = $this->db->sql_query('SELECT DISTINCT msg_id FROM ' . $table . '
			WHERE ' . $in . '
				AND folder_id >= ' . PRIVMSGS_INBOX);
		$received = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'msg_id'));
		$this->db->sql_freeresult($result);

		if ($received)
		{
			$this->db->sql_query('UPDATE ' . $table . '
				SET folder_id = ' . PRIVMSGS_SENTBOX . '
				WHERE folder_id = ' . PRIVMSGS_OUTBOX . '
					AND ' . $this->db->sql_in_set('msg_id', $received));
		}
	}

	/**
	 * Compound key of a row (columns $columns). For the folder of a private message, only whether it is the sent copy: a
	 * member who writes to themselves has both copies.
	 */
	private function key(array $columns, array $row): string
	{
		$values = array();

		foreach ($columns as $column)
		{
			$value = $row[$column] ?? '';
			$values[] = $column === 'folder_id' ? (string) (int) in_array((int) $value, array(PRIVMSGS_OUTBOX, PRIVMSGS_SENTBOX), true) : (string) $value;
		}

		return implode("\x1f", $values);
	}

	/**
	 * Keys ($columns) of the rows of $rows already present in the table $short, read by batches of 500 on the most
	 * selective column (forum, topic or message, otherwise the first one).
	 */
	private function present_keys(string $short, array $columns, array $rows): array
	{
		$filter = $columns[0];

		foreach (array('forum_id', 'topic_id', 'msg_id') as $column)
		{
			if (in_array($column, $columns, true))
			{
				$filter = $column;
				break;
			}
		}
		$values = array_values(array_unique(array_map('strval', array_column($rows, $filter))));
		$present = array();

		foreach (array_chunk($values, 500) as $chunk)
		{
			$result = $this->db->sql_query('SELECT ' . implode(', ', $columns) . ' FROM ' . $this->store->table($short) . '
				WHERE ' . $this->db->sql_in_set($filter, $chunk));

			while ($row = $this->db->sql_fetchrow($result))
			{
				$present[$this->key($columns, $row)] = true;
			}
			$this->db->sql_freeresult($result);
		}

		return $present;
	}

	/** Existing members among $ids (read and cached). */
	private function members(array $ids): array
	{
		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		$unknown = array_values(array_filter($ids, function ($id)
		{
			return !isset($this->users[$id]);
		}));

		foreach (array_chunk($unknown, 500) as $chunk)
		{
			foreach ($chunk as $id)
			{
				$this->users[$id] = false;
			}

			foreach ($this->existing('users', 'user_id', $chunk) as $id)
			{
				$this->users[$id] = true;
			}
		}

		return array_values(array_filter($ids, function ($id)
		{
			return $this->users[$id] ?? false;
		}));
	}

	private function member(int $id): bool
	{
		if (!isset($this->users[$id]))
		{
			$this->members(array($id));
		}

		return $this->users[$id] ?? false;
	}

	/** Ids of $ids already present in the table $short. */
	private function existing(string $short, string $column, array $ids): array
	{
		return array_keys($this->values($short, $column, $column, $ids));
	}

	/** Column $value of the rows of the table $short present on the board, by id (column $column, ids $ids). */
	private function values(string $short, string $column, string $value, array $ids): array
	{
		$values = array();

		foreach (array_chunk(array_values(array_unique(array_map('intval', $ids))), 500) as $chunk)
		{
			$result = $this->db->sql_query('SELECT ' . $column . ' AS id, ' . $value . ' AS value
				FROM ' . $this->store->table($short) . '
				WHERE ' . $this->db->sql_in_set($column, $chunk));

			while ($row = $this->db->sql_fetchrow($result))
			{
				$values[(int) $row['id']] = (int) $row['value'];
			}
			$this->db->sql_freeresult($result);
		}

		return $values;
	}

	/**
	 * Attachments checked before the restore. That of a private message still kept by the sender or another recipient
	 * (privmsgs row present) is excluded: phpBB keeps the message and its attachment, left in place (prepare()); only
	 * the member's copy is put back.
	 */
	private function attachment_ids(int $item): array
	{
		$ids = array();

		foreach ($this->store->rows($item, 'attachments') as $batch)
		{
			foreach ($batch as $row)
			{
				if (!(int) $row['in_message'] || !$this->existing('privmsgs', 'msg_id', array((int) $row['post_msg_id'])))
				{
					$ids[] = (int) $row['attach_id'];
				}
			}
		}

		return $ids;
	}
}
