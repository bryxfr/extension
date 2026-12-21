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

/**
 * Collects the results of the checks and displays them
 */
class report
{
	const ERROR = 'error';
	const WARNING = 'warning';
	const NOTICE = 'notice';

	/** @var array Names of the checked extensions */
	protected $extensions;

	/** @var string Name of the running check */
	protected $check = '';

	/** @var array Messages by extension, each one as (level, check, text) */
	protected $messages = array();

	/** @var array Number of messages by check and level */
	protected $counts = array();

	/**
	 * Constructor
	 *
	 * @param array $extensions Names of the checked extensions
	 */
	public function __construct(array $extensions)
	{
		$this->extensions = $extensions;
	}

	/**
	 * Attach the next messages to a check
	 *
	 * @param string $check Name of the check
	 */
	public function start_check($check)
	{
		$this->check = $check;
		$this->counts[$check] = array_fill_keys(array(self::ERROR, self::WARNING, self::NOTICE), 0);
	}

	/**
	 * Add a message
	 *
	 * @param string $extension Name of the extension
	 * @param string $level     One of the level constants
	 * @param string $text      Text of the message
	 */
	public function add($extension, $level, $text)
	{
		$this->messages[$extension][] = array($level, $this->check, $text);
		$this->counts[$this->check][$level]++;
	}

	/**
	 * Whether there is something to fix; notices are for information
	 *
	 * @return bool
	 */
	public function has_problems()
	{
		foreach ($this->counts as $counts)
		{
			if ($counts[self::ERROR] || $counts[self::WARNING])
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Display the messages of each extension, then the totals of each check
	 */
	public function display()
	{
		foreach ($this->extensions as $extension)
		{
			if (empty($this->messages[$extension]))
			{
				echo "bryxfr/$extension: OK\n";
				continue;
			}

			echo "bryxfr/$extension:\n";

			foreach ($this->messages[$extension] as list($level, $check, $text))
			{
				printf("  %-8s %-9s %s\n", $level, $check, str_replace("\n", "\n" . str_repeat(' ', 21), $text));
			}
		}

		printf("\n%d extensions checked with PHP %s\n", count($this->extensions), PHP_VERSION);

		foreach ($this->counts as $check => $counts)
		{
			printf("  %-9s %d errors, %d warnings, %d notices\n", $check, $counts[self::ERROR], $counts[self::WARNING], $counts[self::NOTICE]);
		}
	}
}
