<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset;

use bryxfr\boardreset\exception\step_failed;

/**
 * Tables of the board: those named after its prefix, without those of another board of the same database.
 */
class tables
{
	/** Names, after the prefix, of the tables that only exist during a reset. */
	const FRESH = 'bryxfr_new_';
	const OLD = 'bryxfr_old_';
	const CHECK = 'bryxfr_check';

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $prefix;

	/** @var array|null */
	protected $list;

	/**
	 * @param \phpbb\db\driver\driver_interface $db
	 * @param string							$prefix
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db, $prefix)
	{
		$this->db = $db;
		$this->prefix = $prefix;
	}

	/**
	 * Prefix of the tables of the board.
	 *
	 * @return string
	 */
	public function get_prefix()
	{
		return $this->prefix;
	}

	/**
	 * Tables of the board.
	 *
	 * @return array	Name => array(rows => int (estimate), size => int, view => bool)
	 */
	public function get_board_tables()
	{
		$tables = array();

		foreach ($this->get_tables() as $name => $table)
		{
			if (!$this->is_temporary($name) && !$this->is_other_board($name))
			{
				$tables[$name] = $table;
			}
		}

		return $tables;
	}

	/**
	 * Prefixes of the other boards whose tables also start with the prefix of this one (phpbb_ and phpbb_test_).
	 *
	 * @return array
	 */
	public function get_other_prefixes()
	{
		$tables = $this->get_tables();
		$prefixes = array();

		foreach ($tables as $name => $table)
		{
			$prefix = substr($name, 0, -6);

			if (substr($name, -6) === 'config' && $prefix !== $this->prefix && !$this->is_temporary($name)
				&& isset($tables[$prefix . 'users'], $tables[$prefix . 'topics'], $tables[$prefix . 'posts']))
			{
				$prefixes[] = $prefix;
			}
		}

		return $prefixes;
	}

	/**
	 * Names of the new tables, not used by the board yet.
	 *
	 * @return array
	 */
	public function get_fresh_tables()
	{
		return array_values(array_filter(array_keys($this->get_tables()), function ($name) {
			return strpos($name, $this->prefix . self::FRESH) === 0;
		}));
	}

	/**
	 * Drop the tables left by a check or by a build that did not go to its end.
	 *
	 * @return void
	 */
	public function drop_temporary()
	{
		$this->drop(array_merge($this->get_fresh_tables(), array($this->prefix . self::CHECK)));
	}

	/**
	 * Drop tables.
	 *
	 * @param array $names
	 * @return void
	 */
	public function drop(array $names)
	{
		if ($names)
		{
			$this->query('SET FOREIGN_KEY_CHECKS = 0');
			$this->query('DROP TABLE IF EXISTS ' . implode(', ', array_map(array($this, 'quote'), $names)));
			$this->query('SET FOREIGN_KEY_CHECKS = 1');
		}
		$this->list = null;
	}

	/**
	 * Names given to the tables of the board when they are put aside.
	 *
	 * @param array $names
	 * @return array	Name => name once put aside
	 */
	public function get_old_names(array $names)
	{
		$tag = $this->prefix . self::OLD . bin2hex(random_bytes(4)) . '_';
		$old = array();

		foreach (array_values($names) as $index => $name)
		{
			$old[$name] = $tag . $index;
		}

		return $old;
	}

