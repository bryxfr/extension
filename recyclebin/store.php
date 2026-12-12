<?php

/**
 * Corbeille : éléments supprimés (table recyclebin) et lignes gardées de chacun (recyclebin_rows : une ligne de table
 * par ligne, en JSON, sous le nom court de sa table, sans préfixe). Fichiers des pièces jointes copiés dans
 * <upload_path>/recyclebin/<élément>/ avant leur effacement par phpBB, remis en place à la restauration.
 * État d'un élément : 0 en attente (suppression d'un forum en cours, confirmée par settle()), 1 restaurable.
 */
namespace bryxfr\recyclebin;

if (!defined('IN_PHPBB'))
{
	exit;
}

final class store
{
	/** Réglage : durée de conservation en jours. */
	public const DAYS_CONFIG = 'hs_recyclebin_days';
	public const DEFAULT_DAYS = 30;
	public const MAX_DAYS = 90;
	/** Élément en attente plus vieux qu'une heure : suppression interrompue, réglé par la purge. */
	public const PENDING_DELAY = 3600;
	public const PENDING = 0;
	public const READY = 1;
	/** Lignes lues ou écrites par passage. */
	private const BATCH = 500;
	/** Clé des tables de phpBB copiées qui en ont une (tri des lots) ; autres tables : toutes leurs colonnes. */
	private const KEYS = array('forums' => array('forum_id'), 'forums_access' => array('forum_id', 'user_id', 'session_id'),
		'topics' => array('topic_id'), 'posts' => array('post_id'), 'bookmarks' => array('topic_id', 'user_id'),
		'topics_posted' => array('user_id', 'topic_id'), 'reports' => array('report_id'), 'privmsgs' => array('msg_id'));
	/** Nom court d'une table de phpBB ou d'une extension (sans préfixe), ou d'une table de travail (_names). */
	private const TABLE_PATTERN = '/\A_?[a-z][a-z0-9_]{0,62}\z/D';
	/** Nom d'un fichier de pièce jointe (physical_filename de phpBB, miniature thumb_<nom>). */
	private const FILE_PATTERN = '/\A[A-Za-z0-9_][A-Za-z0-9_.-]{0,254}\z/D';

	private $db;
	private $prefix;
	private $config;
	private $root_path;

	public function __construct(
		\phpbb\db\driver\driver_interface $db,
		string $prefix,
		\phpbb\config\config $config,
		string $root_path
	)
	{
		$this->db = $db;
		$this->prefix = $prefix;
		$this->config = $config;
		$this->root_path = $root_path;
	}

	/**
	 * Dossier des pièces jointes du forum (upload_path, imposé par la plateforme pour chaque forum), sans barre finale ;
	 * vide s'il n'est pas connu.
	 */
	public function upload_dir(): string
	{
		$path = trim((string) ($this->config['upload_path'] ?? ''));

		if ($path === '' || (strpos($path, '..') !== false))
		{
			return '';
		}

		return rtrim((strpos($path, '/') === 0) ? $path : $this->root_path . $path, '/');
	}

	public function table(string $short): string
	{
		if (!preg_match(self::TABLE_PATTERN, $short))
		{
			throw new \InvalidArgumentException('recyclebin_table');
		}

		return $this->prefix . $short;
	}

	/** Nom court d'une table complète de phpBB (préfixe retiré), null si elle n'a pas le préfixe du forum. */
	public function short(string $table): ?string
	{
		if ($this->prefix === '' || strpos($table, $this->prefix) !== 0)
		{
			return null;
		}
		$short = substr($table, strlen($this->prefix));

		return preg_match(self::TABLE_PATTERN, $short) ? $short : null;
	}

