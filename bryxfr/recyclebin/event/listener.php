<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin\event;

use bryxfr\recyclebin\store;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Copies, in the board database, what phpBB is about to delete permanently.
 * - Posts (core.delete_posts_in_transaction_before) and topics (core.delete_topics_before_query): every table emptied
 *   by phpBB and the extensions (table_ary), attachments and their files; a topic deleted with its posts makes a
 *   single item. Topics deleted without posts are never kept: shadow topics (topic_moved_id), and those emptied by a
 *   merge or a move of their posts.
 * - Attachments removed alone (core.delete_attachments_before): some of them (mode attach) or all those of a member
 *   (mode user).
 * - Private messages removed from a folder (core.delete_pm_before): the member's copy, the message and attachments.
 * - Forum or category deleted in the ACP (acp_forums, action delete): phpBB has no event before it erases the
 *   attachments and polls, so the copy is made at the start of the page (core.user_setup) as a pending item,
 *   confirmed at the end of the page (core.adm_page_footer) if the forums are gone, erased otherwise; an interrupted
 *   page is settled by the purge task. Same way for the content of a forum turned into a category or a link, and for
 *   the sub-forums of a category turned into a link (core.acp_manage_forums_update_data_before).
 * Deleted members are never kept (privacy): nothing is copied during user_delete(), including the posts and private
 * messages erased with the account.
 */
class listener implements EventSubscriberInterface
{
	/** Tables of phpBB kept with a deleted forum: rows of the forum itself, of its topics, and of their posts. */
	private const FORUM_TABLES = array('forums', 'acl_groups', 'acl_users', 'forums_access', 'forums_watch');
	private const TOPIC_TABLES = array('topics', 'poll_options', 'poll_votes', 'bookmarks', 'topics_watch', 'topics_posted');
	private const POST_TABLES = array('posts', 'reports', 'warnings');

	/** @var int Member deletion in progress: nothing is kept. */
	private $users = 0;
	/** @var bool Whether phpBB recounts the posts of the members for the deletion in progress (not when it prunes a forum). */
	private $recount = true;
	/** @var int Pending item of the forum deletion in progress. */
	private $forum_item = 0;
	/** @var array Topic id => item of the posts deleted during this page. */
	private $topics = array();
	/** @var array Attachment files that could not be kept during the current copy. */
	private $failed = array();
	/** @var array Files of a forum deletion cancelled because they could not all be kept. */
	private $forum_failed = array();

	private $store;
	private $db;
	private $auth;
	private $request;
	private $user;
	private $log;
	private $table_prefix;
	private $dispatcher;

	/** $dispatcher: null until the cache is purged after an update from 1.0.11. */
	public function __construct(
		store $store,
		\phpbb\db\driver\driver_interface $db,
		\phpbb\auth\auth $auth,
		\phpbb\request\request_interface $request,
		\phpbb\user $user,
		\phpbb\log\log_interface $log,
		string $table_prefix,
		?\phpbb\event\dispatcher_interface $dispatcher = null
	)
	{
		$this->store = $store;
		$this->db = $db;
		$this->auth = $auth;
		$this->request = $request;
		$this->user = $user;
		$this->log = $log;
		$this->table_prefix = $table_prefix;
		$this->dispatcher = $dispatcher;
	}

	public static function getSubscribedEvents()
	{
		// Low priority: tables added to table_ary by other extensions are included.
		return array(
			'core.delete_user_before' => 'users_start',
			'core.delete_user_after' => 'users_end',
			'core.delete_posts_before' => 'posts_start',
			'core.delete_posts_in_transaction_before' => array('posts', -1000),
			'core.delete_topics_before_query' => array('topics', -1000),
			'core.delete_attachments_before' => array('attachments', -1000),
			'core.delete_pm_before' => array('private_messages', -1000),
			'core.user_setup' => 'forum_delete_start',
			'core.acp_manage_forums_update_data_before' => 'forum_type_start',
			'core.adm_page_footer' => 'forum_delete_end',
		);
	}

	public function users_start(): void
	{
		$this->users++;
	}

