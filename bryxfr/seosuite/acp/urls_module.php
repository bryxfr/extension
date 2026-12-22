<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\acp;

use bryxfr\seosuite\urls\htaccess;
use bryxfr\seosuite\urls\switcher;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP module: readable addresses turned on or off, state of their rules in the .htaccess file, regenerated in one click.
 *
 * A host panel (PHP handler, HTTPS redirection, cache) may rewrite the .htaccess file and take out or break the block
 * of the extension: readable addresses then end in a 404 error. Regenerating only replaces the block of the extension;
 * every other line is kept.
 */
class urls_module
{
	/** Name of the form key. */
	const FORM_KEY = 'bryxfr_seosuite_urls';

	/** @var string */
	public $u_action;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $page_title;

	/**
	 * Module entry.
	 *
	 * @param string $id
	 * @param string $mode	htaccess
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		/** @var \phpbb\config\config $config */
		$config = $phpbb_container->get('config');

		/** @var \phpbb\language\language $language */
		$language = $phpbb_container->get('language');

		/** @var \phpbb\request\request_interface $request */
		$request = $phpbb_container->get('request');

		/** @var htaccess $rules */
		$rules = $phpbb_container->get('bryxfr.seosuite.urls.htaccess');

		/** @var switcher $switcher */
		$switcher = $phpbb_container->get('bryxfr.seosuite.urls.switcher');

		$this->tpl_name = 'acp_bryxfr_seosuite_urls';
		$this->page_title = 'ACP_BRYXFR_SEOSUITE_URLS_HTACCESS';
		add_form_key(self::FORM_KEY);

		$turn_off = $request->is_set_post('turn_off');

		if ($turn_off || $request->is_set_post('regenerate'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			/** @var \phpbb\user $user */
			$user = $phpbb_container->get('user');
			$written = $turn_off ? $switcher->turn_off() : $switcher->turn_on();

			if ($turn_off || $written)
			{
				$phpbb_container->get('log')->add('admin', (int) $user->data['user_id'], $user->ip,
					$turn_off ? 'LOG_BRYXFR_SEOSUITE_URLS_TURNED_OFF' : 'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_REGENERATED');
			}

			if (!$written)
			{
				trigger_error($language->lang($turn_off ? 'ACP_BRYXFR_SEOSUITE_URLS_TURN_OFF_FAILED' : 'ACP_BRYXFR_SEOSUITE_URLS_REGENERATE_FAILED') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			trigger_error($language->lang($turn_off ? 'ACP_BRYXFR_SEOSUITE_URLS_TURNED_OFF' : 'ACP_BRYXFR_SEOSUITE_URLS_REGENERATED') . adm_back_link($this->u_action));
		}

		$state = $rules->state();

		$phpbb_container->get('template')->assign_vars(array(
			'U_ACTION'							=> $this->u_action,
			'BRYXFR_SEOSUITE_URLS_STATE'		=> $language->lang('ACP_BRYXFR_SEOSUITE_URLS_STATE_' . $state),
			'BRYXFR_SEOSUITE_URLS_EXPECTED'		=> $rules->expected(),
			'S_BRYXFR_SEOSUITE_URLS_ON'			=> $switcher->is_on(),
			'S_BRYXFR_SEOSUITE_URLS_INTACT'		=> $state === htaccess::STATE_INTACT,
			'S_BRYXFR_SEOSUITE_URLS_LINKS_OFF'	=> $state === htaccess::STATE_INTACT && empty($config[switcher::RULES]),
		));
	}
}
