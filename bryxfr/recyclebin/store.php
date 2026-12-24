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
 * Storage of the recycle bin: deleted items (table bryxfr_recyclebin) and the kept rows of each item
 * (bryxfr_recyclebin_rows: one row per table row, as JSON, under the short name of its table, without prefix).
 * Attachment files are copied to <upload_path>/recyclebin/<item_id>/ before phpBB erases them, and put back on restore.
 * Item state: 0 pending (forum deletion in progress, confirmed by listener::settle()), 1 restorable, 2 claimed
 * (restore, erasure or purge in progress, claim time in item_lock).
 */
final class store
{
	/** Setting: retention period in days. */
	public const DAYS_CONFIG = 'bryxfr_recyclebin_days';
	/** Setting: time of the last purge. */
	public const PURGE_CONFIG = 'bryxfr_recyclebin_purge_last';
	/** Tables of the deleted items and of their kept rows (short names, without the board table prefix). */
	public const ITEMS_TABLE = 'bryxfr_recyclebin';
	public const ROWS_TABLE = 'bryxfr_recyclebin_rows';
	public const DEFAULT_DAYS = 30;
	public const MAX_DAYS = 90;
	/** Pending item older than an hour: interrupted deletion, settled by the purge task. */
	public const PENDING_DELAY = 3600;
	public const PENDING = 0;
	public const READY = 1;
	public const BUSY = 2;
	/**
	 * Work tables of an item: a post left in each topic of the deleted posts; mark of the posts that phpBB pruned; forums
	 * that followed each deleted one under the same parent.
	 */
	public const REMAINING_POSTS = '_topics';
	public const NOT_COUNTED = '_no_recount';
	public const FOLLOWERS = '_followers';
	/** Key and name of the rows that give its label to an item. */
	public const NAMED_ROWS = array('forums' => array('forum_id', 'forum_name'), 'topics' => array('topic_id', 'topic_title'),
		'posts' => array('post_id', 'post_subject'), 'attachments' => array('attach_id', 'real_filename'));
	/** Characters of a label, without the number of the names left out. */
	private const LABEL_LENGTH = 240;
	/**
	 * Most rows read or written by a query, and usual size of their data: the memory of PHP and the length of a query are
	 * limited. The first query on a table reads fewer rows, as their size is not known yet.
	 */
	private const BATCH = 500;
	private const BATCH_SIZE = 250000;
	private const FIRST_BATCH = 100;
	/** Key of the copied phpBB tables that have one (batch order); other tables: all their columns. */
	private const KEYS = array('forums' => array('forum_id'), 'forums_access' => array('forum_id', 'user_id', 'session_id'),
		'topics' => array('topic_id'), 'posts' => array('post_id'), 'bookmarks' => array('topic_id', 'user_id'),
		'topics_posted' => array('user_id', 'topic_id'), 'reports' => array('report_id'), 'privmsgs' => array('msg_id'));
	/** Short name of a phpBB or extension table (without prefix), or of a work table (_names, _topics...). */
	private const TABLE_PATTERN = '/\A_?[a-z][a-z0-9_]{0,62}\z/D';
	/** Name of an attachment file (phpBB physical_filename, thumbnail thumb_<name>). */
	private const FILE_PATTERN = '/\A[A-Za-z0-9_][A-Za-z0-9_.-]{0,254}\z/D';

	private $db;
	private $prefix;
	private $config;
	private $root_path;
	private $tools;
	/** Columns of the tables already asked for, by short name. */
	private $columns = array();

	/** $tools comes last and may be missing: the container kept in the cache by the previous version does not give it. */
	public function __construct(
		\phpbb\db\driver\driver_interface $db,
		string $prefix,
		\phpbb\config\config $config,
		string $root_path,
		?\phpbb\db\tools\tools_interface $tools = null
	)
	{
		$this->db = $db;
		$this->prefix = $prefix;
		$this->config = $config;
		$this->root_path = $root_path;
		$this->tools = $tools;
	}

