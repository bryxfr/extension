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
use Symfony\Component\Finder\Finder;

/**
 * Checks the syntax of the PHP files
 */
class php_syntax extends process_check
{
	/**
	 * {@inheritdoc}
	 */
	public function get_name()
	{
		return 'syntax';
	}

	/**
	 * {@inheritdoc}
	 */
	public function run(array $extensions, report $report)
	{
		$commands = $owners = array();

		foreach ($extensions as $name => $path)
		{
			foreach (Finder::create()->files()->in($path)->name('*.php')->sortByName() as $file)
			{
				$commands[$file->getPathname()] = array(PHP_BINARY, '-d', 'display_errors=1', '-d', 'log_errors=0', '-l', $file->getPathname());
				$owners[$file->getPathname()] = $name;
			}
		}

		foreach ($this->pool->run($commands) as $file => $process)
		{
			$name = $owners[$file];
			$output = trim(str_replace($extensions[$name] . '/', '', $process->getOutput() . $process->getErrorOutput()));

			if (!$process->isSuccessful())
			{
				$report->add($name, report::ERROR, $output);
			}
			else if (strpos($output, 'No syntax errors detected') !== 0)
			{
				// Valid syntax, with deprecations or warnings of the compiler
				$report->add($name, report::WARNING, trim(preg_replace('#^No syntax errors detected.*$#m', '', $output)));
			}
		}
	}
}
