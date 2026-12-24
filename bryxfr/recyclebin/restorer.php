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
	/** Author columns set to guest when the account no longer exists, as phpBB does for the content still online. */
	private const AUTHORS = array('topics' => array('topic_poster', 'topic_last_poster_id', 'topic_delete_user'),
		'posts' => array('poster_id', 'post_edit_user', 'post_delete_user'), 'attachments' => array('poster_id'),
		'privmsgs' => array('author_id', 'message_edit_user'), 'privmsgs_to' => array('author_id'));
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

	/** Columns read by the recounts (resync), for the tables where a large forum has the most rows. */
	private const COUNTED = array('topics' => array('topic_id', 'forum_id', 'topic_visibility', 'topic_moved_id'),
		'posts' => array('post_id', 'topic_id', 'forum_id', 'poster_id', 'post_visibility', 'post_postcount', 'post_reported'));

	/** @var array Existing members (user_id => bool), read when needed. */
	private $users = array();
	/** @var array Content without a place on the board, by item (strays()). */
	private $strays = array();

	private $db;
	private $store;

	public function __construct(\phpbb\db\driver\driver_interface $db, store $store)
	{
		$this->db = $db;
		$this->store = $store;
	}

	/**
	 * Checks the item: list of refusals (language key and arguments), empty when the restore is possible.
	 * An item may hold the content of many topics (all the posts of a member): it is only refused for a missing place when
	 * nothing in it has kept its own; otherwise what has none stays in the bin (close()).
	 */
	public function check(int $item): array
	{
		$errors = array();
		$placed = count($this->store->column($item, 'privmsgs', 'msg_id'));

		foreach (self::UNIQUE as $short => $column)
		{
			$ids = $this->store->column($item, $short, $column);
			$placed += count($ids);
			$ids = $short === 'attachments' ? $this->attachment_ids($item) : $ids;

			if (!$errors && $ids && $this->existing($short, $column, $ids))
			{
				$errors[] = array('BRYXFR_RECYCLEBIN_ERROR_PRESENT');
			}
		}
		$strays = array_filter($this->strays($item));

		if ($strays && array_sum(array_map('count', $strays)) === $placed)
		{
			$errors[] = array($this->reason($strays));
		}
		$owners = $this->store->column($item, 'privmsgs_to', 'user_id');

		if ($owners && count($this->members($owners)) < count($owners))
		{
			$errors[] = array('BRYXFR_RECYCLEBIN_ERROR_RECIPIENT');
		}

		return $errors;
	}

	/** Refusal of an item where nothing has kept its place. */
	private function reason(array $strays): string
	{
		if (isset($strays['topics']))
		{
			return $this->existing('forums', 'forum_id', $strays['topics']) ? 'BRYXFR_RECYCLEBIN_ERROR_FORUM_TYPE' : 'BRYXFR_RECYCLEBIN_ERROR_FORUM';
		}

		return isset($strays['posts']) ? 'BRYXFR_RECYCLEBIN_ERROR_TOPIC' : 'BRYXFR_RECYCLEBIN_ERROR_PARENT';
	}

	/**
	 * Content of the item that has no place on the board: topics whose forum is gone, or has become a category or a link
	 * (phpBB does not list their topics), posts whose topic is gone, attachments whose message is gone. Missing forum, topic
	 * or message, by id, for each table.
	 * The forum of a post is not checked: it is that of its topic, which may have been moved since (prepare()).
	 */
	private function strays(int $item): array
	{
		if (isset($this->strays[$item]))
		{
			return $this->strays[$item];
		}
		$topics = $this->store->pairs($item, 'topics', 'topic_id', 'forum_id');
		$forums = array_fill_keys($this->store->column($item, 'forums', 'forum_id'), FORUM_POST)
			+ $this->values('forums', 'forum_id', 'forum_type', $topics);
		$strays = array('topics' => array_filter($topics, function ($forum_id) use ($forums)
		{
			return ($forums[$forum_id] ?? FORUM_LINK) !== FORUM_POST;
		}));

		$posts = $this->store->pairs($item, 'posts', 'post_id', 'topic_id');
		$topics = array_diff_key($topics, $strays['topics']);
		$topics += $this->merged($item) + $this->values('topics', 'topic_id', 'topic_id', array_diff($posts, array_keys($topics)));
		$strays['posts'] = array_filter($posts, function ($topic_id) use ($topics)
		{
			return !isset($topics[$topic_id]);
		});

		$posts = array_diff_key($posts, $strays['posts']);
		$letters = array_flip($this->store->column($item, 'privmsgs', 'msg_id'));
		$strays['attachments'] = array();

		foreach ($this->store->rows($item, 'attachments') as $batch)
		{
			$parents = array(array(), array());

			foreach ($batch as $row)
			{
				$parents[(int) $row['in_message']][] = (int) $row['post_msg_id'];
			}
			$known = array(
				$posts + array_flip($this->existing('posts', 'post_id', $parents[0])),
				$letters + array_flip($this->existing('privmsgs', 'msg_id', $parents[1])),
			);

			foreach ($batch as $row)
			{
				if (!isset($known[(int) $row['in_message']][(int) $row['post_msg_id']]))
				{
					$strays['attachments'][(int) $row['attach_id']] = (int) $row['post_msg_id'];
				}
			}
		}

		return $this->strays[$item] = $strays;
	}

	/** Whether a kept row has no place on the board, by itself or with its post or its topic. */
	private function is_stray(int $item, string $short, array $row): bool
	{
		$strays = $this->strays($item);

		if ($short === 'attachments')
		{
			return isset($strays['attachments'][(int) $row['attach_id']]);
		}

		return isset($strays['posts'][(int) ($row['post_id'] ?? 0)]) || isset($strays['topics'][(int) ($row['topic_id'] ?? 0)]);
	}

	/** Rows of a batch of the table $short that have their place on the board, with their row id as key. */
	private function placed(int $item, string $short, array $rows): array
	{
		return array_filter($rows, function ($row) use ($item, $short)
		{
			return !$this->is_stray($item, $short, $row);
		});
	}

	/**
	 * End of a restore: the item is erased. What had no place on the board stays in it, under its own name, to be restored
	 * once its topic, its forum or its message is back. Returns the number of posts, or else of attachments, left.
	 */
	public function close(int $item): int
	{
		$strays = array_filter($this->strays($item));

		if (!$strays)
		{
			$this->store->delete($item);

			return 0;
		}

		foreach ($this->store->tables($item) as $short)
		{
			$this->store->remove($item, $short, function ($row) use ($item, $short)
			{
				return !$this->is_stray($item, $short, $row);
			});
		}
		$this->store->discard_files($item);

		$left = count($strays['posts'] ?? $strays['attachments'] ?? $strays['topics']);
		$this->store->set($item, array('item_count' => $left) + $this->description($item, (string) key($strays)));
		$this->store->release($item);

		return $left;
	}

	/**
	 * End of a restore that was stopped after its commit: the rows of the extensions that were not put back yet are, and
	 * what is on the board leaves the item. The rest had no place then, and stays in the item even when its topic, its
	 * forum or its message has come back since.
	 */
	public function recover(int $item): void
	{
		$this->strays[$item] = array();

		foreach (array('topics' => 'forum_id', 'posts' => 'topic_id', 'attachments' => 'post_msg_id') as $short => $parent)
		{
			$column = self::UNIQUE[$short];
			$rows = $this->store->pairs($item, $short, $column, $parent);
			$this->strays[$item][$short] = array_diff_key($rows, array_flip($this->existing($short, $column, array_keys($rows))));
		}
		$this->restore_extensions($item);
		$this->close($item);
	}

	/** Type, name and forum of an item where only strays are left, those of the table $short first. */
	private function description(int $item, string $short): array
	{
		$types = array('topics' => 'topic', 'posts' => 'post', 'attachments' => 'attachment');
		$names = $forums = array();

		foreach ($this->store->rows($item, $short) as $batch)
		{
			$names = array_merge($names, array_column($batch, store::NAMED_ROWS[$short][1]));
			$forums = array_merge($forums, array_column($batch, 'forum_id'));
		}
		$label = store::label($names);
		$former = $this->store->item($item);
		$fields = array('item_type' => $types[$short]);

		// No name for the attachments of private messages, only that of their owner
		if ($label !== '' && !store::is_private($former))
		{
			$fields['item_label'] = $label;
		}

		if ($forums)
		{
			$fields['item_forum'] = (int) $forums[0];
		}

		return $fields;
	}

	/**
	 * Restores the item (after check()). Returns the restored rows by table (forums, topics, posts, private messages,
	 * attachments, recipients, used for the counters and the search index; see COUNTED), plus 'recount' (whether the posts count again
	 * for the members and the board), 'followers' (forums that followed each restored one), 'files' and 'size' (number and
	 * size of the files put back) and 'skipped' (extension table rows not put back).
	 * phpBB tables are written in a transaction; the attachment files are put back before the commit: if a query, a
	 * copy or the commit fails, the files put back are removed, the transaction is rolled back and the exception thrown.
	 * Extension tables are written after the commit, on a best effort basis (restore_extensions()), refused rows counted.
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
		$order = array_values(array_intersect(self::ORDER, $this->store->tables($item)));
		// Before the transaction: sql_table_exists() switches to return_on_error, and an error there would cancel everything.
		$columns = $this->columns($order);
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
					$rows = $this->prepare($short, $this->placed($item, $short, $batch), $names, $forums, $merged);
					$rows = isset($columns[$short]) ? $this->known($rows, $columns[$short]) : $rows;

					if (!$rows)
					{
						continue;
					}

					foreach (store::groups($rows) as $group)
					{
						$this->verify();
						$this->db->sql_multi_insert($this->store->table($short), $group);
						$this->verify();
					}

					if (isset($done[$short]))
					{
						array_push($done[$short], ...$this->counted($short, $rows));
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
		$done['followers'] = array();

		foreach ($this->store->rows($item, store::FOLLOWERS) as $batch)
		{
			$done['followers'] += array_column($batch, 'followers', 'forum_id');
		}
		$done['files'] = $count;
		$done['size'] = $size;
		$done['skipped'] = $this->restore_extensions($item);

		return $done;
	}

	/**
	 * Puts back the rows of the extension tables, once the content of phpBB is on the board. They leave the item as they are
	 * written: when the restore stops there, the next one goes on with the others (recover()). Returns the number of rows
	 * refused.
	 */
	private function restore_extensions(int $item): int
	{
		$skipped = 0;

		foreach ($this->columns(array_diff($this->store->tables($item), self::ORDER)) as $short => $columns)
		{
			foreach ($this->store->rows($item, $short) as $batch)
			{
				$rows = $this->placed($item, $short, $batch);
				$skipped += $this->extension_insert($short, $rows, $columns);
				$this->store->erase(array_keys($rows));
			}
		}

		return $skipped;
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

	/** Restored rows with only what the recounts read: the texts of a large forum would fill the memory of PHP. */
	private function counted(string $short, array $rows): array
	{
		if (!isset(self::COUNTED[$short]))
		{
			return $rows;
		}
		$columns = array_flip(self::COUNTED[$short]);

		return array_map(function ($row) use ($columns)
		{
			return array_map('intval', array_intersect_key($row, $columns));
		}, $rows);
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

	/** Columns (lower case) of the tables $tables still present, by short name. */
	private function columns(array $tables): array
	{
		$columns = array();

		foreach ($tables as $short)
		{
			$columns[$short] = $this->store->columns($short);
		}

		return array_filter($columns);
	}

	/**
	 * Writes a batch of an extension table, after the commit and outside the transaction, on a best effort basis:
	 * columns missing from the table removed, rows of a member deleted since dropped, as those of the tables of phpBB
	 * (MEMBER_ROWS), rows refused by the database (already present) skipped, the rest written. Returns the number of rows
	 * not written.
	 */
	private function extension_insert(string $short, array $rows, array $columns): int
	{
		$table = $this->store->table($short);
		$ready = $this->known($rows, $columns);
		$skipped = count($rows) - count($ready);

		if (in_array('user_id', $columns, true))
		{
			$this->members(array_column($ready, 'user_id'));
			$ready = array_values(array_filter($ready, function ($row)
			{
				return !(int) $row['user_id'] || $this->member((int) $row['user_id']);
			}));
		}

		if (!$ready)
		{
			return $skipped;
		}
		$this->db->sql_return_on_error(true);

		try
		{
			foreach (store::groups($ready) as $group)
			{
				if ($this->db->sql_multi_insert($table, $group))
				{
					continue;
				}

				foreach ($group as $row)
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

				// 0: message never edited or deleted
				if ($id > ANONYMOUS && !$this->member($id))
				{
					$row[$column] = ANONYMOUS;

					if ($column === 'poster_id' && $short === 'posts' && (string) ($row['post_username'] ?? '') === '')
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
	 * messages when a recipient has received the message since, as phpBB does, or when no recipient has kept it: it would
	 * wait in the outbox for ever.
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
		$result = $this->db->sql_query('SELECT msg_id, MAX(folder_id) AS folder_id FROM ' . $table . '
			WHERE ' . $in . '
				AND folder_id <> ' . PRIVMSGS_OUTBOX . '
			GROUP BY msg_id');

		while ($row = $this->db->sql_fetchrow($result))
		{
			if ((int) $row['folder_id'] < PRIVMSGS_INBOX)
			{
				// Still waiting for its recipients
				unset($ids[(int) $row['msg_id']]);
			}
		}
		$this->db->sql_freeresult($result);

		if ($ids)
		{
			$this->db->sql_query('UPDATE ' . $table . '
				SET folder_id = ' . PRIVMSGS_SENTBOX . '
				WHERE folder_id = ' . PRIVMSGS_OUTBOX . '
					AND ' . $this->db->sql_in_set('msg_id', array_keys($ids)));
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