	/**
	 * Attachments folder of the board (upload_path), without trailing slash; empty when it is unknown. phpBB always starts
	 * from the folder of the board, and accepts one outside it (../files).
	 */
	public function upload_dir(): string
	{
		$path = trim((string) ($this->config['upload_path'] ?? ''));

		return ($path === '') ? '' : rtrim($this->root_path . $path, '/');
	}

	public function table(string $short): string
	{
		if (!preg_match(self::TABLE_PATTERN, $short))
		{
			throw new \InvalidArgumentException('recyclebin_table');
		}

		return $this->prefix . $short;
	}

	/** Short name of a full phpBB table name (prefix removed), null if it does not carry the board prefix. */
	public function short(string $table): ?string
	{
		if ($this->prefix === '' || strpos($table, $this->prefix) !== 0)
		{
			return null;
		}
		$short = substr($table, strlen($this->prefix));

		return preg_match(self::TABLE_PATTERN, $short) ? $short : null;
	}

	/** Columns (lower case) of the table $short; empty when it no longer exists (data deleted, extension removed). */
	public function columns(string $short): array
	{
		if (!isset($this->columns[$short]))
		{
			$table = $this->table($short);
			$tools = $this->tools ?? (new \phpbb\db\tools\factory())->get($this->db);
			$this->columns[$short] = $tools->sql_table_exists($table) ? array_values((array) $tools->sql_list_columns($table)) : array();
		}

		return $this->columns[$short];
	}

	/** New item; $user: user_id and username of the author of the deletion. */
	public function create(string $type, string $label, int $forum, int $owner, array $user, int $time, int $state = self::READY): int
	{
		$this->db->sql_query('INSERT INTO ' . $this->table(self::ITEMS_TABLE) . ' ' . $this->db->sql_build_array('INSERT', array(
			'item_type' => $type,
			'item_state' => $state,
			'item_label' => utf8_substr($label, 0, 255),
			'item_forum' => $forum,
			'item_count' => 0,
			'item_owner' => $owner,
			'item_user' => (int) ($user['user_id'] ?? 0),
			'item_username' => (string) ($user['username'] ?? ''),
			'item_time' => $time,
		)));

		return (int) $this->db->sql_nextid();
	}

	public function set(int $item, array $fields): void
	{
		if (isset($fields['item_label']))
		{
			$fields['item_label'] = utf8_substr((string) $fields['item_label'], 0, 255);
		}
		$this->db->sql_query('UPDATE ' . $this->table(self::ITEMS_TABLE) . ' SET ' . $this->db->sql_build_array('UPDATE', $fields)
			. ' WHERE item_id = ' . (int) $item);
	}

	public function item(int $item): ?array
	{
		$result = $this->db->sql_query('SELECT * FROM ' . $this->table(self::ITEMS_TABLE) . ' WHERE item_id = ' . (int) $item);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: null;
	}

	/** Label of an item: its first names $names, then the number of the others. */
	public static function label(array $names): string
	{
		$names = array_values(array_diff(array_unique(array_map('strval', $names)), array('')));
		$label = (string) array_shift($names);

		while ($names && utf8_strlen($label . ', ' . $names[0]) <= self::LABEL_LENGTH)
		{
			$label .= ', ' . array_shift($names);
		}

		return $label . ($names ? ' (+' . count($names) . ')' : '');
	}

