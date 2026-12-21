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
 * A check of the extensions
 */
interface check_interface
{
	/**
	 * Short name displayed in the report
	 *
	 * @return string
	 */
	public function get_name();

	/**
	 * Check extensions
	 *
	 * @param array  $extensions Paths of the extensions, by name
	 * @param report $report     Report that receives the messages
	 */
	public function run(array $extensions, report $report);
}
