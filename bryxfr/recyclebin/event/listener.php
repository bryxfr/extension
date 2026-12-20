<?php

/**
 * Corbeille : copie avant effacement définitif, dans la base du forum, de ce que phpBB va supprimer.
 * - Messages (core.delete_posts_in_transaction_before) et sujets (core.delete_topics_before_query) : toutes les
 *   tables vidées par phpBB et les extensions (table_ary), pièces jointes et leurs fichiers ; un sujet supprimé avec
 *   ses messages forme un seul élément. Sujets-traces seuls (topic_moved_id) jamais gardés.
 * - Pièce jointe retirée seule (core.delete_attachments_before, mode attach).
 * - Messages privés retirés d'un dossier (core.delete_pm_before) : exemplaire du membre, message et pièces jointes.
 * - Forum ou catégorie supprimé dans l'ACP (acp_forums, action delete) : aucun événement de phpBB avant l'effacement
 *   des pièces jointes et sondages, donc copie au début de la page (core.user_setup), en attente, confirmée en fin de
 *   page (core.adm_page_footer) si les forums ont disparu, effacée sinon ; une page interrompue est réglée par la purge.
 * Membres supprimés jamais gardés (décision du 14/11/2026, RGPD) : rien n'est copié pendant user_delete(), messages
 * et messages privés effacés avec le compte compris.
 */
namespace bryxfr\recyclebin\event;

use bryxfr\recyclebin\store;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

class listener implements EventSubscriberInterface
{
	/** Suppression de membres en cours : rien n'est gardé. */
	private $users = 0;
	/** Élément en attente de la suppression d'un forum en cours, et forums concernés. */
	private $forum_item = 0;
	/** Sujet → élément des messages supprimés pendant cette page. */
	private $topics = array();
	/** Fichiers de pièces jointes qui n'ont pas pu être sauvegardés pendant la copie en cours. */
	private $failed = array();
	/** Suppression de forum annulée faute de sauvegarde complète des fichiers. */
	private $forum_failed = array();

	private $store;
	private $db;
	private $auth;
	private $request;
	private $user;
	private $log;
	private $table_prefix;

	public function __construct(
		store $store,
		\phpbb\db\driver\driver_interface $db,
		\phpbb\auth\auth $auth,
		\phpbb\request\request_interface $request,
		\phpbb\user $user,
		\phpbb\log\log_interface $log,
		string $table_prefix
	)
	{
		$this->store = $store;
		$this->db = $db;
		$this->auth = $auth;
		$this->request = $request;
		$this->user = $user;
		$this->log = $log;
		$this->table_prefix = $table_prefix;
	}

	public static function getSubscribedEvents()
	{
		// Priorité basse : tables ajoutées à table_ary par les autres extensions comprises.
		return array(
			'core.delete_user_before' => 'users_start',
			'core.delete_user_after' => 'users_end',
			'core.delete_posts_in_transaction_before' => array('posts', -1000),
			'core.delete_topics_before_query' => array('topics', -1000),
			'core.delete_attachments_before' => array('attachments', -1000),
			'core.delete_pm_before' => array('private_messages', -1000),
			'core.user_setup' => 'forum_delete_start',
			'core.adm_page_footer' => 'forum_delete_end',
		);
	}

	public function users_start(): void
	{
		$this->users++;
	}

	/**
	 * Fin de la suppression de comptes : les messages privés gardés pour ces membres (éléments pm dont ils sont le
	 * propriétaire) sont effacés avec leurs fichiers, comme le fait phpBB pour leurs dossiers.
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

	/** Auteur de la suppression. */
	private function actor(): array
	{
		return array('user_id' => (int) ($this->user->data['user_id'] ?? 0), 'username' => (string) ($this->user->data['username'] ?? ''));
	}