	/**
	 * Copies into the item the rows of the table $short matching $where, by batches ordered on the table key (all its
	 * columns when it has no known key); returns the number of rows copied.
	 */
	public function snapshot(int $item, string $short, string $where): int
	{
		$table = $this->table($short);
		$key = self::KEYS[$short] ?? $this->columns($short);
		$order = $key ? ' ORDER BY ' . implode(', ', $key) : '';
		// Single numeric key: batches read from the last key, without OFFSET (constant cost per batch).
		$column = isset(self::KEYS[$short]) && count($key) === 1 ? $key[0] : '';
		$last = -1;
		$copied = 0;
		$limit = self::FIRST_BATCH;

		do
		{
			$from = ($column !== '') ? '(' . $where . ') AND ' . $column . ' > ' . $last : $where;
			$result = $this->db->sql_query_limit('SELECT * FROM ' . $table . ' WHERE ' . $from . $order, $limit, ($column !== '') ? 0 : $copied);
			$rows = $this->db->sql_fetchrowset($result);
			$this->db->sql_freeresult($result);
			$size = $this->add($item, $short, $rows);
			$full = count($rows) === $limit;
			$limit = self::limit(count($rows), $size);
			$copied += count($rows);

			if ($rows && $column !== '')
			{
				$last = (int) end($rows)[$column];
			}
		}
		while ($full);

		return $copied;
	}

	/** Rows to read by the next query on a table, after $rows rows of $size bytes in all. */
	private static function limit(int $rows, int $size): int
	{
		return max(1, min(self::BATCH, intdiv($rows * self::BATCH_SIZE, max(1, $size))));
	}

	/**
	 * Removes from the item the kept rows of the table $short whose column $column has one of the values $ids (rows
	 * still on the board after a partial deletion).
	 */
	public function discard(int $item, string $short, string $column, array $ids): void
	{
		$ids = array_fill_keys(array_map('intval', $ids), true);

		if ($ids)
		{
			$this->remove($item, $short, function ($row) use ($column, $ids)
			{
				return isset($row[$column]) && isset($ids[(int) $row[$column]]);
			});
		}
	}

	/** Removes from the item the kept rows of the table $short for which $test is true. */
	public function remove(int $item, string $short, callable $test): void
	{
		foreach ($this->rows($item, $short) as $batch)
		{
			$this->erase(array_keys(array_filter($batch, $test)));
		}
	}

	/** Removes the kept rows $row_ids, the keys of the batches of rows(). */
	public function erase(array $row_ids): void
	{
		if ($row_ids)
		{
			$this->db->sql_query('DELETE FROM ' . $this->table(self::ROWS_TABLE) . ' WHERE ' . $this->db->sql_in_set('row_id', $row_ids));
		}
	}

	/** Erases from the item folder the files that the attachments left in the item do not use. */
	public function discard_files(int $item): void
	{
		$names = array();

		foreach ($this->rows($item, 'attachments') as $batch)
		{
			$names += array_flip($this->file_names($batch));
		}
		$this->delete_files($item, $names);
	}

	/** Items of the private messages of the members $user_ids (deleted accounts). */
	public function owned_by(array $user_ids): array
	{
		$user_ids = array_values(array_filter(array_map('intval', $user_ids)));

		if (!$user_ids)
		{
			return array();
		}
		$result = $this->db->sql_query('SELECT item_id FROM ' . $this->table(self::ITEMS_TABLE) . '
			WHERE ' . $this->db->sql_in_set('item_owner', $user_ids));
		$items = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$items[] = (int) $row['item_id'];
		}
		$this->db->sql_freeresult($result);

		return $items;
	}

	/** Adds rows of the table $short to the item. Returns the size of their data. */
	public function add(int $item, string $short, array $rows): int
	{
		$this->table($short);

		$rows = array_map(function ($row) use ($item, $short)
		{
			return array(
				'item_id' => $item,
				'row_table' => $short,
				'row_data' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
			);
		}, $rows);

		foreach (self::groups($rows) as $group)
		{
			$this->db->sql_multi_insert($this->table(self::ROWS_TABLE), $group);
		}

		return strlen(implode('', array_column($rows, 'row_data')));
	}

	/** The rows $rows by groups that a single query can write. */
	public static function groups(array $rows): \Generator
	{
		$group = array();
		$size = 0;

		foreach ($rows as $row)
		{
			$length = strlen(implode('', $row));

			if ($group && (count($group) === self::BATCH || $size + $length > self::BATCH_SIZE))
			{
				yield $group;
				$group = array();
				$size = 0;
			}
			$group[] = $row;
			$size += $length;
		}

		if ($group)
		{
			yield $group;
		}
	}

