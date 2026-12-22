<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\event;

use bryxfr\seosuite\urls\htaccess;
use bryxfr\seosuite\urls\switcher;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Warning on the ACP index when the block of the extension is missing from the .htaccess file or was changed (by the
 * host panel, by hand), with a link to the ACP page that regenerates it.
 */
class urls_acp_listener implements EventSubscriberInterface
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var htaccess */
	protected $rules;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var string */
	protected $admin_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config $config			Configuration
	 * @param htaccess $rules						Rules of the .htaccess file
	 * @param \phpbb\auth\auth $auth				Permissions
	 * @param \phpbb\template\template $template	Template
	 * @param string $root_path						phpBB root path
	 * @param string $admin_path					ACP folder, relative to the root path
	 * @param string $php_ext						php file extension
	 */
	public function __construct(\phpbb\config\config $config, htaccess $rules, \phpbb\auth\auth $auth, \phpbb\template\template $template, string $root_path, string $admin_path, string $php_ext)
	{
		$this->config = $config;
		$this->rules = $rules;
		$this->auth = $auth;
		$this->template = $template;
		$this->admin_path = $root_path . $admin_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.acp_main_notice'	=> 'notice',
		);
	}

	/**
	 * State of the rules, when the readable addresses are on and only for the administrators who can regenerate them.
	 *
	 * @return void
	 */
	public function notice(): void
	{
		if (empty($this->config[switcher::ENABLED]) || !$this->auth->acl_get('a_server'))
		{
			return;
		}
		$state = $this->rules->state();

		if ($state === htaccess::STATE_INTACT)
		{
			return;
		}

		$this->template->assign_vars(array(
			'BRYXFR_SEOSUITE_URLS_STATE'	=> 'ACP_BRYXFR_SEOSUITE_URLS_STATE_' . $state,
			'U_BRYXFR_SEOSUITE_URLS'		=> append_sid($this->admin_path . 'index.' . $this->php_ext, 'i=-bryxfr-seosuite-acp-main_module&amp;mode=manage&amp;tab=urls'),
		));
	}
}
