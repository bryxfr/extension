<?php
/**
 *
 * Activity Overview. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\activity24hours\cron\task;

use bryxfr\activity24hours\activity;

/**
 * Refreshes the activity in the background, so that the board index only reads it from the cache.
 */
class refresh extends \phpbb\cron\task\base
{
	/** @var activity */
	protected $activity;

	/**
	 * Constructor
	 *
	 * @param activity $activity
	 */
	public function __construct(activity $activity)
	{
		$this->activity = $activity;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		$this->activity->refresh();
	}

	/**
	 * Runs once the cached activity is missing or as old as the time between two refreshes.
	 *
	 * @return bool
	 */
	public function should_run()
	{
		return $this->activity->due();
	}
}
