<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\postmodels;

/**
 * Extension base.
 */
class ext extends \phpbb\extension\base
{
	/**
	 * Requires phpBB 3.3.0 or later and PHP 7.2 or later. Cannot be enabled once BBCode Box 1.1.7 took over its
	 * data.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return !isset($config['bryxfr_bbcodebox_merged']) && phpbb_version_compare($config['version'], '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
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

		return parent::enable_step($old_state);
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

		$state = parent::purge_step($old_state);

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

		if (!$language->is_set('ACP_BRYXFR_POSTMODELS'))
		{
			$language->add_lang('info_acp_postmodels', $this->extension_name);
		}
	}
}
