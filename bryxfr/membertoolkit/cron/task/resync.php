<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\cron\task;

use bryxfr\membertoolkit\badges\counter;
use bryxfr\membertoolkit\badges\rules;

/**
 * Recounts the topics started by every member once a day, a batch of members per run, and updates their levels.
 */
class resync extends \phpbb\cron\task\base
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var counter */
	protected $counter;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config	$config
	 * @param counter				$counter
	 */
	public function __construct(\phpbb\config\config $config, counter $counter)
	{
		$this->config = $config;
		$this->counter = $counter;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		$next = $this->counter->resync((int) $this->config[rules::CONFIG_PREFIX . 'resync_from']);
		$this->config->set(rules::CONFIG_PREFIX . 'resync_from', $next, false);

		if ($next === 0)
		{
			$this->config->set(rules::CONFIG_PREFIX . 'resync_last', time(), false);

			// From now on, members are told when they reach a new level.
			if (empty($this->config[rules::CONFIG_PREFIX . 'ready']))
			{
				$this->config->set(rules::CONFIG_PREFIX . 'ready', 1);
			}
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function should_run()
	{
		return (int) $this->config[rules::CONFIG_PREFIX . 'resync_from'] > 0
			|| (int) $this->config[rules::CONFIG_PREFIX . 'resync_last'] < time() - rules::DAY;
	}
}
