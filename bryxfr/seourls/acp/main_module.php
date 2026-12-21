<?php
/**
 *
 * SEO Urls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls\acp;

use bryxfr\seourls\event\listener;
use bryxfr\seourls\htaccess;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP module: state of the rules in the .htaccess file, regenerated in one click.
 *
 * A host panel (PHP handler, HTTPS redirection, cache) may rewrite the .htaccess file and take out or break the block
 * of the extension: readable addresses then end in a 404 error. Regenerating only replaces the block of the extension;
 * every other line is kept.
 */
class main_module
{
	/** Name of the form key. */
	const FORM_KEY = 'bryxfr_seourls_acp';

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
		$rules = $phpbb_container->get('bryxfr.seourls.htaccess');

		$this->tpl_name = 'acp_bryxfr_seourls';
		$this->page_title = 'ACP_BRYXFR_SEOURLS_HTACCESS';
		add_form_key(self::FORM_KEY);

		if ($request->is_set_post('regenerate'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			/** @var \phpbb\user $user */
			$user = $phpbb_container->get('user');
			$result = $rules->add();
			$config->set(listener::RULES, $result !== htaccess::FAILED ? 1 : 0);

			if ($result === htaccess::FAILED)
			{
				$phpbb_container->get('log')->add('critical', (int) $user->data['user_id'], $user->ip, 'LOG_BRYXFR_SEOURLS_HTACCESS_ADD_FAILED');
				trigger_error($language->lang('ACP_BRYXFR_SEOURLS_REGENERATE_FAILED') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$phpbb_container->get('log')->add('admin', (int) $user->data['user_id'], $user->ip, 'LOG_BRYXFR_SEOURLS_HTACCESS_REGENERATED');
			trigger_error($language->lang('ACP_BRYXFR_SEOURLS_REGENERATED') . adm_back_link($this->u_action));
		}

		$state = $rules->state();

		$phpbb_container->get('template')->assign_vars(array(
			'U_ACTION'						=> $this->u_action,
			'BRYXFR_SEOURLS_STATE'			=> $language->lang('ACP_BRYXFR_SEOURLS_STATE_' . $state),
			'BRYXFR_SEOURLS_EXPECTED'		=> $rules->expected(),
			'S_BRYXFR_SEOURLS_INTACT'		=> $state === htaccess::STATE_INTACT,
			'S_BRYXFR_SEOURLS_LINKS_OFF'	=> $state === htaccess::STATE_INTACT && empty($config[listener::RULES]),
		));
	}
}
