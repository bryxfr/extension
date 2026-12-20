<?php

/**
 * Corbeille : éléments supprimés (table bryxfr_recyclebin) et lignes gardées de chacun (bryxfr_recyclebin_rows : une ligne de table
 * par ligne, en JSON, sous le nom court de sa table, sans préfixe). Fichiers des pièces jointes copiés dans
 * <upload_path>/recyclebin/<élément>/ avant leur effacement par phpBB, remis en place à la restauration.
 * État d'un élément : 0 en attente (suppression d'un forum en cours, confirmée par settle()), 1 restaurable,
 * 2 pris en charge (restauration, effacement ou purge en cours, date de prise en charge dans item_lock).
 */
namespace bryxfr\recyclebin;

if (!defined('IN_PHPBB'))
{
	exit;
}

final class store
{
	/** Réglage : durée de conservation en jours. */
	public const DAYS_CONFIG = 'bryxfr_recyclebin_days';
	/** Réglage : date de la dernière purge. */
	public const PURGE_CONFIG = 'bryxfr_recyclebin_purge_last';
	/** Tables des éléments supprimés et de leurs lignes gardées (noms courts, sans le préfixe du forum). */
	public const ITEMS_TABLE = 'bryxfr_recyclebin';
	public const ROWS_TABLE = 'bryxfr_recyclebin_rows';
	public const DEFAULT_DAYS = 30;
	public const MAX_DAYS = 90;
	/** Élément en attente plus vieux qu'une heure : suppression interrompue, réglé par la purge. */
	public const PENDING_DELAY = 3600;
	public const PENDING = 0;
	public const READY = 1;
	public const BUSY = 2;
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

