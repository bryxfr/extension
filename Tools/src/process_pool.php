<?php
/**
 *
 * Checks for the bryxfr extensions of the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\tools;

use Symfony\Component\Process\Process;

/**
 * Runs command lines, several at a time
 */
class process_pool
{
	/** Commands running at the same time */
	const SIZE = 4;

	/** Seconds given to each command */
	const TIMEOUT = 120;

	/**
	 * Run commands and wait for all of them
	 *
	 * @param array $commands Command lines, each one as an array of arguments
	 * @return Process[] Finished processes, with the keys of $commands
	 */
	public function run(array $commands)
	{
		$processes = $running = array();

		foreach ($commands as $key => $command)
		{
			while (count($running) >= self::SIZE)
			{
				$running = $this->wait($running);
			}

			$processes[$key] = $running[$key] = new Process($command, null, null, null, self::TIMEOUT);
			$running[$key]->start();
		}

		while ($running)
		{
			$running = $this->wait($running);
		}

		return $processes;
	}

	/**
	 * Pause, then drop the finished processes
	 *
	 * @param Process[] $running Running processes
	 * @return Process[] Processes that are still running
	 */
	protected function wait(array $running)
	{
		usleep(2000);

		return array_filter($running, function (Process $process)
		{
			$process->checkTimeout();

			return $process->isRunning();
		});
	}
}
