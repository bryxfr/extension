<?php
/**
 *
 * Sitemap. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemap;

/**
 * Extension base.
 */
class ext extends \phpbb\extension\base
{
	/**
	 * Requires phpBB 3.3.0 or later and PHP 7.2 or later. Refused once SEO Meta 1.0.3 or later has taken over the
	 * feature: its migration adds the setting read here.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return !isset($config['bryxfr_seourls_enabled']) && phpbb_version_compare($config['version'], '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}

	/**
	 * Delete data: nothing is deleted any more, the settings and the permission now belong to SEO Meta.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		return false;
	}
}
