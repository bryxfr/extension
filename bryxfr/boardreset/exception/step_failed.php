<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset\exception;

/**
 * A step of the reset failed. The message is a language key, followed by its arguments.
 */
class step_failed extends \RuntimeException
{
	/** @var array */
	protected $arguments;

	/**
	 * @param string $key			Language key
	 * @param mixed  ...$arguments	Arguments of the language key
	 */
	public function __construct($key, ...$arguments)
	{
		$this->arguments = $arguments;

		parent::__construct($key);
	}

	/**
	 * Language key and its arguments.
	 *
	 * @return array
	 */
	public function get_message()
	{
		return array_merge(array($this->getMessage()), $this->arguments);
	}
}
