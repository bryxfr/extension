<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\cron\task;

use bryxfr\homepage\activity\counter;

/**
 * Refreshes the activity in the background, so that the board index only reads it from the cache.
 */
class activity extends \phpbb\cron\task\base
{
	/** @var counter */
	protected $counter;

	/**
	 * Constructor
	 *
	 * @param counter $counter
	 */
	public function __construct(counter $counter)
	{
		$this->counter = $counter;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		$this->counter->refresh();
	}

	/**
	 * Runs, when the block is enabled, once the cached activity is missing or as old as the time between two refreshes.
	 *
	 * @return bool
	 */
	public function should_run()
	{
		return $this->counter->due();
	}
}
