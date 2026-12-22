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
 * Backup of the tables, written by the database extractor of phpBB, one table at a time.
 *
 * Each table is loaded back into a table made for the check, whose checksum has to be the one of the original. The
 * parts are then joined into a single backup of store/, the one that phpBB's ACP lists in its Restore page.
 */
class backup
{
	/** Tries for a table that changes while it is saved. */
	const TRIES = 5;

	/** @var job */
	protected $job;

	/** @var tables */
	protected $tables;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\db\extractor\extractor_interface */
	protected $extractor;

	/** @var string */
	protected $prefix;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * @param job											$job
	 * @param tables										$tables
	 * @param \phpbb\db\driver\driver_interface				$db
	 * @param \phpbb\db\extractor\extractor_interface		$extractor
	 * @param string										$prefix
	 * @param string										$root_path
	 * @param string										$php_ext
	 */
	public function __construct(job $job, tables $tables, \phpbb\db\driver\driver_interface $db, \phpbb\db\extractor\extractor_interface $extractor, $prefix, $root_path, $php_ext)
	{
		$this->job = $job;
		$this->tables = $tables;
		$this->db = $db;
		$this->extractor = $extractor;
		$this->prefix = $prefix;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Save and check the next tables, during about $seconds. One table at least is saved.
	 *
	 * @param int $seconds
	 * @return bool		True once every table is saved
	 * @throws step_failed
	 */
	public function save_tables($seconds)
	{
		$end = microtime(true) + $seconds;
		$names = $this->job->get('tables');
		$parts = $this->job->get('parts', array());

		$this->open_connection();

		while (count($parts) < count($names))
		{
			$name = $names[count($parts)];
			$parts[] = $this->save_table($name, count($parts));
			$this->job->save(array('parts' => $parts));

			if (microtime(true) >= $end)
			{
				break;
			}
		}

		$this->close_connection();

		return count($parts) === count($names);
	}

	/**
	 * Join the checked parts into one backup of phpBB.
	 *
	 * @return void
	 * @throws step_failed
	 */
	public function join_parts()
	{
		$extension = $this->get_extension();
		$file = 'backup_' . time() . '_' . unique_id() . $extension;
		$temporary = $this->job->path('part_all' . $extension);
		$expected = hash_init('sha256');
		$target = @fopen($temporary, 'wb');

		if (!$target)
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_WRITE', $this->job->relative_path());
		}

		foreach ($this->job->get('parts') as $index => $part)
		{
			$source = @fopen($this->part_path($index), 'rb');
			$hash = hash_init('sha256');

			while ($source && !feof($source))
			{
				$data = (string) fread($source, 1048576);
				hash_update($hash, $data);
				hash_update($expected, $data);

				if (fwrite($target, $data) !== strlen($data))
				{
					throw new step_failed('BRYXFR_BOARDRESET_ERROR_WRITE', $this->job->relative_path());
				}
			}

			if (!$source || hash_final($hash) !== $part['sha256'])
			{
				throw new step_failed('BRYXFR_BOARDRESET_ERROR_PART', $part['table']);
			}
			fclose($source);
		}

		$expected = hash_final($expected);

		if (!fclose($target) || hash_file('sha256', $temporary) !== $expected || !@rename($temporary, $this->job->store_path() . $file))
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_WRITE', 'store/' . $file);
		}

