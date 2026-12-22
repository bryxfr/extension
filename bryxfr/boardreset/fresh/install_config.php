<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset\fresh;

/**
 * Settings of phpBB's installer, kept in memory. Its tasks run in one go: the board does not depend on them yet.
 */
class install_config extends \phpbb\install\helper\config
{
	/**
	 * {@inheritdoc}
	 */
	public function get_time_remaining()
	{
		return PHP_INT_MAX;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_memory_remaining()
	{
		return 1;
	}
}
