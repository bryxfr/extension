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
 * Steps of the reset made outside of the board, one per request: new tables, swap, files, end.
 *
 * Each step can be started again after an interruption. Until the swap, nothing has changed for the board; from there
 * on, the board is a new one that works, and only the former files and tables are left to be put away.
 */
class runner
{
	/** Time during which a confirmation can be used, in seconds. */
	const TOKEN_LIFETIME = 600;

	/** Time during which a reset already started can be resumed, in seconds. */
	const RESUME_LIFETIME = 86400;

	/** Time given to a request to move files, in seconds. */
	const STEP_TIME = 8;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var job */
	protected $job;

	/** @var page */
	protected $page;

	/** @var tables */
	protected $tables;

	/** @var files */
	protected $files;

	/** @var string */
	protected $prefix;

	/**
	 * @param string $root_path
	 * @param string $php_ext
	 */
	public function __construct($root_path, $php_ext)
	{
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Run the next step and show the result.
	 *
	 * @param string $name		Folder of the reset
	 * @param string $token		Key given by the ACP
	 * @return void
	 */
	public function run($name, $token)
	{
		@set_time_limit(0);
		@ignore_user_abort(true);

		$this->job = new job($this->root_path);
		$this->page = new page(__DIR__ . '/', $this->php_ext);

		if (!$this->job->open($name) || !$this->is_allowed($token))
		{
			$this->page->load('en');
			$this->page->show_error(array('BRYXFR_BOARDRESET_ERROR_TOKEN'), '', 403);

			return;
		}

		$this->page->load($this->job->get('language'));
		$url = 'run.' . $this->php_ext . '?job=' . $name . '&token=' . $token;

		if (!$this->job->lock())
		{
			$this->page->show_step('BRYXFR_BOARDRESET_STEP_BUSY', $url, 5);

			return;
		}

		set_error_handler(array($this, 'handle_error'));

		try
		{
			$this->connect();
			$this->run_step($url);
		}
		catch (\Throwable $error)
		{
			$message = $error instanceof step_failed ? $error->get_message() : array('BRYXFR_BOARDRESET_ERROR_PHP', $error->getMessage(), basename($error->getFile()), $error->getLine());

			$this->page->show_error($message, $this->is_board_untouched() ? 'BRYXFR_BOARDRESET_UNTOUCHED' : 'BRYXFR_BOARDRESET_RESUME', 500, $url);
		}
	}

	/**
	 * PHP errors: those that stop phpBB become exceptions, warnings do not disturb the page.
	 *
	 * @param int	 $level
	 * @param string $message
	 * @return bool
	 * @throws step_failed
	 */
	public function handle_error($level, $message)
	{
		if ($level === E_USER_ERROR || $level === E_RECOVERABLE_ERROR)
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_BUILD', strip_tags($message));
		}

		return true;
	}

	/**
	 * Whether the key is the one of the reset, and still valid.
	 *
	 * @param string $token
	 * @return bool
	 */
	protected function is_allowed($token)
	{
		$started = in_array($this->job->get('state'), array(job::SWAP, job::FILES, job::FINISH), true);
		$lifetime = $started ? self::RESUME_LIFETIME : self::TOKEN_LIFETIME;

		return ($started || $this->job->get('state') === job::BUILD)
			&& $this->job->get('token_time', 0) > time() - $lifetime
			&& hash_equals((string) $this->job->get('token', ''), hash('sha256', $token));
	}

	/**
	 * Connect to the database of the board.
	 *
	 * @return void
	 */
	protected function connect()
	{
		$config = new \phpbb\config_php_file($this->root_path, $this->php_ext);
		$db = new \phpbb\db\driver\mysqli();

		if (is_array($db->sql_connect($config->get('dbhost'), $config->get('dbuser'), $config->get('dbpasswd'), $config->get('dbname'), $config->get('dbport'), false, false)))
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_CONNECT');
		}

