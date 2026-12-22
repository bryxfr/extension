<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Extension base: keeps permanently deleted content so that administrators can restore it.
 */
class ext extends \phpbb\extension\base
{
	/**
	 * Requires phpBB 3.3.19 or later and PHP 7.2 or later.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.19', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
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
	 * Purge: names of the ACP pages loaded before the migrations are reverted.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		$this->load_page_names();

		return parent::purge_step($old_state);
	}

	/**
	 * Names of the ACP pages, so that the admin log shows them instead of their language keys.
	 *
	 * @return void
	 */
	protected function load_page_names()
	{
		$language = $this->container->get('language');

		if (!$language->is_set('ACP_BRYXFR_RECYCLEBIN'))
		{
			$language->add_lang('info_acp_recyclebin', $this->extension_name);
		}
	}
}