		$this->job->save(array('backup' => $file, 'backup_sha256' => $expected, 'backup_time' => time()));
		$this->job->clean();
	}

	/**
	 * Whether the joined backup is still the one that was checked.
	 *
	 * @return bool
	 */
	public function is_intact()
	{
		$file = $this->job->store_path() . $this->job->get('backup', '');

		return $this->job->get('backup') && is_file($file) && hash_file('sha256', $file) === $this->job->get('backup_sha256');
	}

	/**
	 * Save a table, then check what was saved.
	 *
	 * The checksum read before and after shows whether the table changed meanwhile, in which case it is saved again.
	 *
	 * @param string $name
	 * @param int	 $index
	 * @return array	Part: table, rows, checksum, sha256
	 * @throws step_failed
	 */
	protected function save_table($name, $index)
	{
		$checksum = $this->get_checksum($name);

		for ($try = 0; $try < self::TRIES; $try++)
		{
			$before = $checksum;
			$this->write_table($name, $index);
			$checksum = $this->get_checksum($name);

			if ($before !== $checksum)
			{
				continue;
			}

			$rows = $this->load_part($name, $index);
			$saved = $this->get_checksum($this->tables->get_check_table());
			$this->tables->drop(array($this->tables->get_check_table()));

			if ($saved !== $checksum)
			{
				throw new step_failed('BRYXFR_BOARDRESET_ERROR_PART', $name);
			}

			return array(
				'table'		=> $name,
				'rows'		=> $rows,
				'checksum'	=> $checksum,
				'sha256'	=> hash_file('sha256', $this->part_path($index)),
			);
		}

		throw new step_failed('BRYXFR_BOARDRESET_ERROR_BUSY', $name);
	}

	/**
	 * Write the backup of a table with the extractor of phpBB.
	 *
	 * @param string $name
	 * @param int	 $index
	 * @return void
	 */
	protected function write_table($name, $index)
	{
		// The extractor calls get_usable_memory(), which phpBB declares in the file of its own ACP page.
		if (!function_exists('get_usable_memory'))
		{
			include($this->root_path . 'includes/acp/acp_database.' . $this->php_ext);
		}

		$this->extractor->init_extractor($this->get_format(), $this->job->get_name() . '/' . $this->part_name($index), time(), false, true);

		if ($index === 0)
		{
			// Settings of the connection that restores the backup: every character, and the ids equal to 0.
			$this->extractor->write_start($this->prefix);
			$this->extractor->flush("SET NAMES utf8mb4;\n");
			$this->extractor->flush("SET SESSION sql_mode = CONCAT(@@SESSION.sql_mode, ',NO_AUTO_VALUE_ON_ZERO');\n");
			$this->extractor->flush("SET FOREIGN_KEY_CHECKS = 0;\n");
		}

		$this->extractor->write_table($name);
		$this->extractor->write_data($name);
		$this->extractor->write_end();
	}

	/**
	 * Load the backup of a table into the table of the check.
	 *
	 * The extractor escapes the line breaks of the data: a semicolon at the end of a line always ends a query.
	 *
	 * @param string $name
	 * @param int	 $index
	 * @return int		Rows loaded
	 * @throws step_failed
	 */
	protected function load_part($name, $index)
	{
		$check = $this->tables->quote($this->tables->get_check_table());
		$create = 'CREATE TABLE ' . $this->tables->quote($name) . ' ';
		$insert = 'INSERT INTO ' . $name . ' ';
		$handle = $this->get_format() === 'gzip' ? gzopen($this->part_path($index), 'rb') : fopen($this->part_path($index), 'rb');
		$created = false;
		$query = '';

		$this->tables->drop(array($this->tables->get_check_table()));

		while ($handle && ($line = fgets($handle)) !== false)
		{
			if ($query === '' && $line[0] === '#')
			{
				continue;
			}
			$query .= $line;

			if (substr($line, -2) !== ";\n")
			{
				// An empty line between two queries.
				$query = trim($query) === '' ? '' : $query;

				continue;
			}

			if (strpos($query, $create) === 0)
			{
				$this->tables->query('CREATE TABLE ' . $check . ' ' . rtrim(substr($query, strlen($create)), ";\n"));
				$created = true;
			}
			else if (strpos($query, $insert) === 0)
			{
				$this->tables->query('INSERT INTO ' . $check . ' ' . substr($query, strlen($insert), -2));
			}
			else if (!preg_match('/\A(?:DROP TABLE IF EXISTS|SET) /', $query))
			{
				throw new step_failed('BRYXFR_BOARDRESET_ERROR_PART', $name);
			}
			$query = '';
		}

		if (!$handle || !$created || $query !== '')
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_PART', $name);
		}
		fclose($handle);

		$row = $this->tables->fetch_row('SELECT COUNT(*) AS total FROM ' . $check);

		return (int) $row['total'];
	}

	/**
	 * Checksum of the rows of a table.
	 *
	 * @param string $name
	 * @return string
	 * @throws step_failed
	 */
	protected function get_checksum($name)
	{
		$row = $this->tables->fetch_row('CHECKSUM TABLE ' . $this->tables->quote($name) . ' EXTENDED');

		if (!$row || !isset($row['Checksum']))
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_PART', $name);
		}

		return (string) $row['Checksum'];
	}

	/**
	 * Connection able to read every character, set as the one that will restore the backup.
	 *
	 * @return void
	 */
	protected function open_connection()
	{
		$this->tables->query("SET @bryxfr_boardreset_mode = @@SESSION.sql_mode");
		$this->tables->query('SET NAMES utf8mb4');
		$this->tables->query("SET SESSION sql_mode = CONCAT(@@SESSION.sql_mode, ',NO_AUTO_VALUE_ON_ZERO')");
	}

	/**
	 * Connection back to the settings of phpBB.
	 *
	 * @return void
	 */
	protected function close_connection()
	{
		$this->tables->query("SET NAMES 'utf8'");
		$this->tables->query('SET SESSION sql_mode = @bryxfr_boardreset_mode');
	}

	/**
	 * Format of the backup.
	 *
	 * @return string
	 */
	protected function get_format()
	{
		return extension_loaded('zlib') ? 'gzip' : 'text';
	}

	/**
	 * File extension of the backup.
	 *
	 * @return string
	 */
	protected function get_extension()
	{
		return $this->get_format() === 'gzip' ? '.sql.gz' : '.sql';
	}

	/**
	 * Name of a part, without its extension.
	 *
	 * @param int $index
	 * @return string
	 */
	protected function part_name($index)
	{
		return sprintf('part_%04d', $index);
	}

	/**
	 * Path of a part.
	 *
	 * @param int $index
	 * @return string
	 */
	protected function part_path($index)
	{
		return $this->job->path($this->part_name($index) . $this->get_extension());
	}
}
