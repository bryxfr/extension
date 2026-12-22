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
 * Steps of the reset made from the ACP: checks, backup, cancellation and confirmation. None of them erases anything.
 */
class manager
{
	const JOB_CONFIG = 'bryxfr_boardreset_job';

	/** Time during which a backup allows a reset, in seconds. */
	const LIFETIME = 3600;

	/** Time given to a request to save tables, in seconds. */
	const STEP_TIME = 8;

	/** @var job */
	protected $job;

	/** @var backup */
	protected $backup;

	/** @var tables */
	protected $tables;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var string */
	protected $root_path;

	/**
	 * @param job					$job
	 * @param backup				$backup
	 * @param tables				$tables
	 * @param \phpbb\config\config	$config
	 * @param string				$root_path
	 */
	public function __construct(job $job, backup $backup, tables $tables, \phpbb\config\config $config, $root_path)
	{
		$this->job = $job;
		$this->backup = $backup;
		$this->tables = $tables;
		$this->config = $config;
		$this->root_path = $root_path;
	}

	/**
	 * Open the reset in progress.
	 *
	 * @return bool		False when there is none
	 */
	public function open()
	{
		$name = (string) $this->config[self::JOB_CONFIG];

		return $name !== '' && $this->job->open($name);
	}

	/**
	 * Whether every table is saved.
	 *
	 * @return bool
	 */
	public function is_saved()
	{
		return in_array($this->job->get('state'), array(job::READY, job::BUILD, job::MEMBERS, job::SWAP), true);
	}

	/**
	 * Whether the backup is still the one of the board as it is: recent, board closed since then, same tables.
	 *
	 * @return bool
	 */
	public function is_current()
	{
		$saved = $this->job->get('tables', array());
		sort($saved);
		$tables = array_keys($this->tables->get_board_tables());
		sort($tables);

		return $this->job->get('backup_time', 0) > time() - self::LIFETIME && $this->config['board_disable'] && $saved === $tables;
	}

	/**
	 * What prevents a reset.
	 *
	 * @param files $files
	 * @return array	Language keys, each with its arguments
	 */
	public function get_obstacles(files $files)
	{
		$obstacles = array();

		if (!in_array(PHPBB_VERSION, ext::PHPBB_VERSIONS, true) || $this->config['version'] !== PHPBB_VERSION)
		{
			$obstacles[] = array('ACP_BRYXFR_BOARDRESET_NO_VERSION', PHPBB_VERSION, implode(', ', ext::PHPBB_VERSIONS));
		}

		$tables = $this->tables->get_board_tables();

		if (!$tables)
		{
			$obstacles[] = array('ACP_BRYXFR_BOARDRESET_NO_PREFIX');
		}

		foreach ($tables as $name => $table)
		{
			if ($table['view'])
			{
				$obstacles[] = array('ACP_BRYXFR_BOARDRESET_NO_VIEW', $name);
			}
		}

		foreach ($files->get_locked() as $folder)
		{
			$obstacles[] = array('ACP_BRYXFR_BOARDRESET_NO_WRITE', $folder . '/');
		}

		foreach (array('store', 'cache') as $folder)
		{
			if (!is_writable($this->root_path . $folder))
			{
				$obstacles[] = array('ACP_BRYXFR_BOARDRESET_NO_WRITE', $folder . '/');
			}
		}

		// The store folder holds the backup: phpBB closes it to the web with this file.
		if (!is_file($this->root_path . 'store/.htaccess'))
		{
			$obstacles[] = array('ACP_BRYXFR_BOARDRESET_NO_HTACCESS');
		}

		return array_unique($obstacles, SORT_REGULAR);
	}

	/**
	 * Start a backup. The settings of the board are saved first, before the board is closed: a board restored from
	 * this backup is open, or closed, as it was.
	 *
	 * @return void
	 * @throws step_failed
	 */
	public function start()
	{
		$this->tables->drop_temporary();

		$config_table = CONFIG_TABLE;
		$names = array_keys($this->tables->get_board_tables());
		$names = array_merge(array($config_table), array_values(array_diff($names, array($config_table))));

		$name = $this->job->create();

		try
		{
			$this->job->save(array('tables' => $names));
			$this->backup->save_tables(0);
			$this->job->save(array(
				'board_disable'		=> (int) $this->config['board_disable'],
				'board_disable_msg'	=> (string) $this->config['board_disable_msg'],
			));
		}
		catch (step_failed $error)
		{
			$this->job->delete();

			throw $error;
		}

		$this->config->set(self::JOB_CONFIG, $name);
		$this->config->set('board_disable', 1);
	}

	/**
	 * Save the next tables. An error is kept in the journal, to be shown next to the button that cancels the reset.
	 *
	 * @return void
	 * @throws step_failed	When the journal cannot be written
	 */
	public function advance()
	{
		if (!$this->job->lock() || $this->job->get('state') !== job::BACKUP)
		{
			return;
		}

		try
		{
			if ($this->backup->save_tables(self::STEP_TIME))
			{
				$this->backup->join_parts();
				$this->job->save(array('state' => job::READY));
			}
			$this->job->save(array('error' => array()));
		}
		catch (step_failed $error)
		{
			$this->job->save(array('error' => $error->get_message()));
		}
	}

	/**
	 * Give up the reset and open the board again, unless it was closed before. A finished backup stays in store/.
	 *
	 * @return void
	 */
	public function cancel()
	{
		if ($this->open())
		{
			$this->config->set('board_disable', (int) $this->job->get('board_disable', 0));
			$this->config->set('board_disable_msg', (string) $this->job->get('board_disable_msg', ''));
			$this->job->delete();
			$this->tables->drop_temporary();
		}
		$this->config->set(self::JOB_CONFIG, '');
	}

	/**
	 * Number of members whose accounts can be kept.
	 *
	 * @param int $user_id	Founder, whose account is always kept
	 * @return int
	 */
	public function count_members($user_id)
	{
		return (new fresh\members($this->tables, $user_id))->count();
	}

	/**
	 * Allow the reset, for a founder who has confirmed it.
	 *
	 * @param int	 $user_id	Founder whose account is kept
	 * @param string $language	Language of the last pages
	 * @param bool	 $members	Whether the accounts of the members are kept
	 * @return string			Address that runs the reset
	 * @throws step_failed
	 */
	public function confirm($user_id, $language, $members)
	{
		if (!$this->job->lock())
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_LOCKED');
		}

		if (!$this->backup->is_intact())
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_CHANGED');
		}
		$token = bin2hex(random_bytes(32));

		$this->job->save(array(
			'state'			=> job::BUILD,
			'founder'		=> (int) $user_id,
			'language'		=> $language,
			'members'		=> (bool) $members,
			'token'			=> hash('sha256', $token),
			'token_time'	=> time(),
		));

		return generate_board_url() . '/ext/bryxfr/boardreset/run.php?job=' . $this->job->get_name() . '&token=' . $token;
	}
}