	/** Messages supprimés définitivement. */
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
		$label = $is_topic ? $this->topic_title($topic_ids) : $this->field('posts', 'post_subject', 'post_id = ' . min($post_ids));
		$item = $this->store->create($is_topic ? 'topic' : 'post', $label, (int) ($forum_ids[0] ?? 0), 0, $this->actor(), time());
		$in = $this->db->sql_in_set('post_id', $post_ids);

		foreach ($this->tables((array) $event['table_ary'], array('posts', 'reports')) as $short)
		{
			$this->store->snapshot($item, $short, $in);
		}
		$this->names($item, 'SELECT DISTINCT poster_id AS user_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in);
		$this->attachments_where($item, 'in_message = 0 AND ' . $this->db->sql_in_set('post_msg_id', $post_ids));
		$this->abort_on_failure($item);
		$this->store->set($item, array('item_count' => count($post_ids)));

		foreach ($topic_ids as $topic_id)
		{
			$this->topics[$topic_id] = $item;
		}
	}

	/** Sujets supprimés définitivement (après leurs messages, dans le même élément). */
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
		$real = (int) $this->field('topics', 'COUNT(topic_id)', $this->db->sql_in_set('topic_id', $topic_ids) . ' AND topic_moved_id = 0');

		if (!$item && !$real)
		{
			// Sujets-traces seuls : rien à garder.
			return;
		}
		$label = $this->topic_title($topic_ids);

		if (!$item)
		{
			$forum_id = (int) $this->field('topics', 'forum_id', $this->db->sql_in_set('topic_id', $topic_ids));
			$item = $this->store->create('topic', $label, $forum_id, 0, $this->actor(), time());
		}
		else if ($real)
		{
			$this->store->set($item, array('item_type' => 'topic', 'item_label' => $label));
		}
		$in = $this->db->sql_in_set('topic_id', $topic_ids);

