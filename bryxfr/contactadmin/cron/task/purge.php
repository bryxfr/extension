<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\contactadmin\cron\task;

use bryxfr\contactadmin\sender;
use bryxfr\contactadmin\store;

/**
 * Daily deletion of the requests older than the retention period.
 */
class purge extends \phpbb\cron\task\base
{
	/** Time between two runs, in seconds. */
	public const INTERVAL = 86400;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var store */
	protected $store;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config	$config
	 * @param store					$store
	 */
	public function __construct(\phpbb\config\config $config, store $store)
	{
		$this->config = $config;
		$this->store = $store;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		$now = time();
		$this->config->set(sender::CONFIG_PREFIX . 'purge_last', $now, false);

		$days = max(1, (int) $this->config[sender::CONFIG_PREFIX . 'retention']);
		$this->store->purge($now - $days * 86400);
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_runnable()
	{
		return isset($this->config[sender::CONFIG_PREFIX . 'retention']);
	}

	/**
	 * {@inheritdoc}
	 */
	public function should_run()
	{
		return time() - (int) $this->config[sender::CONFIG_PREFIX . 'purge_last'] >= self::INTERVAL;
	}
}
