<?php

namespace bryxfr\recyclebin\cron\task;

use bryxfr\recyclebin\store;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Corbeille : purge horaire des éléments gardés depuis plus longtemps que la durée choisie (30 jours par défaut) et
 * règlement des suppressions de forum interrompues (élément en attente depuis plus d'une heure).
 */
final class purge extends \phpbb\cron\task\base
{
	public const INTERVAL = 3600;

	private $config;
	private $db;
	private $store;
	private $table_prefix;

	public function __construct(
		\phpbb\config\config $config,
		\phpbb\db\driver\driver_interface $db,
		store $store,
		string $table_prefix
	)
	{
		$this->config = $config;
		$this->db = $db;
		$this->store = $store;
		$this->table_prefix = $table_prefix;
	}

	public function run()
	{
		$now = time();
		$this->config->set('hs_recyclebin_purge_last', $now, false);
		$days = min(max(1, (int) ($this->config[store::DAYS_CONFIG] ?? store::DEFAULT_DAYS)), store::MAX_DAYS);

		foreach ($this->store->expired($now - $days * 86400, $now - store::PENDING_DELAY) as $item => $state)
		{
			if ($state === store::PENDING)
			{
				\bryxfr\recyclebin\event\listener::settle($this->store, $this->db, $this->table_prefix, $item);
			}
			else
			{
				$this->store->delete($item);
			}
		}

		return null;
	}

	public function is_runnable()
	{
		return isset($this->config['hs_recyclebin_purge_last']);
	}

	public function should_run()
	{
		return time() - (int) $this->config['hs_recyclebin_purge_last'] >= self::INTERVAL;
	}
}
