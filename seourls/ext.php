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

		if (!$add)
		{
			$rules->keep();
			$config->set(event\listener::RULES, 0);
		}
		else
		{
			$config->set(event\listener::RULES, $rules->add() !== htaccess::FAILED ? 1 : 0);
		}
	}
}
