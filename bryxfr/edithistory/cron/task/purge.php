<?php
/**
 *
 * Edit History. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\edithistory\cron\task;

use bryxfr\edithistory\versions;

/**
 * Daily deletion of the versions kept longer than the settings allow, and of the versions of posts that no longer exist.
 */
class purge extends \phpbb\cron\task\base
{
	/** Time between two runs, in seconds. */
	public const INTERVAL = 86400;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var versions */
	protected $versions;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config	$config
	 * @param versions				$versions
	 */
	public function __construct(\phpbb\config\config $config, versions $versions)
	{
		$this->config = $config;
		$this->versions = $versions;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		$now = time();
		$this->config->set(versions::CONFIG_PREFIX . 'purge_last', $now, false);

		$days = (int) $this->config[versions::CONFIG_PREFIX . 'days'];
		if ($days > 0)
		{
			$this->versions->purge($now - $days * 86400);
		}

		$this->versions->orphans();
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_runnable()
	{
		return isset($this->config[versions::CONFIG_PREFIX . 'days']);
	}

	/**
	 * {@inheritdoc}
	 */
	public function should_run()
	{
		return time() - (int) $this->config[versions::CONFIG_PREFIX . 'purge_last'] >= self::INTERVAL;
	}
}
