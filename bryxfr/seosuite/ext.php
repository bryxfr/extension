<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite;

use bryxfr\seosuite\urls\htaccess;
use bryxfr\seosuite\urls\switcher;

/**
 * Extension base.
 *
 * When the readable addresses are on, their rules (contrib/htaccess.txt) are written in the .htaccess file of the
 * board each time the extension is enabled. When it is disabled, they become 301 redirections to the phpBB addresses,
 * so the readable addresses already shared or indexed keep working.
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
	 * Enable: names of the ACP pages loaded before the migrations add them, then rules of the readable addresses
	 * written once the migrations have run.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function enable_step($old_state)
	{
		$this->load_page_names();

		$state = parent::enable_step($old_state);

		if ($state === false)
		{
			$this->write_rules(true);
		}

		return $this->purge_cache($state);
	}

	/**
	 * Disable: readable addresses redirected to the phpBB addresses.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->write_rules(false);
		}

		return $this->purge_cache(parent::disable_step($old_state));
	}

	/**
	 * Delete data: readable addresses redirected to the phpBB addresses, then the cache of the board purged, with the
	 * sitemap and the robots.txt file kept there.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		$this->load_page_names();

		if ($old_state === false)
		{
			$this->write_rules(false);
		}

		return $this->purge_cache(parent::purge_step($old_state));
	}

	/**
	 * Rules or redirections written in the .htaccess file of the board, only when the readable addresses are on: the
	 * file is never touched otherwise. The services of the extension do not exist yet when it is being enabled.
	 *
	 * @param bool $add	Rules of the readable addresses, otherwise redirections to the phpBB addresses
	 * @return void
	 */
	protected function write_rules($add)
	{
		$config = $this->container->get('config');
		$htaccess = htaccess::create($config, $this->container->getParameter('core.root_path'));
		$switcher = new switcher($config, $htaccess, $this->container->get('log'), $this->container->get('user'));

		if ($switcher->is_on())
		{
			$switcher->write($add);
		}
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

		if (!$language->is_set('ACP_BRYXFR_SEOSUITE_URLS_TURN_ON'))
		{
			$language->add_lang('info_acp_seosuite', $this->extension_name);
		}
	}
}
