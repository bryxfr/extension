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
use Symfony\Component\Filesystem\Filesystem;

/**
 * Runs EPV, the phpBB extension pre validator
 */
class epv extends process_check
{
	/** Levels of the report for each EPV message type */
	const LEVELS = array(
		'Fatal error'	=> report::ERROR,
		'Error'			=> report::ERROR,
		'Warning'		=> report::WARNING,
		'Notice'		=> report::NOTICE,
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_name()
	{
		return 'epv';
	}

	/**
	 * {@inheritdoc}
	 */
	public function run(array $extensions, report $report)
	{
		$filesystem = new Filesystem();
		$work_dir = sys_get_temp_dir() . '/bryxfr_epv_' . bin2hex(random_bytes(8));
		$commands = array();

		try
		{
			foreach ($extensions as $name => $path)
			{
				// EPV expects the folders of a release package: bryxfr/{name}/
				$filesystem->mirror($path, "$work_dir/$name/bryxfr/$name");

				$commands[$name] = array(
					PHP_BINARY,
					dirname(__DIR__, 2) . '/vendor/phpbb/epv/src/EPV.php',
					'run',
					"--dir=$work_dir/$name",
				);
			}

			foreach ($this->pool->run($commands) as $name => $process)
			{
				$this->read_output($name, $process->getOutput() . $process->getErrorOutput(), $report);
			}
		}
		finally
		{
			$filesystem->remove($work_dir);
		}
	}

	/**
	 * Add the messages of EPV to the report
	 *
	 * @param string $name   Name of the extension
	 * @param string $output Output of EPV
	 * @param report $report Report that receives the messages
	 */
	protected function read_output($name, $output, report $report)
	{
		// EPV always colors its output
		$output = trim(preg_replace('#\x1b\[[0-9;]*m#', '', $output));
		$parts = explode('Test results for extension:', $output, 2);

		if (count($parts) !== 2)
		{
			$report->add($name, report::ERROR, "EPV did not finish:\n" . $output);
			return;
		}

		// A message can span several lines
		$types = implode('|', array_keys(self::LEVELS));
		$messages = preg_split('#^(' . $types . '): #m', $parts[1], -1, PREG_SPLIT_DELIM_CAPTURE);

		for ($i = 1, $size = count($messages); $i < $size; $i += 2)
		{
			$text = str_replace("/bryxfr/$name/", '', trim($messages[$i + 1]));

			$report->add($name, self::LEVELS[$messages[$i]], $text);
		}
	}
}
