<?php
/**
 *
 * SEO Urls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Extension base
 *
 * The web server rules (contrib/htaccess.txt) are added to the .htaccess file of the board when the extension is
 * enabled; when it is disabled or its data deleted, they become 301 redirections to the phpBB addresses, so the
 * readable addresses already shared or indexed keep working. Without them (file not writable, nginx), links stay
 * phpBB links until the rules are added by hand and the extension is enabled again.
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
	 * Enable: names of the ACP pages loaded, rules of the readable addresses written in the .htaccess file.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function enable_step($old_state)
	{
		$this->load_page_names();

		if ($old_state === false)
		{
			$this->htaccess(true);
		}

		return parent::enable_step($old_state);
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
			$this->htaccess(false);
		}

		return parent::disable_step($old_state);
	}

	/**
	 * Delete data: readable addresses redirected to the phpBB addresses, config key removed.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		$this->load_page_names();

		if ($old_state === false)
		{
			$this->htaccess(false);
			$this->container->get('config')->delete(event\listener::RULES);
			$this->container->get('config')->delete(watcher::SIGNATURE);
		}

		return parent::purge_step($old_state);
	}

	/**
	 * Rules (enable) or redirections (disable, delete data) written in the .htaccess file of the board.
	 *
	 * @param bool $add	Rules of the enabled extension
	 * @return void
	 */
	private function htaccess(bool $add): void
	{
		$config = $this->container->get('config');
		$rules = htaccess::create($config, $this->container->getParameter('core.root_path'));

		$result = $add ? $rules->add() : $rules->keep();
		$config->set(event\listener::RULES, $add && $result !== htaccess::FAILED ? 1 : 0);

		if ($result === htaccess::FAILED)
		{
			// Never silent: readable links stay off (enable) or readable addresses are not redirected (disable).
			$user = $this->container->get('user');
			$this->container->get('log')->add('critical', (int) ($user->data['user_id'] ?? ANONYMOUS), (string) ($user->ip ?? ''),
				$add ? 'LOG_BRYXFR_SEOURLS_HTACCESS_ADD_FAILED' : 'LOG_BRYXFR_SEOURLS_HTACCESS_KEEP_FAILED');
		}
	}

	/**
	 * Names of the ACP pages, so that the admin log shows them instead of their language keys.
	 *
	 * @return void
	 */
	protected function load_page_names()
	{
		$language = $this->container->get('language');

		if (!$language->is_set('ACP_BRYXFR_SEOURLS'))
		{
			$language->add_lang('info_acp_seourls', $this->extension_name);
		}
	}
}
