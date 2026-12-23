<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit;

/**
 * Lock around a counter: requests sent at the same moment are counted one after the other, so that its limit holds.
 */
class counter_lock
{
	/**
	 * Waits for the lock of a counter.
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param string								$name	Cache name of the counter. The lock has a file of its own, as the
	 *														cache already locks the one of its entry to write it
	 * @return \phpbb\lock\flock To release once the counter is written
	 */
	public static function acquire(\phpbb\cache\driver\driver_interface $cache, $name)
	{
		$lock = new \phpbb\lock\flock($cache->cache_dir . 'data' . $name . '_count');

		// The dummy cache of phpBB has no folder
		if ($cache->cache_dir !== '')
		{
			$lock->acquire();
		}

		return $lock;
	}
}