	/**
	 * Put the tables of the board aside and the new ones in their place. The database does all of it or nothing.
	 *
	 * @param array $old	Name => name once put aside
	 * @return void
	 */
	public function swap(array $old)
	{
		$renames = array();

		foreach ($old as $name => $old_name)
		{
			$renames[] = $this->quote($name) . ' TO ' . $this->quote($old_name);
		}

		foreach ($this->get_fresh_tables() as $name)
		{
			$renames[] = $this->quote($name) . ' TO ' . $this->quote($this->prefix . substr($name, strlen($this->prefix . self::FRESH)));
		}
		$this->query('RENAME TABLE ' . implode(', ', $renames));
		$this->list = null;
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $name
	 * @return bool
	 */
	public function exists($name)
	{
		return isset($this->get_tables()[$name]);
	}

	/**
	 * Run a query, any error stops the step.
	 *
	 * @param string $sql
	 * @return mixed
	 * @throws step_failed
	 */
	public function query($sql)
	{
		return $this->run('sql_query', array($sql), $sql);
	}

	/**
	 * Call a method of the database driver that writes or reads, any error stops the step.
	 *
	 * @param string $method
	 * @param array	 $arguments
	 * @param string $text			What is shown with the error
	 * @return mixed
	 * @throws step_failed
	 */
	protected function run($method, array $arguments, $text)
	{
		$this->db->sql_return_on_error(true);
		$result = $this->db->$method(...$arguments);
		$error = $this->db->get_sql_error_triggered() ? $this->db->get_sql_error_returned() : array();
		$this->db->sql_return_on_error(false);

		if ($result === false || $error)
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_SQL', isset($error['message']) ? $error['message'] : '', utf8_substr($text, 0, 200));
		}

		return $result;
	}

	/**
	 * First row of a query.
	 *
	 * @param string $sql
	 * @return array|false
	 */
	public function fetch_row($sql)
	{
		$result = $this->query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row;
	}

	/**
	 * All rows of a query.
	 *
	 * @param string $sql
	 * @return array
	 */
	public function fetch_rows($sql)
	{
		$result = $this->query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows ?: array();
	}

	/**
	 * Add rows to a table.
	 *
	 * @param string $name
	 * @param array	 $rows		Rows with the same columns
	 * @return void
	 */
	public function insert($name, array $rows)
	{
		$this->run('sql_multi_insert', array($this->quote($name), $rows), $name);
	}

	/**
	 * Change rows of a table.
	 *
	 * @param string $name
	 * @param array	 $values
	 * @param string $where		Condition, without any value coming from the outside
	 * @return void
	 */
	public function update($name, array $values, $where)
	{
		$this->query('UPDATE ' . $this->quote($name) . '
			SET ' . $this->db->sql_build_array('UPDATE', $values) . '
			WHERE ' . $where);
	}

	/**
	 * Quoted name of a table.
	 *
	 * @param string $name
	 * @return string
	 */
	public function quote($name)
	{
		return '`' . str_replace('`', '``', $name) . '`';
	}

	/**
	 * Name of the table in which the backups are loaded to be checked.
	 *
	 * @return string
	 */
	public function get_check_table()
	{
		return $this->prefix . self::CHECK;
	}

	/**
	 * Tables of the database whose name starts with the prefix of the board.
	 *
	 * @return array
	 */
	protected function get_tables()
	{
		if ($this->list === null)
		{
			$this->list = array();

			$result = $this->query('SELECT TABLE_NAME AS name, TABLE_TYPE AS type, TABLE_ROWS AS table_rows, DATA_LENGTH + INDEX_LENGTH AS size
				FROM information_schema.TABLES
				WHERE TABLE_SCHEMA = DATABASE()
				ORDER BY TABLE_NAME');

			while ($row = $this->db->sql_fetchrow($result))
			{
				if ($this->prefix !== '' && strpos($row['name'], $this->prefix) === 0)
				{
					$this->list[$row['name']] = array(
						'rows'	=> (int) $row['table_rows'],
						'size'	=> (int) $row['size'],
						'view'	=> $row['type'] !== 'BASE TABLE',
					);
				}
			}
			$this->db->sql_freeresult($result);
		}

		return $this->list;
	}

	/**
	 * Whether a table was made by a reset and holds nothing worth keeping. The old tables put aside are not concerned.
	 *
	 * @param string $name
	 * @return bool
	 */
	protected function is_temporary($name)
	{
		return $name === $this->get_check_table() || strpos($name, $this->prefix . self::FRESH) === 0;
	}

	/**
	 * Whether a table belongs to another board.
	 *
	 * @param string $name
	 * @return bool
	 */
	protected function is_other_board($name)
	{
		foreach ($this->get_other_prefixes() as $prefix)
		{
			if (strpos($name, $prefix) === 0)
			{
				return true;
			}
		}

		return false;
	}
}
