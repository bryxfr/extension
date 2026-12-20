<?php
/**
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace bryxfr\seourls;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Readable URLs. The web server rules (contrib/htaccess.txt) are added to the .htaccess file of the board when the
 * extension is enabled; when it is disabled or its data deleted, they become 301 redirections to the phpBB addresses
 * so the readable addresses already shared or indexed keep working. Without them (file not writable, nginx), links
 * stay phpBB links until the rules are added by hand and the extension is enabled again.
 */
class ext extends \phpbb\extension\base
{
	public function enable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(true);
		}

		return parent::enable_step($old_state);
	}

	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(false);
		}

		return parent::disable_step($old_state);
	}

	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(false);
			$this->container->get('config')->delete(event\listener::RULES);
		}

		return parent::purge_step($old_state);
	}

	private function htaccess(bool $add): void
	{
		$write = true;

		/**
		 * Let a hosting setup that routes readable URLs itself keep its own .htaccess file.
		 *
		 * @event bryxfr.seourls.htaccess
		 * @var bool write Write the rules in the .htaccess file of the board
		 */
		$vars = array('write');
		extract($this->container->get('dispatcher')->trigger_event('bryxfr.seourls.htaccess', compact($vars)));

		if (!$write)
		{
			return;
		}
		$config = $this->container->get('config');
		$rules = new htaccess($this->container->getParameter('core.root_path'), $this->extension_path, (string) $config['script_path']);

		$result = $add ? $rules->add() : $rules->keep();
		$config->set(event\listener::RULES, $add && $result !== htaccess::FAILED ? 1 : 0);

		if ($result === htaccess::FAILED)
		{
			// Not reported silently: readable links stay off (enable) or old readable addresses are not redirected (disable).
			$user = $this->container->get('user');
			$this->container->get('log')->add('critical', (int) ($user->data['user_id'] ?? ANONYMOUS), (string) ($user->ip ?? ''),
				$add ? 'LOG_BRYXFR_SEOURLS_HTACCESS_ADD_FAILED' : 'LOG_BRYXFR_SEOURLS_HTACCESS_KEEP_FAILED');
		}
	}
}