	/**
	 * Copie dans l'élément les lignes de la table $short qui répondent à $where, par lots triés sur la clé de la table
	 * (toutes ses colonnes si elle n'en a pas de connue) ; nombre de lignes copiées.
	 */
	public function snapshot(int $item, string $short, string $where): int
	{
		$table = $this->table($short);
		$key = self::KEYS[$short] ?? array_values((array) (new \phpbb\db\tools\factory())->get($this->db)->sql_list_columns($table));
		$copied = 0;

		if (count($key) === 1)
		{
			// Clé numérique simple : lots lus à partir de la dernière clé, sans OFFSET (coût constant par lot).
			$column = $key[0];
			$last = -1;

			do
			{
				$result = $this->db->sql_query_limit('SELECT * FROM ' . $table . '
					WHERE (' . $where . ') AND ' . $column . ' > ' . $last . '
					ORDER BY ' . $column, self::BATCH);
				$rows = $this->db->sql_fetchrowset($result);
				$this->db->sql_freeresult($result);
				$this->add($item, $short, $rows);
				$copied += count($rows);
				$last = $rows ? (int) end($rows)[$column] : $last;
			}
			while (count($rows) === self::BATCH);

			return $copied;
		}
		$order = $key ? ' ORDER BY ' . implode(', ', $key) : '';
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

	/**
	 * Retire de l'élément les lignes gardées de la table $short dont la colonne $column vaut l'une des valeurs $ids
	 * (lignes encore présentes sur le forum après une suppression partielle). Retour : lignes retirées.
	 */
	public function discard(int $item, string $short, string $column, array $ids): array
	{
		$ids = array_fill_keys(array_map('intval', $ids), true);
		$removed = array();

		if (!$ids)
		{
			return $removed;
		}
		$last = 0;

		do
		{
			$result = $this->db->sql_query_limit('SELECT row_id, row_data FROM ' . $this->table(self::ROWS_TABLE) . '
				WHERE item_id = ' . (int) $item . "
					AND row_table = '" . $this->db->sql_escape($short) . "'
					AND row_id > " . $last . '
				ORDER BY row_id', self::BATCH);
			$drop = array();
			$read = 0;

			while ($row = $this->db->sql_fetchrow($result))
			{
				$read++;
				$last = (int) $row['row_id'];
				$data = json_decode((string) $row['row_data'], true);

				if (!is_array($data))
				{
					$this->db->sql_freeresult($result);

					throw new \RuntimeException('recyclebin_json');
				}

				if (isset($data[$column]) && isset($ids[(int) $data[$column]]))
				{
					$drop[] = $last;
					$removed[] = $data;
				}
			}
			$this->db->sql_freeresult($result);

			if ($drop)
			{
				$this->db->sql_query('DELETE FROM ' . $this->table(self::ROWS_TABLE) . ' WHERE ' . $this->db->sql_in_set('row_id', $drop));
			}
		}
		while ($read === self::BATCH);

		return $removed;
	}

	/** Efface du dossier de l'élément les fichiers gardés des pièces jointes $rows (encore présentes sur le forum). */
	public function discard_files(int $item, array $rows): void
	{
		$directory = $this->files_dir($item);

		if ($this->upload_dir() === '' || !is_dir($directory) || is_link($directory))
		{
			return;
		}

		foreach ($this->file_names($rows) as $name)
		{
			if (is_file($directory . '/' . $name))
			{
				@unlink($directory . '/' . $name);
			}
		}
	}

	/** Éléments de messages privés des membres $user_ids (comptes supprimés). */
	public function owned_by(array $user_ids): array
	{
		$user_ids = array_values(array_filter(array_map('intval', $user_ids)));

		if (!$user_ids)
		{
			return array();
		}
		$result = $this->db->sql_query('SELECT item_id FROM ' . $this->table(self::ITEMS_TABLE) . "
			WHERE item_type = 'pm'
				AND " . $this->db->sql_in_set('item_owner', $user_ids));
		$items = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$items[] = (int) $row['item_id'];
		}
		$this->db->sql_freeresult($result);

		return $items;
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
			$this->db->sql_multi_insert($this->table(self::ROWS_TABLE), $insert);
		}
	}

	/** Tables gardées dans l'élément. */
	public function tables(int $item): array
	{
		$result = $this->db->sql_query('SELECT DISTINCT row_table FROM ' . $this->table(self::ROWS_TABLE) . ' WHERE item_id = ' . (int) $item);
		$tables = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$tables[] = (string) $row['row_table'];
		}
		$this->db->sql_freeresult($result);
		sort($tables);

		return $tables;
	}

	/**
	 * Lignes gardées de la table $short, par lots, dans l'ordre de la copie.
	 * Une ligne JSON illisible interrompt la lecture par une exception : rien n'est restauré à partir de données
	 * incomplètes.
	 */
	public function rows(int $item, string $short): \Generator
	{
		$last = 0;

		do
		{
			$result = $this->db->sql_query_limit('SELECT row_id, row_data FROM ' . $this->table(self::ROWS_TABLE) . '
				WHERE item_id = ' . (int) $item . "
					AND row_table = '" . $this->db->sql_escape($short) . "'
					AND row_id > " . $last . '
				ORDER BY row_id', self::BATCH);
			$batch = array();
			$read = 0;

			while ($row = $this->db->sql_fetchrow($result))
			{
				$read++;
				$last = (int) $row['row_id'];
				$data = json_decode((string) $row['row_data'], true);

				if (!is_array($data))
				{
					$this->db->sql_freeresult($result);

					throw new \RuntimeException('recyclebin_json');
				}
				$batch[] = $data;
			}
			$this->db->sql_freeresult($result);

			if ($batch)
			{
				yield $batch;
			}
		}
		while ($read === self::BATCH);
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

	/**
	 * Copie les fichiers (et miniatures) des pièces jointes $rows dans le dossier de l'élément.
	 * Chaque copie est vérifiée (présence et taille). Retour : noms des fichiers présents sur le forum qui n'ont pas
	 * pu être gardés (vide si tout est sauvegardé ; un fichier déjà absent du forum n'est pas un échec).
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
	 * Remet en place les fichiers gardés de l'élément (sans écraser un fichier présent).
	 * Retour : array(taille totale remise, fichiers copiés, fichiers en échec). Un fichier absent de la sauvegarde
	 * (déjà manquant au moment de la suppression) n'est pas un échec.
	 */
	public function restore_files(int $item, array $rows): array
	{
		$source = $this->files_dir($item);
		$target = $this->upload_dir();
		$size = 0;
		$copied = array();
		$failed = array();

		if ($target === '' || !is_dir($source))
		{
			return array(0, $copied, $failed);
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
				$size += (int) filesize($target . '/' . $name);
			}
			else
			{
				$failed[] = $name;
			}
		}

		return array($size, $copied, $failed);
	}

	/** Retire du dossier des pièces jointes du forum des fichiers remis par restore_files() (restauration annulée). */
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
	 * Efface l'élément : ses lignes, ses fichiers, puis l'élément lui-même (une interruption laisse un élément vide,
	 * jamais des fichiers orphelins). Retour : vrai si tous les fichiers gardés ont été effacés.
	 */
	public function delete(int $item): bool
	{
		$this->db->sql_query('DELETE FROM ' . $this->table(self::ROWS_TABLE) . ' WHERE item_id = ' . (int) $item);
		$complete = $this->delete_files($item);
		$this->db->sql_query('DELETE FROM ' . $this->table(self::ITEMS_TABLE) . ' WHERE item_id = ' . (int) $item);

		return $complete;
	}

	/** Efface le dossier des fichiers gardés de l'élément ; vrai s'il n'existe plus. */
	public function delete_files(int $item): bool
	{
		$directory = $this->files_dir($item);

		if ($this->upload_dir() === '' || !is_dir($directory) || is_link($directory))
		{
			return true;
		}

		foreach ((array) @scandir($directory) as $name)
		{
			if (is_string($name) && preg_match(self::FILE_PATTERN, $name) && is_file($directory . '/' . $name))
			{
				@unlink($directory . '/' . $name);
			}
		}
		@rmdir($directory);

		return !is_dir($directory);
	}

	/**
	 * Prise en charge exclusive d'un élément (restauration, effacement, purge) : passage atomique de l'état $from à
	 * BUSY. Faux si l'élément n'est plus dans cet état (déjà pris par une autre action).
	 */
	public function claim(int $item, int $from = self::READY): bool
	{
		$this->db->sql_query('UPDATE ' . $this->table(self::ITEMS_TABLE) . '
			SET item_state = ' . self::BUSY . ', item_lock = ' . time() . '
			WHERE item_id = ' . (int) $item . '
				AND item_state = ' . (int) $from);

		return $this->db->sql_affectedrows() === 1;
	}

	/** Rend un élément pris en charge (action annulée) : de nouveau restaurable. */
	public function release(int $item): void
	{
		$this->db->sql_query('UPDATE ' . $this->table(self::ITEMS_TABLE) . '
			SET item_state = ' . self::READY . ', item_lock = 0
			WHERE item_id = ' . (int) $item . '
				AND item_state = ' . self::BUSY);
	}

	/**
	 * Éléments affichés, les plus récents d'abord ; $private : messages privés compris (fondateurs seuls).
	 * Retour : array(lignes, total).
	 */
	public function items(int $start, int $limit, bool $private): array
	{
		$where = 'item_state = ' . self::READY . ($private ? '' : " AND item_type <> 'pm'");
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
	 * Numéros des éléments à purger : restaurables plus vieux que $before, en attente plus vieux que $pending, pris en
	 * charge depuis avant $pending (action interrompue, à reprendre).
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
	 * Crée le dossier des fichiers d'un élément. Le dossier recyclebin reçoit un .htaccess qui refuse tout accès HTTP et un
	 * index.htm vide, en plus de la protection du dossier des pièces jointes de phpBB (files/.htaccess).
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

	/** Copie vérifiée : fichier cible présent et de même taille que la source ; copie partielle retirée. */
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
