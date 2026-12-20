<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin\cron\task;

use bryxfr\recyclebin\store;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Hourly purge: erases the items kept longer than the retention period (30 days by default), settles interrupted
 * forum deletions (items pending for more than an hour) and recovers interrupted restores or erasures (items claimed
 * for more than an hour).
 */
final class purge extends \phpbb\cron\task\base
{
	public const INTERVAL = 3600;

	private $config;
	private $db;
	private $store;
	private $restorer;
	private $table_prefix;

	public function __construct(
		\phpbb\config\config $config,
		\phpbb\db\driver\driver_interface $db,
		store $store,
		\bryxfr\recyclebin\restorer $restorer,
		string $table_prefix
	)
	{
		$this->config = $config;
		$this->db = $db;
		$this->store = $store;
		$this->restorer = $restorer;
		$this->table_prefix = $table_prefix;
	}

	public function run()
	{
		$now = time();
		$this->config->set(store::PURGE_CONFIG, $now, false);
		$days = min(max(1, (int) ($this->config[store::DAYS_CONFIG] ?? store::DEFAULT_DAYS)), store::MAX_DAYS);

		foreach ($this->store->expired($now - $days * 86400, $now - store::PENDING_DELAY) as $item => $state)
		{
			if ($state === store::PENDING)
			{
				\bryxfr\recyclebin\event\listener::settle($this->store, $this->db, $this->table_prefix, $item);
			}
			else if ($state === store::BUSY)
			{
				$this->recover($item);
			}
			else if ($this->store->claim($item))
			{
				$this->store->delete($item);
			}
		}

		return null;
	}

	/**
	 * Interrupted action (page stopped during a restore or an erasure): an item whose content is already back on the
	 * board, or that has no rows left, is erased; otherwise it becomes restorable again.
	 */
	private function recover(int $item): void
	{
		try
		{
			$errors = $this->restorer->check($item);
		}
		catch (\RuntimeException $error)
		{
			$errors = array();
		}

		if (in_array(array('BRYXFR_RECYCLEBIN_ERROR_PRESENT'), $errors, true) || !$this->store->tables($item))
		{
			$this->store->delete($item);
		}
		else
		{
			$this->store->release($item);
		}
	}

	public function is_runnable()
	{
		return isset($this->config[store::PURGE_CONFIG]);
	}

	public function should_run()
	{
		return time() - (int) $this->config[store::PURGE_CONFIG] >= self::INTERVAL;
	}
}