	/**
	 * End of an account deletion: the private messages kept for these members (pm items they own) are erased with
	 * their files, as phpBB does with their folders.
	 */
	public function users_end($event = null): void
	{
		$this->users = max(0, $this->users - 1);

		if ($event === null)
		{
			return;
		}

		foreach ($this->store->owned_by((array) $event['user_ids']) as $item)
		{
			if ($this->store->claim($item))
			{
				$this->store->delete($item);
			}
		}
	}

	private function active(): bool
	{
		return $this->users === 0 && $this->forum_item === 0;
	}

	/**
	 * Author of the deletion. Nobody when phpBB prunes a forum by itself: it does so in the page of any visitor.
	 */
	private function actor(): array
	{
		if (!$this->recount && !defined('IN_ADMIN'))
		{
			return array('user_id' => 0, 'username' => '');
		}

		return array('user_id' => (int) ($this->user->data['user_id'] ?? 0), 'username' => (string) ($this->user->data['username'] ?? ''));
	}

	/**
	 * Start of a deletion of posts. phpBB leaves the counters of the members and of the board as they are when it prunes a
	 * forum (topics deleted without recount); delete_post(), without recount too, updates them by itself.
	 */
	public function posts_start($event): void
	{
		$this->recount = $event['post_count_sync'] || $event['where_type'] !== 'topic_id';
	}

	/** Posts deleted permanently. */
	public function posts($event): void
	{
		$post_ids = array_values(array_filter(array_map('intval', (array) $event['post_ids'])));

		if (!$this->active() || !$post_ids)
		{
			return;
		}
		$topic_ids = array_values(array_unique(array_filter(array_map('intval', (array) $event['topic_ids']))));
		$forum_ids = array_values(array_filter(array_map('intval', (array) $event['forum_ids'])));
		$is_topic = $event['where_type'] === 'topic_id';
		$in = $this->db->sql_in_set('post_id', $post_ids);
		$label = $is_topic ? '' : $this->label('posts', $in);

		if ($label === '')
		{
			// A reply may have no subject: it goes under the title of its topic.
			$label = $this->label('topics', $this->db->sql_in_set('topic_id', $topic_ids));
		}
		$item = $this->store->create($is_topic ? 'topic' : 'post', $label, (int) ($forum_ids[0] ?? 0), 0, $this->actor(), time());

		foreach ($this->tables((array) $event['table_ary'], array('posts', 'reports')) as $short)
		{
			$this->store->snapshot($item, $short, $in);
		}
		$this->names($item, 'SELECT DISTINCT poster_id AS user_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in);
		$this->attachments_where($item, 'in_message = 0 AND ' . $this->db->sql_in_set('post_msg_id', $post_ids));
		$this->abort_on_failure($item);
		$this->store->set($item, array('item_count' => count($post_ids)));

		if (!$is_topic)
		{
			$this->remaining_posts($item, $topic_ids, $post_ids);
		}

		if (!$this->recount)
		{
			$this->store->add($item, store::NOT_COUNTED, array(array('posts' => count($post_ids))));
		}

		foreach ($topic_ids as $topic_id)
		{
			$this->topics[$topic_id] = $item;
		}
	}

	/** Topics deleted permanently (after their posts, in the same item). */
	public function topics($event): void
	{
		$topic_ids = array_values(array_filter(array_map('intval', (array) $event['topic_ids'])));

		if (!$this->active() || !$topic_ids)
		{
			return;
		}
		$item = 0;

		foreach ($topic_ids as $topic_id)
		{
			if (isset($this->topics[$topic_id]))
			{
				$item = $this->topics[$topic_id];
				break;
			}
		}

		if (!$item)
		{
			// Shadow topics, or topics emptied by a merge or a move of their posts: nothing to keep.
			return;
		}
		$in = $this->db->sql_in_set('topic_id', $topic_ids);

		if (!array_diff(array_keys($this->topics, $item, true), $topic_ids))
		{
			// Otherwise the item also has posts of other topics, as all those of a member: it keeps their titles.
			$this->store->set($item, array('item_type' => 'topic', 'item_label' => $this->label('topics', $in . ' AND topic_moved_id = 0')));
		}

		foreach ($this->tables((array) $event['table_ary'], array('topics'), array('topics_track')) as $short)
		{
			$this->store->snapshot($item, $short, $in);
		}
	}

	/** Attachments removed without their messages (post edit, ACP, UCP), or all those of a member (ACP). */
	public function attachments($event): void
	{
		$columns = array('attach' => 'attach_id', 'user' => 'poster_id');

		if (!$this->active() || !isset($columns[$event['mode']]))
		{
			return;
		}
		$ids = $event['ids'];
		$ids = array_values(array_filter(array_map('intval', is_array($ids) ? $ids : explode(',', (string) $ids))));

		if (!$ids)
		{
			return;
		}
		$where = $this->db->sql_in_set($columns[$event['mode']], $ids) . ' AND is_orphan = 0';
		$in_posts = $where . ' AND in_message = 0';
		$in_messages = $where . ' AND in_message = 1';
		$label = $this->label('attachments', $in_posts);
		$items = array();

		if ($label !== '')
		{
			$forum_id = (int) $this->field('posts', 'forum_id', 'post_id = ' . (int) $this->field('attachments', 'post_msg_id', $in_posts));
			$items[] = $this->attachments_alone($label, $forum_id, 0, $in_posts);
		}

		// Private messages: an item for each member, for founders only, without the names of the files.
		$result = $this->db->sql_query('SELECT DISTINCT poster_id
			FROM ' . $this->table_prefix . 'attachments
			WHERE ' . $in_messages);
		$owners = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'poster_id'));
		$this->db->sql_freeresult($result);

		foreach ($owners as $owner)
		{
			$items[] = $this->attachments_alone('', 0, $owner, $in_messages . ' AND poster_id = ' . $owner);
		}
		$this->abort_on_failure(...$items);
	}

