<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme;

/**
 * Extension base.
 */
class ext extends \phpbb\extension\base
{
	/**
	 * Requires phpBB 3.3.2 or later (role_exists in the migrations) and PHP 7.2 or later.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.2', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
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
	 * Deletes the periods even when they were saved before the migration that adds their entry ran, then purges the
	 * cache of the board once the data is removed: what the extension kept there goes with the rest.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		$this->load_page_names();

		if ($old_state === false)
		{
			$this->container->get('config_text')->delete('bryxfr_theme_schedule');
		}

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

		if (!$language->is_set('ACP_BRYXFR_THEME_MANAGE'))
		{
			$language->add_lang('info_acp_theme', $this->extension_name);
		}
	}
}