	/** Nouvel élément ; $user : user_id et username de l'auteur de la suppression. */
	public function create(string $type, string $label, int $forum, int $owner, array $user, int $time, int $state = self::READY): int
	{
		$this->db->sql_query('INSERT INTO ' . $this->table('recyclebin') . ' ' . $this->db->sql_build_array('INSERT', array(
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
		$this->db->sql_query('UPDATE ' . $this->table('recyclebin') . ' SET ' . $this->db->sql_build_array('UPDATE', $fields)
			. ' WHERE item_id = ' . (int) $item);
	}

	public function item(int $item): ?array
	{
		$result = $this->db->sql_query('SELECT * FROM ' . $this->table('recyclebin') . ' WHERE item_id = ' . (int) $item);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: null;
	}

	/**
	 * Copie dans l'élément les lignes de la table $short qui répondent à $where, par lots triés sur la clé de la table
	 * (toutes ses colonnes si elle n'en a pas de connue) ; nombre de lignes copiées.
	 */
	public function snapshot(int $item, string $short, string $where): int
	{
		$table = $this->table($short);
		$key = self::KEYS[$short] ?? array_values((array) (new \phpbb\db\tools\factory())->get($this->db)->sql_list_columns($table));
		$order = $key ? ' ORDER BY ' . implode(', ', $key) : '';
		$copied = 0;
		$offset = 0;

		do
		{
			$result = $this->db->sql_query_limit('SELECT * FROM ' . $table . ' WHERE ' . $where . $order, self::BATCH, $offset);
			$rows = $this->db->sql_fetchrowset($result);
			$this->db->sql_freeresult($result);
			$this->add($item, $short, $rows);
			$copied += count($rows);
			$offset += self::BATCH;
		}
		while (count($rows) === self::BATCH);

		return $copied;
	}

	/** Ajoute à l'élément des lignes de la table $short. */
	public function add(int $item, string $short, array $rows): void
	{
		$this->table($short);

		foreach (array_chunk($rows, self::BATCH) as $chunk)
		{
			$insert = array();

			foreach ($chunk as $row)
			{
				$insert[] = array(
					'item_id' => $item,
					'row_table' => $short,
					'row_data' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
				);
			}
			$this->db->sql_multi_insert($this->table('recyclebin_rows'), $insert);
		}
	}

	/** Tables gardées dans l'élément. */
	public function tables(int $item): array
	{
		$result = $this->db->sql_query('SELECT DISTINCT row_table FROM ' . $this->table('recyclebin_rows') . ' WHERE item_id = ' . (int) $item);
		$tables = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$tables[] = (string) $row['row_table'];
		}
		$this->db->sql_freeresult($result);
		sort($tables);

		return $tables;
	}

	/** Lignes gardées de la table $short, par lots, dans l'ordre de la copie. */
	public function rows(int $item, string $short): \Generator
	{
		$last = 0;

		do
		{
			$result = $this->db->sql_query_limit('SELECT row_id, row_data FROM ' . $this->table('recyclebin_rows') . '
				WHERE item_id = ' . (int) $item . "
					AND row_table = '" . $this->db->sql_escape($short) . "'
					AND row_id > " . $last . '
				ORDER BY row_id', self::BATCH);
			$batch = array();

			while ($row = $this->db->sql_fetchrow($result))
			{
				$last = (int) $row['row_id'];
				$data = json_decode((string) $row['row_data'], true);

				if (is_array($data))
				{
					$batch[] = $data;
				}
			}
			$this->db->sql_freeresult($result);

			if ($batch)
			{
				yield $batch;
			}
		}
		while ($last > 0 && $batch);
	}

	/** Valeurs d'une colonne des lignes gardées de la table $short (entiers, sans doublon). */
	public function column(int $item, string $short, string $column): array
	{
		$values = array();

		foreach ($this->rows($item, $short) as $batch)
		{
			foreach ($batch as $row)
			{
				if (isset($row[$column]))
				{
					$values[(int) $row[$column]] = true;
				}
			}
		}

		return array_keys($values);
	}

	/** Dossier des fichiers gardés de l'élément. */
	public function files_dir(int $item): string
	{
		return $this->upload_dir() . '/recyclebin/' . $item;
	}

	/** Copie les fichiers (et miniatures) des pièces jointes $rows dans le dossier de l'élément. */
	public function keep_files(int $item, array $rows): void
	{
		$source = $this->upload_dir();

		if ($source === '' || !is_dir($source))
		{
			return;
		}
		$target = $this->files_dir($item);

		foreach ($this->file_names($rows) as $name)
		{
			if (!is_file($source . '/' . $name) || is_link($source . '/' . $name))
			{
				continue;
			}

			if (!is_dir($target) && !@mkdir($target, 0750, true) && !is_dir($target))
			{
				return;
			}
			@copy($source . '/' . $name, $target . '/' . $name);
		}
	}

	/** Remet en place les fichiers gardés de l'élément (sans écraser un fichier présent) ; taille totale remise. */
	public function restore_files(int $item, array $rows): int
	{
		$source = $this->files_dir($item);
		$target = $this->upload_dir();
		$size = 0;

		if ($target === '' || !is_dir($source))
		{
			return 0;
		}

		foreach ($this->file_names($rows) as $name)
		{
			if (is_file($source . '/' . $name) && !file_exists($target . '/' . $name) && @copy($source . '/' . $name, $target . '/' . $name))
			{
				$size += (int) @filesize($target . '/' . $name);
			}
		}

		return $size;
	}

	/** Efface l'élément, ses lignes et ses fichiers. */
	public function delete(int $item): void
	{
		$this->db->sql_query('DELETE FROM ' . $this->table('recyclebin_rows') . ' WHERE item_id = ' . (int) $item);
		$this->db->sql_query('DELETE FROM ' . $this->table('recyclebin') . ' WHERE item_id = ' . (int) $item);
		$directory = $this->files_dir($item);

		if ($this->upload_dir() !== '' && is_dir($directory) && !is_link($directory))
		{
			foreach ((array) @scandir($directory) as $name)
			{
				if (is_string($name) && preg_match(self::FILE_PATTERN, $name) && is_file($directory . '/' . $name))
				{
					@unlink($directory . '/' . $name);
				}
			}
			@rmdir($directory);
		}
	}

	/**
	 * Éléments affichés, les plus récents d'abord ; $private : messages privés compris (fondateurs seuls).
	 * Retour : array(lignes, total).
	 */
	public function items(int $start, int $limit, bool $private): array
	{
		$where = 'item_state = ' . self::READY . ($private ? '' : " AND item_type <> 'pm'");
		$result = $this->db->sql_query('SELECT COUNT(item_id) AS total FROM ' . $this->table('recyclebin') . ' WHERE ' . $where);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);
		$result = $this->db->sql_query_limit('SELECT * FROM ' . $this->table('recyclebin') . ' WHERE ' . $where . '
			ORDER BY item_time DESC, item_id DESC', $limit, $start);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return array($rows, $total);
	}

	/** Numéros des éléments à purger : restaurables plus vieux que $before, en attente plus vieux que $pending. */
	public function expired(int $before, int $pending): array
	{
		$result = $this->db->sql_query_limit('SELECT item_id, item_state FROM ' . $this->table('recyclebin') . '
			WHERE (item_state = ' . self::READY . ' AND item_time < ' . (int) $before . ')
				OR (item_state = ' . self::PENDING . ' AND item_time < ' . (int) $pending . ')
			ORDER BY item_id', 200);
		$rows = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[(int) $row['item_id']] = (int) $row['item_state'];
		}
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/** Noms de fichiers valides des pièces jointes $rows (fichier et miniature). */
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