		$this->prefix = $config->get('table_prefix');
		$this->tables = new tables($db, $this->prefix);
		$this->files = new files($this->job, $this->root_path);
	}

	/**
	 * Whether the tables of the board are still the former ones.
	 *
	 * @return bool
	 */
	protected function is_board_untouched()
	{
		if ($this->job->get('state') === job::SWAP && $this->tables)
		{
			return !$this->is_swapped();
		}

		return $this->job->get('state') === job::BUILD;
	}

	/**
	 * Whether the swap was made. The journal is written before it, as nothing can be written at the same time.
	 *
	 * @return bool
	 */
	protected function is_swapped()
	{
		$old = $this->job->get('old', array());

		return $old && $this->tables->exists(reset($old));
	}

	/**
	 * Run the step written in the journal, then show the next one.
	 *
	 * @param string $url
	 * @return void
	 */
	protected function run_step($url)
	{
		switch ($this->job->get('state'))
		{
			case job::BUILD:
				$this->build();
				$this->page->show_step('BRYXFR_BOARDRESET_STEP_SWAP', $url);
			break;

			case job::SWAP:
				$this->swap();
				$this->page->show_step('BRYXFR_BOARDRESET_STEP_FILES', $url);
			break;

			case job::FILES:
				if ($this->files->move(self::STEP_TIME))
				{
					$this->job->save(array('state' => job::FINISH));
				}
				$this->page->show_step('BRYXFR_BOARDRESET_STEP_FILES', $url);
			break;

			case job::FINISH:
				$this->finish();
			break;
		}
	}

	/**
	 * Build the new tables. The former ones are only read.
	 *
	 * @return void
	 */
	protected function build()
	{
		$cache_dir = $this->job->path('cache/');
		$this->files->erase(rtrim($cache_dir, '/'));
		$builder = new fresh\builder($this->tables, $this->prefix, $cache_dir, $this->root_path, $this->php_ext);

		try
		{
			$builder->build($this->job->get('founder'));
		}
		finally
		{
			$this->files->erase(rtrim($cache_dir, '/'));
		}

		$this->job->save(array(
			'state'	=> job::SWAP,
			'old'	=> $this->tables->get_old_names($this->job->get('tables')),
		));
	}

	/**
	 * Put the new tables in place of the former ones.
	 *
	 * @return void
	 * @throws step_failed
	 */
	protected function swap()
	{
		if (!$this->is_swapped())
		{
			// Last check before the only step that changes the board: its tables are those of the backup.
			$saved = $this->job->get('tables');
			$tables = array_keys($this->tables->get_board_tables());
			$backup = $this->job->store_path() . $this->job->get('backup');

			if (array_diff($saved, $tables) || array_diff($tables, $saved) || !is_file($backup) || hash_file('sha256', $backup) !== $this->job->get('backup_sha256'))
			{
				throw new step_failed('BRYXFR_BOARDRESET_ERROR_CHANGED');
			}

			// The cache still knows the former extensions: emptied before the swap too, it cannot outlive it.
			$this->purge_cache();
			$this->tables->swap($this->job->get('old'));
		}

		$this->purge_cache();
		$this->job->save(array('state' => job::FILES));
	}

	/**
	 * Put the last files away, drop the former tables and show the result.
	 *
	 * @return void
	 */
	protected function finish()
	{
		$this->files->clean_htaccess();
		$this->tables->drop(array_values($this->job->get('old')));

		// Everything needed after the move of this extension is loaded before it.
		$notice = $this->page->get_notice($this->job);
		$this->files->move_last();
		$this->purge_cache();
		@file_put_contents($this->job->path('README.txt'), $notice);
		$this->job->save(array('state' => job::DONE, 'token' => ''));
		$this->page->show_end($this->job);
	}

	/**
	 * Empty the cache of phpBB, wherever config.php puts it.
	 *
	 * @return void
	 */
	protected function purge_cache()
	{
		$this->files->purge_cache();

		$config = new \phpbb\config_php_file($this->root_path, $this->php_ext);
		$driver = (string) $config->get('acm_type');
		$driver = preg_match('/\A[a-z]+\z/', $driver) ? 'phpbb\\cache\\driver\\' . $driver : $driver;

		if (is_subclass_of($driver, '\phpbb\cache\driver\memory'))
		{
			(new $driver())->purge();
		}
	}
}
