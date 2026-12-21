<?php
/**
 *
 * Checks for the bryxfr extensions of the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\tools\check;

use bryxfr\tools\report;

/**
 * Validates the composer.json files
 */
class composer_manifest extends process_check
{
	/**
	 * {@inheritdoc}
	 */
	public function get_name()
	{
		return 'composer';
	}

	/**
	 * {@inheritdoc}
	 */
	public function run(array $extensions, report $report)
	{
		$commands = array();

		foreach ($extensions as $name => $path)
		{
			// phpBB requires the version field, Composer advises against it
			$commands[$name] = array(
				PHP_BINARY,
				dirname(__DIR__, 2) . '/vendor/composer/composer/bin/composer',
				'validate',
				'--no-check-publish',
				'--no-check-version',
				'--strict',
				'--no-plugins',
				'--no-interaction',
				'--no-ansi',
				$path . '/composer.json',
			);
		}

		foreach ($this->pool->run($commands) as $name => $process)
		{
			if (!$process->isSuccessful())
			{
				$output = str_replace($extensions[$name] . '/', '', $process->getOutput() . $process->getErrorOutput());

				// The exit code is the same for warnings and for an unreadable file
				$level = (strpos($output, 'is valid, but with a few warnings') !== false) ? report::WARNING : report::ERROR;

				$report->add($name, $level, trim($output));
			}
		}
	}
}
