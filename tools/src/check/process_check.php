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

use bryxfr\tools\process_pool;

/**
 * Base of the checks that run command lines
 */
abstract class process_check implements check_interface
{
	/** @var process_pool */
	protected $pool;

	/**
	 * Constructor
	 *
	 * @param process_pool $pool Process pool
	 */
	public function __construct(process_pool $pool)
	{
		$this->pool = $pool;
	}
}