		foreach ($this->tables((array) $event['table_ary'], array('topics'), array('topics_track')) as $short)
		{
			$this->store->snapshot($item, $short, $in);
		}
	}

	/** Pièce jointe retirée seule (modification d'un message, ACP, UCP). */
	public function attachments($event): void
	{
		if (!$this->active() || $event['mode'] !== 'attach')
		{
			return;
		}
		$ids = $event['ids'];
		$ids = array_values(array_filter(array_map('intval', is_array($ids) ? $ids : explode(',', (string) $ids))));

		if (!$ids)
		{
			return;
		}
		$where = $this->db->sql_in_set('attach_id', $ids) . ' AND is_orphan = 0';
		$label = (string) $this->field('attachments', 'real_filename', $where);

		if ($label === '')
		{
			return;
		}
		$forum_id = (int) $this->field('posts', 'forum_id', 'post_id = ' . (int) $this->field('attachments', 'post_msg_id', $where . ' AND in_message = 0'));
		$item = $this->store->create('attachment', $label, $forum_id, 0, $this->actor(), time());
		$count = $this->attachments_where($item, $where);
		$this->abort_on_failure($item);
		$this->store->set($item, array('item_count' => $count));
	}

	/** Messages privés retirés du dossier d'un membre. */
	public function private_messages($event): void
	{
		$msg_ids = array_values(array_filter(array_map('intval', (array) $event['msg_ids'])));
		$user_id = (int) $event['user_id'];

		if (!$this->active() || !$msg_ids || $user_id <= ANONYMOUS)
		{
			return;
		}
		$in = $this->db->sql_in_set('msg_id', $msg_ids);
		$item = $this->store->create('pm', '', 0, $user_id, $this->actor(), time());
		$count = $this->store->snapshot($item, 'privmsgs_to', $in . ' AND user_id = ' . $user_id);

		if (!$count)
		{
			$this->store->delete($item);

			return;
		}
		$this->store->snapshot($item, 'privmsgs', $in);
		$this->names($item, 'SELECT DISTINCT author_id AS user_id FROM ' . $this->table_prefix . 'privmsgs WHERE ' . $in);
		$this->attachments_where($item, 'in_message = 1 AND ' . $this->db->sql_in_set('post_msg_id', $msg_ids));
		$this->abort_on_failure($item);
		$this->store->set($item, array('item_count' => $count));
	}

	/** Suppression d'un forum ou d'une catégorie dans l'ACP : copie en attente avant que phpBB ne commence. */
	public function forum_delete_start(): void
	{
		// Module natif (i=acp_forums, i=forums) ou module de remplacement de l'hébergement (i=acp_hs_forums), dont le
		// formulaire de suppression porte ce nom.
		if (!defined('IN_ADMIN') || $this->forum_item || $this->users
			|| !in_array(ltrim($this->request->variable('i', ''), '-'), array('acp_forums', 'forums', 'acp_hs_forums'), true)
			|| $this->request->variable('action', '') !== 'delete'
			|| !$this->request->is_set_post('update')
			|| !$this->auth->acl_get('a_forumdel'))
		{
			return;
		}
		$forum_id = $this->request->variable('f', 0);
		$result = $this->db->sql_query('SELECT forum_id, forum_name, left_id, right_id
			FROM ' . $this->table_prefix . 'forums
			WHERE forum_id = ' . (int) $forum_id);
		$forum = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$forum)
		{
			return;
		}
		$children = array();

		if ($this->request->variable('action_subforums', '') === 'delete')
		{
			$result = $this->db->sql_query('SELECT forum_id
				FROM ' . $this->table_prefix . 'forums
				WHERE left_id > ' . (int) $forum['left_id'] . '
					AND right_id < ' . (int) $forum['right_id']);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$children[] = (int) $row['forum_id'];
			}
			$this->db->sql_freeresult($result);
		}
		$forums = array_merge(array($forum_id), $children);
		$content = $this->request->variable('action_posts', '') === 'delete' ? $forums : $children;
		$item = $this->store->create('forum', (string) $forum['forum_name'], $forum_id, 0, $this->actor(), time(), store::PENDING);
		$this->capture_forums($item, $forums, $content);

		if ($this->failed)
		{
			// Sauvegarde incomplète : phpBB ne reçoit pas la confirmation, rien n'est supprimé ; erreur en fin de page.
			$this->forum_failed = $this->failed;
			$this->failed = array();
			$this->store->delete($item);
			$this->request->overwrite('update', null, \phpbb\request\request_interface::POST);
			$this->request->overwrite('update', null, \phpbb\request\request_interface::REQUEST);

			return;
		}
		$this->forum_item = $item;
	}

	/** Fin de la page de suppression : élément gardé si les forums ont disparu, effacé sinon. */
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
	 * Copie des forums $forums (lignes, permissions, abonnements) et du contenu des forums $content (sujets, messages,
	 * sondages, signets, abonnements, rapports, pièces jointes et fichiers).
	 */
	public function capture_forums(int $item, array $forums, array $content): void
	{
		$in = $this->db->sql_in_set('forum_id', $forums);

		foreach (array('forums', 'acl_groups', 'acl_users', 'forums_access', 'forums_watch') as $short)
		{
			$this->store->snapshot($item, $short, $in);
		}

		if (!$content)
		{
			return;
		}
		$in = $this->db->sql_in_set('forum_id', $content);
		$topics = 'topic_id IN (SELECT topic_id FROM ' . $this->table_prefix . 'topics WHERE ' . $in . ')';
		$posts = 'post_id IN (SELECT post_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in . ')';
		$this->store->snapshot($item, 'topics', $in . ' AND topic_moved_id = 0');
		$count = $this->store->snapshot($item, 'posts', $in);

		foreach (array('poll_options', 'poll_votes', 'bookmarks', 'topics_watch', 'topics_posted') as $short)
		{
			$this->store->snapshot($item, $short, $topics);
		}
		$this->store->snapshot($item, 'reports', $posts);
		$this->names($item, 'SELECT DISTINCT poster_id AS user_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in);
		$this->attachments_where($item, 'in_message = 0 AND ' . $topics);
		$this->store->set($item, array('item_count' => $count));
	}

	/**
	 * Règle un élément de forum en attente : gardé (restaurable) si l'un de ses forums ou de ses sujets n'existe plus,
	 * effacé sinon (suppression refusée ou abandonnée).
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
			// Suppression partielle (interrompue) : seules les lignes réellement supprimées restent restaurables.
			self::prune($store, $db, $prefix, $item);
			$store->set($item, array('item_state' => store::READY, 'item_time' => time()));
		}
		else
		{
			$store->delete($item);
		}
	}

	/**
	 * Retire d'un élément de forum les lignes encore présentes sur le forum : forums restés en place (leurs lignes de
	 * forum, de permissions et d'abonnements), sujets restés en place (et leur contenu), messages restés en place (et
	 * leurs rapports et pièces jointes, fichiers compris).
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

		foreach (array('forums', 'acl_groups', 'acl_users', 'forums_access', 'forums_watch') as $short)
		{
			$store->discard($item, $short, 'forum_id', $forums);
		}

		foreach (array('topics', 'poll_options', 'poll_votes', 'bookmarks', 'topics_watch', 'topics_posted') as $short)
		{
			$store->discard($item, $short, 'topic_id', $topics);
		}

		foreach (array('posts', 'reports') as $short)
		{
			$store->discard($item, $short, 'post_id', $posts);
		}
		$store->discard_files($item, $store->discard($item, 'attachments', 'post_msg_id', $posts));
		$store->set($item, array('item_count' => count($store->column($item, 'posts', 'post_id'))));
	}

	/** Pièces jointes répondant à $where et leurs fichiers ; nombre gardé. */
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
	 * Sauvegarde des fichiers incomplète : la suppression est annulée avant que phpBB n'efface quoi que ce soit
	 * (transaction de phpBB annulée si elle est ouverte), l'élément est retiré, l'échec journalisé et signalé.
	 */
	private function abort_on_failure(int $item): void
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
		$this->store->delete($item);
		$this->report_failure($failed);
	}

	/** Journal critique et message d'erreur : fichiers de pièces jointes non sauvegardés, suppression annulée. */
	private function report_failure(array $failed): void
	{
		$this->log->add('critical', (int) ($this->user->data['user_id'] ?? ANONYMOUS), (string) ($this->user->ip ?? ''), 'LOG_BRYXFR_RECYCLEBIN_FILES_FAILED', false,
			array(implode(', ', array_slice($failed, 0, 20))));
		$this->user->add_lang_ext('bryxfr/recyclebin', 'recyclebin_common');
		trigger_error($this->user->lang('BRYXFR_RECYCLEBIN_FILES_FAILED'), E_USER_WARNING);
	}

	/** Pseudos des auteurs (table de travail _names), repris en Invité si leur compte n'existe plus à la restauration. */
	private function names(int $item, string $users_sql): void
	{
		$result = $this->db->sql_query('SELECT user_id, username FROM ' . $this->table_prefix . 'users WHERE user_id IN (' . $users_sql . ')');
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);
		$this->store->add($item, '_names', $rows);
	}

	/** Noms courts des tables à copier : $default, puis celles de table_ary (extensions comprises), sauf $skip. */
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

	private function topic_title(array $topic_ids): string
	{
		return $topic_ids ? (string) $this->field('topics', 'topic_title', 'topic_id = ' . min($topic_ids)) : '';
	}

	private function field(string $short, string $expression, string $where)
	{
		$result = $this->db->sql_query_limit('SELECT ' . $expression . ' AS value FROM ' . $this->table_prefix . $short . ' WHERE ' . $where, 1);
		$value = $this->db->sql_fetchfield('value');
		$this->db->sql_freeresult($result);

		return $value === false ? '' : $value;
	}
}
