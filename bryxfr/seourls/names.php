<?php

/**
 * Titres des adresses lisibles pendant la requête : forums et groupes lus en une fois, sujets fournis par les listes
 * (forum, recherche, sujet) ou lus un par un (50 au plus, ensuite numéro seul, redirigé vers le titre), messages de la page
 * du sujet (sujet et décalage). Nom d'un forum ou titre d'un sujet lu ici donnés seulement au lecteur qui y a droit
 * (f_list, f_read, et m_approve pour un sujet non approuvé), sinon numéro seul ; nom d'un groupe caché jamais écrit.
 */
namespace bryxfr\seourls;

if (!defined('IN_PHPBB'))
{
	exit;
}

class names
{
	/** Sujets lus un par un au plus par requête. */
	const TOPIC_LOOKUPS = 50;

	/** @var array|null forum_id => nom */
	private $forums;

	/** @var array|null group_id => array(nom, type) */
	private $groups;

	/** @var array topic_id => titre */
	private $topics = array();

	/** @var array post_id => array('topic' => id, 'start' => décalage) */
	private $posts = array();

	/** @var array topic_id => forum_id des sujets lus un par un */
	private $topic_forums = array();

	/** @var int */
	private $lookups = 0;

	private $db;
	private $auth;

	public function __construct(\phpbb\db\driver\driver_interface $db, \phpbb\auth\auth $auth)
	{
		$this->db = $db;
		$this->auth = $auth;
	}

	/** Titre brut d'un forum, d'un sujet ou d'un groupe, sujet et décalage d'un message ; '' ou null s'il est inconnu. */
	public function get(string $type, int $id)
	{
		switch ($type)
		{
			case 'forum':
				return $this->auth->acl_get('f_list', $id) ? ($this->forums()[$id] ?? '') : '';

			case 'group':
				// Groupe caché : numéro seul, son nom n'est jamais écrit dans une adresse.
				return $this->group_public($id) ? ($this->groups()[$id][0] ?? '') : '';

			case 'topic':
				return $this->topic($id);

			case 'post':
				return $this->posts[$id] ?? null;
		}

		return '';
	}

	/** Groupe existant et visible de tous (les groupes cachés gardent l'adresse demandée). */
	public function group_public(int $id): bool
	{
		$group = $this->groups()[$id] ?? null;

		return $group !== null && (int) $group[1] !== GROUP_HIDDEN;
	}

	/** Sujets d'une liste (topic_id, topic_title, topic_moved_id). */
	public function register_topics(array $rows): void
	{
		foreach ($rows as $row)
		{
			if (!is_array($row) || !isset($row['topic_id'], $row['topic_title']))
			{
				continue;
			}
			// Sujet d'une liste montrée au lecteur. Un sujet déplacé (trace) n'apporte pas le titre du sujet visé, dont le
			// forum peut lui être interdit : celui-ci est lu avec contrôle des permissions (topic()).
			if (empty($row['topic_moved_id']))
			{
				$this->topics[(int) $row['topic_id']] = (string) $row['topic_title'];
			}
		}
	}

	/** Messages de la page d'un sujet. */
	public function register_posts(array $post_ids, int $topic_id, int $start): void
	{
		foreach ($post_ids as $post_id)
		{
			$this->posts[(int) $post_id] = array('topic' => $topic_id, 'start' => $start);
		}
	}

	private function topic(int $id): string
	{
		if (!array_key_exists($id, $this->topics))
		{
			if ($this->lookups >= self::TOPIC_LOOKUPS)
			{
				return '';
			}
			$this->lookups++;
			$result = $this->db->sql_query('SELECT topic_title, forum_id, topic_visibility
				FROM ' . TOPICS_TABLE . '
				WHERE topic_id = ' . (int) $id);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			$this->topics[$id] = $row === false ? '' : (string) $row['topic_title'];
			$this->topic_forums[$id] = $row === false ? 0 : (int) $row['forum_id'];

			// Sujet en attente d'approbation ou supprimé en douceur : titre réservé à ceux qui peuvent le voir (m_approve).
			if ($row !== false && (int) $row['topic_visibility'] !== ITEM_APPROVED && !$this->auth->acl_get('m_approve', (int) $row['forum_id']))
			{
				$this->topics[$id] = '';
			}
		}

		if (isset($this->topic_forums[$id]) && !$this->auth->acl_get('f_read', $this->topic_forums[$id]))
		{
			return '';
		}

		return $this->topics[$id];
	}

	private function forums(): array
	{
		if ($this->forums === null)
		{
			$this->forums = array();
			$result = $this->db->sql_query('SELECT forum_id, forum_name FROM ' . FORUMS_TABLE);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->forums[(int) $row['forum_id']] = (string) $row['forum_name'];
			}
			$this->db->sql_freeresult($result);
		}

		return $this->forums;
	}

	private function groups(): array
	{
		if ($this->groups === null)
		{
			$this->groups = array();
			$result = $this->db->sql_query('SELECT group_id, group_name, group_type FROM ' . GROUPS_TABLE);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->groups[(int) $row['group_id']] = array((string) $row['group_name'], (int) $row['group_type']);
			}
			$this->db->sql_freeresult($result);
		}

		return $this->groups;
	}
}