	/** Tables of the board kept in the item (short names, without the work tables). */
	public function tables(int $item): array
	{
		$result = $this->db->sql_query('SELECT DISTINCT row_table FROM ' . $this->table(self::ROWS_TABLE) . ' WHERE item_id = ' . (int) $item);
		$tables = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			if (strpos((string) $row['row_table'], '_') !== 0)
			{
				$tables[] = (string) $row['row_table'];
			}
		}
		$this->db->sql_freeresult($result);
		sort($tables);

		return $tables;
	}

	/**
	 * Kept rows of the table $short, by batches, in copy order, with their row id as key.
	 * An unreadable JSON row stops the reading with an exception: nothing is restored from incomplete data.
	 */
	public function rows(int $item, string $short): \Generator
	{
		$last = 0;
		$limit = self::FIRST_BATCH;

		do
		{
			$result = $this->db->sql_query_limit('SELECT row_id, row_data FROM ' . $this->table(self::ROWS_TABLE) . '
				WHERE item_id = ' . (int) $item . "
					AND row_table = '" . $this->db->sql_escape($short) . "'
					AND row_id > " . $last . '
				ORDER BY row_id', $limit);
			$batch = array();
			$size = 0;

			while ($row = $this->db->sql_fetchrow($result))
			{
				$last = (int) $row['row_id'];
				$size += strlen((string) $row['row_data']);
				$data = json_decode((string) $row['row_data'], true);

				if (!is_array($data))
				{
					$this->db->sql_freeresult($result);

					throw new \RuntimeException('recyclebin_json');
				}
				$batch[$last] = $data;
			}
			$this->db->sql_freeresult($result);
			$full = count($batch) === $limit;
			$limit = self::limit(count($batch), $size);

			if ($batch)
			{
				yield $batch;
			}
		}
		while ($full);
	}

	/** Values of a column of the kept rows of the table $short (integers, unique). */
	public function column(int $item, string $short, string $column): array
	{
		return array_keys($this->pairs($item, $short, $column, $column));
	}

	/** Column $value of the kept rows of the table $short, by id (column $column). */
	public function pairs(int $item, string $short, string $column, string $value): array
	{
		$pairs = array();

		foreach ($this->rows($item, $short) as $batch)
		{
			foreach ($batch as $row)
			{
				if (isset($row[$column]))
				{
					$pairs[(int) $row[$column]] = (int) ($row[$value] ?? 0);
				}
			}
		}

		return $pairs;
	}

	/** Place of the forums that are in the bin: forum, parent and followers of each of them. */
	public function followers(): array
	{
		$result = $this->db->sql_query('SELECT item_id FROM ' . $this->table(self::ITEMS_TABLE) . " WHERE item_type = 'forum'");
		$items = array_column($this->db->sql_fetchrowset($result), 'item_id');
		$this->db->sql_freeresult($result);
		$followers = array();

		foreach ($items as $item)
		{
			foreach ($this->rows((int) $item, self::FOLLOWERS) as $batch)
			{
				$followers = array_merge($followers, $batch);
			}
		}

		return $followers;
	}

	/** The forums $siblings with $forum_id before the first of its followers, or at the end when none of them is there. */
	public static function place(array $siblings, int $forum_id, array $followers): array
	{
		$next = array_values(array_intersect($followers, $siblings));
		array_splice($siblings, $next ? array_search($next[0], $siblings, true) : count($siblings), 0, array($forum_id));

		return $siblings;
	}

	/** Folder of the kept files of the item; empty when the attachments folder is unknown. */
	public function files_dir(int $item): string
	{
		$upload_dir = $this->upload_dir();

		return ($upload_dir === '') ? '' : $upload_dir . '/recyclebin/' . (int) $item;
	}

	/**
	 * Copies the files (and thumbnails) of the attachments $rows to the item folder.
	 * Each copy is checked (presence and size). Returns the names of the files present on the board that could not be
	 * kept (empty if everything is kept; a file already missing from the board is not a failure).
	 */
	public function keep_files(int $item, array $rows): array
	{
		$source = $this->upload_dir();
		$names = $this->file_names($rows);

		if (!$names)
		{
			return array();
		}

		if ($source === '' || !is_dir($source))
		{
			return array();
		}
		$target = $this->files_dir($item);
		$failed = array();

		foreach ($names as $name)
		{
			$file = $source . '/' . $name;

			if (!is_file($file) || is_link($file))
			{
				continue;
			}

			if ((!is_dir($target) && !$this->make_dir($target))
				|| !$this->copy_file($file, $target . '/' . $name))
			{
				$failed[] = $name;
			}
		}

		return $failed;
	}

	/**
	 * Puts back the kept files of the item (never overwriting an existing file).
	 * Returns array(number and total size of the files put back, copied files, failed files). The thumbnails are left out
	 * of the number and of the size, as in phpBB's statistics. A file missing from the backup (already missing at
	 * deletion time) is not a failure.
	 */
	public function restore_files(int $item, array $rows): array
	{
		$source = $this->files_dir($item);
		$target = $this->upload_dir();
		$sizes = array_column($rows, 'filesize', 'physical_filename');
		$count = $size = 0;
		$copied = array();
		$failed = array();

		if ($target === '' || !is_dir($source))
		{
			return array($count, $size, $copied, $failed);
		}

		foreach ($this->file_names($rows) as $name)
		{
			if (!is_file($source . '/' . $name) || file_exists($target . '/' . $name))
			{
				continue;
			}

			if ($this->copy_file($source . '/' . $name, $target . '/' . $name))
			{
				$copied[] = $name;

				if (isset($sizes[$name]))
				{
					$count++;
					$size += (int) $sizes[$name];
				}
			}
			else
			{
				$failed[] = $name;
			}
		}

		return array($count, $size, $copied, $failed);
	}

	/** Removes from the attachments folder files put back by restore_files() (cancelled restore). */
	public function unrestore_files(array $names): void
	{
		$target = $this->upload_dir();

		foreach ($names as $name)
		{
			if ($target !== '' && preg_match(self::FILE_PATTERN, $name) && is_file($target . '/' . $name))
			{
				@unlink($target . '/' . $name);
			}
		}
	}

	/**
	 * Erases the item: its rows, its files, then the item itself (an interruption leaves an empty item, never orphan
	 * files). Returns true if every kept file was erased.
	 */
	public function delete(int $item): bool
	{
		$this->db->sql_query('DELETE FROM ' . $this->table(self::ROWS_TABLE) . ' WHERE item_id = ' . (int) $item);
		$complete = $this->delete_files($item);
		$this->db->sql_query('DELETE FROM ' . $this->table(self::ITEMS_TABLE) . ' WHERE item_id = ' . (int) $item);

		return $complete;
	}

	/** Erases the kept files folder of the item, except the files $keep (names as keys); true if it no longer exists. */
	private function delete_files(int $item, array $keep = array()): bool
	{
		$directory = $this->files_dir($item);

		if ($this->upload_dir() === '' || !is_dir($directory) || is_link($directory))
		{
			return true;
		}

		foreach ((array) @scandir($directory) as $name)
		{
			if (is_string($name) && !isset($keep[$name]) && preg_match(self::FILE_PATTERN, $name) && is_file($directory . '/' . $name))
			{
				@unlink($directory . '/' . $name);
			}
		}

		if (!$keep)
		{
			@rmdir($directory);
		}

		return !is_dir($directory);
	}

	/**
	 * Exclusive claim of an item (restore, erasure, purge): atomic change from state $from to BUSY. False if the item
	 * is no longer in that state (already claimed by another action).
	 */
	public function claim(int $item, int $from = self::READY): bool
	{
		$this->db->sql_query('UPDATE ' . $this->table(self::ITEMS_TABLE) . '
			SET item_state = ' . self::BUSY . ', item_lock = ' . time() . '
			WHERE item_id = ' . (int) $item . '
				AND item_state = ' . (int) $from);

		return $this->db->sql_affectedrows() === 1;
	}

	/** Releases a claimed item (cancelled action): restorable again. */
	public function release(int $item): void
	{
		$this->db->sql_query('UPDATE ' . $this->table(self::ITEMS_TABLE) . '
			SET item_state = ' . self::READY . ', item_lock = 0
			WHERE item_id = ' . (int) $item . '
				AND item_state = ' . self::BUSY);
	}

	/** Item reserved for founders: private messages, or attachments of private messages (they have no forum). */
	public static function is_private(array $item): bool
	{
		return $item['item_type'] === 'pm' || ($item['item_type'] === 'attachment' && !(int) $item['item_forum']);
	}

	/**
	 * Listed items, newest first; $private: the items of is_private() included (founders only).
	 * Returns array(rows, total).
	 */
	public function items(int $start, int $limit, bool $private): array
	{
		$where = 'item_state = ' . self::READY . ($private ? '' : " AND item_type <> 'pm' AND (item_type <> 'attachment' OR item_forum <> 0)");
		$result = $this->db->sql_query('SELECT COUNT(item_id) AS total FROM ' . $this->table(self::ITEMS_TABLE) . ' WHERE ' . $where);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);
		$result = $this->db->sql_query_limit('SELECT * FROM ' . $this->table(self::ITEMS_TABLE) . ' WHERE ' . $where . '
			ORDER BY item_time DESC, item_id DESC', $limit, $start);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return array($rows, $total);
	}

	/**
	 * Ids of the items to purge: restorable items older than $before, pending items older than $pending, items claimed
	 * before $pending (interrupted action, to recover).
	 */
	public function expired(int $before, int $pending): array
	{
		$result = $this->db->sql_query_limit('SELECT item_id, item_state FROM ' . $this->table(self::ITEMS_TABLE) . '
			WHERE (item_state = ' . self::READY . ' AND item_time < ' . (int) $before . ')
				OR (item_state = ' . self::PENDING . ' AND item_time < ' . (int) $pending . ')
				OR (item_state = ' . self::BUSY . ' AND item_lock < ' . (int) $pending . ')
			ORDER BY item_id', 200);
		$rows = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[(int) $row['item_id']] = (int) $row['item_state'];
		}
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Creates the files folder of an item. The recyclebin folder gets a .htaccess denying any HTTP access and an empty
	 * index.htm, on top of the protection of phpBB's attachments folder (files/.htaccess).
	 */
	private function make_dir(string $target): bool
	{
		if (!@mkdir($target, 0750, true) && !is_dir($target))
		{
			return false;
		}
		$root = dirname($target);

		if (!is_file($root . '/.htaccess'))
		{
			@file_put_contents($root . '/.htaccess', "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder Allow,Deny\n\tDeny from All\n</IfModule>\n");
		}

		if (!is_file($root . '/index.htm'))
		{
			@file_put_contents($root . '/index.htm', '');
		}

		return true;
	}

	/** Checked copy: target present and of the same size as the source; a partial copy is removed. */
	private function copy_file(string $source, string $target): bool
	{
		if (@copy($source, $target) && is_file($target) && filesize($target) === filesize($source))
		{
			return true;
		}

		if (is_file($target))
		{
			@unlink($target);
		}

		return false;
	}

	/** Valid file names of the attachments $rows (file and thumbnail). */
	private function file_names(array $rows): array
	{
		$names = array();

		foreach ($rows as $row)
		{
			$name = basename((string) ($row['physical_filename'] ?? ''));

			if (!preg_match(self::FILE_PATTERN, $name))
			{
				continue;
			}
			$names[$name] = true;

			if (!empty($row['thumbnail']))
			{
				$names['thumb_' . $name] = true;
			}
		}

		return array_keys($names);
	}
}