	/** Item of the attachments matching $where, removed without their message. */
	private function attachments_alone(string $label, int $forum_id, int $owner, string $where): int
	{
		$item = $this->store->create('attachment', $label, $forum_id, $owner, $this->actor(), time());
		$this->store->set($item, array('item_count' => $this->attachments_where($item, $where)));

		return $item;
	}

	/** Private messages removed from a member's folder. */
	public function private_messages($event): void
	{
		$msg_ids = array_values(array_filter(array_map('intval', (array) $event['msg_ids'])));
		$user_id = (int) $event['user_id'];

		if (!$this->active() || !$msg_ids || $user_id <= ANONYMOUS)
		{
			return;
		}
		$item = $this->store->create('pm', '', 0, $user_id, $this->actor(), time());
		// Only the copies phpBB removes, without the messages already withdrawn by their author: these have no text left.
		$count = $this->store->snapshot($item, 'privmsgs_to', $this->db->sql_in_set('msg_id', $msg_ids) . '
			AND user_id = ' . $user_id . '
			AND folder_id = ' . (int) $event['folder_id'] . '
			AND pm_deleted = 0');

		if (!$count)
		{
			$this->store->delete($item);

			return;
		}
		$msg_ids = $this->store->column($item, 'privmsgs_to', 'msg_id');
		$in = $this->db->sql_in_set('msg_id', $msg_ids);
		$this->store->snapshot($item, 'privmsgs', $in);
		$this->names($item, 'SELECT DISTINCT author_id AS user_id FROM ' . $this->table_prefix . 'privmsgs WHERE ' . $in);
		$this->attachments_where($item, 'in_message = 1 AND ' . $this->db->sql_in_set('post_msg_id', $msg_ids));
		$this->abort_on_failure($item);
		$this->store->set($item, array('item_count' => $count));
	}

	/** Forum or category deletion in the ACP: pending copy before phpBB starts. */
	public function forum_delete_start(): void
	{
		// phpBB forum management module (i=acp_forums or i=forums). adm/index.php defines IN_ADMIN only after this event,
		// once it has checked the administration session.
		if (!defined('ADMIN_START') || empty($this->user->data['session_admin']) || $this->forum_item || $this->users
			|| !in_array(ltrim($this->request->variable('i', ''), '-'), array('acp_forums', 'forums'), true)
			|| $this->request->variable('action', '') !== 'delete'
			|| !$this->request->is_set_post('update')
			|| !$this->auth->acl_get('a_forumdel')
			|| !check_form_key('acp_forums'))
		{
			return;
		}
		$forum = $this->forum($this->request->variable('f', 0));

		if (!$forum)
		{
			return;
		}
		$forum_id = (int) $forum['forum_id'];
		$children = $this->request->variable('action_subforums', '') === 'delete' ? $this->children($forum) : array();
		$forums = array_merge(array($forum_id), $children);
		$content = $this->request->variable('action_posts', '') === 'delete' ? $forums : $children;

		if (!$this->forum_start($forum_id, (string) $forum['forum_name'], $forums, $content))
		{
			// Incomplete copy: phpBB does not get the confirmation, nothing is deleted; error at the end of the page.
			$this->forum_failed = $this->failed;
			$this->failed = array();
			$this->request->overwrite('update', null, \phpbb\request\request_interface::POST);
			$this->request->overwrite('update', null, \phpbb\request\request_interface::REQUEST);
		}
	}

	/**
	 * Forum about to be changed in the ACP: pending copy of the content deleted with a forum that becomes a category or a
	 * link, or of the sub-forums deleted with a category that becomes a link.
	 */
	public function forum_type_start($event): void
	{
		$data = $event['forum_data_sql'];
		$forum = $this->active() ? $this->forum((int) ($data['forum_id'] ?? 0)) : null;

		if (!$forum || (int) $forum['forum_type'] === (int) $data['forum_type'])
		{
			return;
		}
		$forum_id = (int) $forum['forum_id'];
		$copied = true;

		if ((int) $forum['forum_type'] === FORUM_POST)
		{
			if (($data['type_action'] ?? '') === 'delete')
			{
				$copied = $this->forum_start($forum_id, (string) $forum['forum_name'], array(), array($forum_id));
			}
		}
		else if ((int) $data['forum_type'] === FORUM_LINK && $this->request->variable('action_subforums', '') === 'delete')
		{
			$children = $this->children($forum);
			$copied = !$children || $this->forum_start($forum_id, $this->label('forums', $this->db->sql_in_set('forum_id', $children)), $children, $children);
		}

		if (!$copied)
		{
			// Error before phpBB changes anything.
			$failed = $this->failed;
			$this->failed = array();
			$this->report_failure($failed);
		}
	}

	/**
	 * Pending copy of the forums $forums and of the content of the forums $content, that phpBB is about to delete in this
	 * page. False, without item, when some files could not be kept ($failed).
	 */
	private function forum_start(int $forum_id, string $label, array $forums, array $content): bool
	{
		// The copy of a large forum comes on top of its deletion by phpBB, in the same page.
		@set_time_limit(0);
		@ignore_user_abort(true);
		$item = $this->store->create('forum', $label, $forum_id, 0, $this->actor(), time(), store::PENDING);
		$this->capture_forums($item, $forums, $content);

		if ($this->failed)
		{
			$this->store->delete($item);

			return false;
		}
		$this->forum_item = $item;

		return true;
	}

	/** Forum with its type and its place in the tree, null when there is none. */
	private function forum(int $forum_id): ?array
	{
		$result = $this->db->sql_query('SELECT forum_id, forum_name, forum_type, left_id, right_id
			FROM ' . $this->table_prefix . 'forums
			WHERE forum_id = ' . (int) $forum_id);
		$forum = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $forum ?: null;
	}

	/** Ids of the sub-forums of a forum, at every level: those that phpBB deletes with it, even when their order is damaged. */
	private function children(array $forum): array
	{
		$result = $this->db->sql_query('SELECT forum_id
			FROM ' . $this->table_prefix . 'forums
			WHERE left_id BETWEEN ' . (int) $forum['left_id'] . ' AND ' . (int) $forum['right_id'] . '
				AND forum_id <> ' . (int) $forum['forum_id'] . '
			ORDER BY left_id');
		$children = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'forum_id'));
		$this->db->sql_freeresult($result);

		return $children;
	}

	/** End of the deletion page: item kept if the forums are gone, erased otherwise. */
	public function forum_delete_end(): void
	{
		if ($this->forum_failed)
		{
			$failed = $this->forum_failed;
			$this->forum_failed = array();
			$this->report_failure($failed);
		}

		if ($this->forum_item)
		{
			self::settle($this->store, $this->db, $this->table_prefix, $this->forum_item);
			$this->forum_item = 0;
		}
	}

	/**
	 * Copies the forums $forums (rows, permissions, subscriptions, place) and the content of the forums $content (topics,
	 * posts, polls, bookmarks, subscriptions, reports, warnings, attachments and files).
	 */
	public function capture_forums(int $item, array $forums, array $content): void
	{
		$post_tables = $this->post_tables();

		foreach (array_merge(self::FORUM_TABLES, self::TOPIC_TABLES, self::POST_TABLES, $post_tables) as $short)
		{
			// Before the transaction, which phpBB cancels for a table that does not exist.
			$this->store->columns($short);
		}
		// The board as it is at one instant: a post moved or deleted by a moderator meanwhile would lose its topic.
		$this->db->sql_transaction('begin');

		if ($forums)
		{
			$in = $this->db->sql_in_set('forum_id', $forums);

			foreach (self::FORUM_TABLES as $short)
			{
				$this->store->snapshot($item, $short, $in);
			}
			$this->store->add($item, store::FOLLOWERS, $this->followers($forums));
		}

		if ($content)
		{
			$this->capture_content($item, $content, $post_tables);
		}
		$this->db->sql_transaction('commit');
	}

	/** Copies the content of the forums $content, with the rows of its posts in the tables $post_tables of the extensions. */
	private function capture_content(int $item, array $content, array $post_tables): void
	{
		$in = $this->db->sql_in_set('forum_id', $content);
		// Nothing of what is written during the copy, for the databases that do not read it all at one instant.
		$last_post = (int) $this->field('posts', 'MAX(post_id)', $in);
		$in_topics = $in . ' AND topic_first_post_id <= ' . $last_post;
		$in_posts = $in . ' AND post_id <= ' . $last_post;
		$topics = 'topic_id IN (SELECT topic_id FROM ' . $this->table_prefix . 'topics WHERE ' . $in_topics . ')';
		$posts = 'post_id IN (SELECT post_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in_posts . ')';
		$this->store->snapshot($item, 'topics', $in_topics . ' AND topic_moved_id = 0');
		$count = $this->store->snapshot($item, 'posts', $in_posts);

		foreach (array_diff(self::TOPIC_TABLES, array('topics')) as $short)
		{
			$this->store->snapshot($item, $short, $topics);
		}

		foreach (array_merge(array_diff(self::POST_TABLES, array('posts')), $post_tables) as $short)
		{
			$this->store->snapshot($item, $short, $posts);
		}
		$this->names($item, 'SELECT DISTINCT poster_id AS user_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in_posts);
		$this->attachments_where($item, 'in_message = 0 AND ' . $topics);
		$this->store->set($item, array('item_count' => $count));
	}

	/**
	 * Forums that follow each of the forums $forums under the same parent, in their order: a restore puts it back before
	 * them. Those already in the bin have their place among the others, because they may come back first.
	 */
	private function followers(array $forums): array
	{
		$result = $this->db->sql_query('SELECT forum_id, parent_id
			FROM ' . $this->table_prefix . 'forums
			ORDER BY left_id');
		$siblings = $rows = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$siblings[(int) $row['parent_id']][] = (int) $row['forum_id'];
		}
		$this->db->sql_freeresult($result);

		foreach ($this->store->followers() as $row)
		{
			$parent_id = (int) $row['parent_id'];
			$siblings[$parent_id] = store::place($siblings[$parent_id] ?? array(), (int) $row['forum_id'], $row['followers']);
		}

		foreach ($siblings as $parent_id => $forum_ids)
		{
			foreach (array_intersect($forum_ids, $forums) as $place => $forum_id)
			{
				$rows[] = array('forum_id' => $forum_id, 'parent_id' => $parent_id, 'followers' => array_slice($forum_ids, $place + 1));
			}
		}

		return $rows;
	}

	/** Short names of the tables of the extensions with rows of posts: phpBB does not list them when it deletes a forum. */
	private function post_tables(): array
	{
		if ($this->dispatcher === null)
		{
			return array();
		}
		$table_ary = array();

		/**
		 * Tables of the extensions kept with the posts of a deleted forum
		 *
		 * @event bryxfr.recyclebin.post_tables
		 * @var	array	table_ary	Full names of the tables, which have a post_id column
		 * @since 1.0.12
		 */
		$vars = array('table_ary');
		extract($this->dispatcher->trigger_event('bryxfr.recyclebin.post_tables', compact($vars)));

		return $this->tables((array) $table_ary, array(), self::POST_TABLES);
	}

	/**
	 * Settles a pending forum item: kept (restorable) if one of its forums or topics no longer exists, erased
	 * otherwise (deletion refused or abandoned).
	 */
	public static function settle(store $store, \phpbb\db\driver\driver_interface $db, string $prefix, int $item): void
	{
		$gone = false;

		foreach (array('forums' => 'forum_id', 'topics' => 'topic_id') as $short => $column)
		{
			$ids = $store->column($item, $short, $column);

			if (!$ids)
			{
				continue;
			}
			$result = $db->sql_query('SELECT COUNT(' . $column . ') AS total FROM ' . $prefix . $short . ' WHERE ' . $db->sql_in_set($column, $ids));
			$present = (int) $db->sql_fetchfield('total');
			$db->sql_freeresult($result);

			if ($present < count($ids))
			{
				$gone = true;
				break;
			}
		}

		if ($gone)
		{
			// Partial (interrupted) deletion: only the rows really deleted stay restorable.
			self::prune($store, $db, $prefix, $item);
			$store->set($item, array('item_state' => store::READY, 'item_time' => time()));
		}
		else
		{
			$store->delete($item);
		}
	}

	/**
	 * Removes from a forum item the rows still present on the board: remaining forums (their forum, permission and
	 * subscription rows), remaining topics (and their content), remaining posts (and their reports, warnings, rows of the
	 * extensions and attachments, files included).
	 */
	private static function prune(store $store, \phpbb\db\driver\driver_interface $db, string $prefix, int $item): void
	{
		$present = static function (string $short, string $column) use ($store, $db, $prefix, $item): array
		{
			$ids = array();

			foreach (array_chunk($store->column($item, $short, $column), 500) as $chunk)
			{
				$result = $db->sql_query('SELECT ' . $column . ' AS id FROM ' . $prefix . $short . ' WHERE ' . $db->sql_in_set($column, $chunk));

				while ($row = $db->sql_fetchrow($result))
				{
					$ids[] = (int) $row['id'];
				}
				$db->sql_freeresult($result);
			}

			return $ids;
		};
		$forums = $present('forums', 'forum_id');
		$topics = $present('topics', 'topic_id');
		$posts = $present('posts', 'post_id');

		foreach (array_merge(self::FORUM_TABLES, array(store::FOLLOWERS)) as $short)
		{
			$store->discard($item, $short, 'forum_id', $forums);
		}

		foreach (self::TOPIC_TABLES as $short)
		{
			$store->discard($item, $short, 'topic_id', $topics);
		}

		// Tables of the extensions included.
		foreach (array_diff($store->tables($item), self::FORUM_TABLES, self::TOPIC_TABLES, array('attachments')) as $short)
		{
			$store->discard($item, $short, 'post_id', $posts);
		}
		$store->discard($item, 'attachments', 'post_msg_id', $posts);
		$store->discard_files($item);
		$store->set($item, array('item_count' => count($store->column($item, 'posts', 'post_id'))));
	}

	/** Keeps the attachments matching $where and their files; returns the number kept. */
	private function attachments_where(int $item, string $where): int
	{
		$result = $this->db->sql_query('SELECT * FROM ' . $this->table_prefix . 'attachments WHERE ' . $where);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if ($rows)
		{
			$this->store->add($item, 'attachments', $rows);
			$this->failed = array_merge($this->failed, $this->store->keep_files($item, $rows));
		}

		return count($rows);
	}

	/**
	 * Incomplete file copy: the deletion is cancelled before phpBB erases anything (phpBB's transaction is rolled back
	 * if open), the items are removed, the failure is logged and reported.
	 */
	private function abort_on_failure(int ...$items): void
	{
		if (!$this->failed)
		{
			return;
		}
		$failed = $this->failed;
		$this->failed = array();

		if ($this->db->get_transaction())
		{
			$this->db->sql_transaction('rollback');
		}
		array_map(array($this->store, 'delete'), $items);
		$this->report_failure($failed);
	}

	/** Critical log entry and error message: attachment files not kept, deletion cancelled. */
	private function report_failure(array $failed): void
	{
		$this->log->add('critical', (int) ($this->user->data['user_id'] ?? ANONYMOUS), (string) ($this->user->ip ?? ''), 'LOG_BRYXFR_RECYCLEBIN_FILES_FAILED', false,
			array(implode(', ', array_slice($failed, 0, 20))));
		$this->user->add_lang_ext('bryxfr/recyclebin', 'recyclebin_common');
		trigger_error($this->user->lang('BRYXFR_RECYCLEBIN_FILES_FAILED'), E_USER_WARNING);
	}

	/** Usernames of the authors (work table _names), used for guest posts if their account no longer exists on restore. */
	private function names(int $item, string $users_sql): void
	{
		$result = $this->db->sql_query('SELECT user_id, username FROM ' . $this->table_prefix . 'users WHERE user_id IN (' . $users_sql . ')');
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);
		$this->store->add($item, '_names', $rows);
	}

