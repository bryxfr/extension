<?php
/**
 *
 * Whois. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\whois;

/**
 * Extension base.
 */
class ext extends \phpbb\extension\base
{
	/**
	 * Requires phpBB 3.3.0 or later, PHP 7.2 or later and the cURL extension of PHP.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=') && extension_loaded('curl');
	}

	/**
	 * Enable: names of the ACP pages loaded before the migrations add them.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function enable_step($old_state)
	{
		$this->load_page_names();

		return $this->purge_cache(parent::enable_step($old_state));
	}

	/**
	 * Disable: the cache of the board purged at the end.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function disable_step($old_state)
	{
		return $this->purge_cache(parent::disable_step($old_state));
	}

	/**
	 * Purges the cache of the board once the data is removed: what the extension kept there goes with the rest.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		$this->load_page_names();

		return $this->purge_cache(parent::purge_step($old_state));
	}

	/**
	 * Purges the cache of the board after the last step: what the extension kept there goes, with its services and its
	 * templates. On the command line phpBB leaves them, and the pages of the board would stop.
	 *
	 * @param mixed $state State given by phpBB, false after the last step
	 * @return mixed The same state
	 */
	protected function purge_cache($state)
	{
		if ($state === false)
		{
			$this->container->get('cache')->purge();
		}

		return $state;
	}

	/**
	 * Names of the ACP pages, so that the admin log shows them instead of their language keys.
	 *
	 * @return void
	 */
	protected function load_page_names()
	{
		$language = $this->container->get('language');

		if (!$language->is_set('ACP_BRYXFR_WHOIS'))
		{
			$language->add_lang('info_acp_whois', $this->extension_name);
		}
	}
}
