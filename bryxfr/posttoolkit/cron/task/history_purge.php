<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\cron\task;

use bryxfr\posttoolkit\history\versions;

/**
 * Daily deletion of the versions kept longer than the settings allow, and of the versions of posts that no longer exist.
 */
class history_purge extends \phpbb\cron\task\base
{
	/** @var int Time between two runs, in seconds */
	const INTERVAL = 86400;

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
		$this->config->set('bryxfr_posttoolkit_history_purge_last', $now, false);

		$days = (int) $this->config['bryxfr_posttoolkit_history_days'];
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
		return $this->versions->installed();
	}

	/**
	 * {@inheritdoc}
	 */
	public function should_run()
	{
		return time() - (int) $this->config['bryxfr_posttoolkit_history_purge_last'] >= self::INTERVAL;
	}
}