	/** Short names of the tables to copy: $default, then those of table_ary (extensions included), except $skip. */
	private function tables(array $table_ary, array $default, array $skip = array()): array
	{
		$tables = $default;

		foreach ($table_ary as $table)
		{
			$short = $this->store->short((string) $table);

			if ($short !== null)
			{
				$tables[] = $short;
			}
		}

		return array_values(array_diff(array_unique($tables), $skip));
	}

	/**
	 * One remaining post of each topic of the posts $post_ids, about to be deleted: it leads to the right topic when this
	 * one is merged into another before the restore.
	 */
	private function remaining_posts(int $item, array $topic_ids, array $post_ids): void
	{
		$result = $this->db->sql_query('SELECT topic_id, MIN(post_id) AS post_id
			FROM ' . $this->table_prefix . 'posts
			WHERE ' . $this->db->sql_in_set('topic_id', $topic_ids) . '
				AND ' . $this->db->sql_in_set('post_id', $post_ids, true) . '
			GROUP BY topic_id');
		$this->store->add($item, store::REMAINING_POSTS, $this->db->sql_fetchrowset($result));
		$this->db->sql_freeresult($result);
	}

	/** Label of an item, after its rows of the table $short. */
	private function label(string $short, string $where): string
	{
		[$key, $name] = store::NAMED_ROWS[$short];
		$result = $this->db->sql_query('SELECT ' . $name . ' AS name
			FROM ' . $this->table_prefix . $short . '
			WHERE ' . $where . '
			ORDER BY ' . $key);
		$names = array_column($this->db->sql_fetchrowset($result), 'name');
		$this->db->sql_freeresult($result);

		return store::label($names);
	}

	private function field(string $short, string $expression, string $where)
	{
		$result = $this->db->sql_query_limit('SELECT ' . $expression . ' AS value FROM ' . $this->table_prefix . $short . ' WHERE ' . $where, 1);
		$value = $this->db->sql_fetchfield('value');
		$this->db->sql_freeresult($result);

		return $value === false ? '' : $value;
	}
}
