<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\acp;

use bryxfr\advertisements\blockers;
use bryxfr\advertisements\slots;

/**
 * ACP page: message shown to the visitors who block the advertisements.
 */
class blockers_page
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_advertisements_blockers';

	/** @var array Yes or no settings of the page */
	const SWITCHES = array('adblock', 'adblock_members', 'privacy');

	/** @var string */
	public $tpl_name = 'acp_bryxfr_advertisements_blockers';

	/** @var string */
	public $u_action;

	/**
	 * Shows the page and handles its form
	 *
	 * @return void
	 */
	public function main()
	{
		global $phpbb_container;

		/** @var blockers $blockers */
		$blockers = $phpbb_container->get('bryxfr.advertisements.blockers');

		/** @var slots $slots */
		$slots = $phpbb_container->get('bryxfr.advertisements.slots');

		$config = $phpbb_container->get('config');
		$language = $phpbb_container->get('language');
		$request = $phpbb_container->get('request');

		$language->add_lang(array('common', 'acp_advertisements'), 'bryxfr/advertisements');
		add_form_key(self::FORM_KEY);

		$values = array(
			'adblock'			=> $blockers->is_enabled(),
			'adblock_members'	=> $blockers->is_for_members(),
			'privacy'			=> $blockers->is_explained(),
		);
		$message = $slots->message();
		$errors = array();

		if ($request->is_set_post('submit'))
		{
			foreach (self::SWITCHES as $name)
			{
				$values[$name] = (bool) $request->variable($name, 0);
			}
			$message = $request->variable('message', '', true);

			if (!check_form_key(self::FORM_KEY))
			{
				$errors[] = $language->lang('FORM_INVALID');
			}

			if (utf8_strlen(htmlspecialchars_decode($message, ENT_COMPAT)) > blockers::MESSAGE_MAX)
			{
				$errors[] = $language->lang('ACP_BRYXFR_ADVERTISEMENTS_MESSAGE_LONG', blockers::MESSAGE_MAX);
			}

			if (!$errors)
			{
				foreach ($values as $name => $value)
				{
					$config->set(slots::CONFIG_PREFIX . $name, (int) $value);
				}

				// The database tables of phpBB do not hold the characters of 4 bytes, such as emojis, as they are
				$slots->set_message(utf8_encode_ucr($message));

				$user = $phpbb_container->get('user');
				$phpbb_container->get('log')->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_ADVERTISEMENTS_BLOCKERS');
				trigger_error($language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		$root_path = $phpbb_container->getParameter('core.root_path');
		$php_ext = $phpbb_container->getParameter('core.php_ext');

		$phpbb_container->get('template')->assign_vars(array(
			'BRYXFR_ADS_ERRORS'			=> implode('<br />', $errors),
			'BRYXFR_ADS_ADBLOCK'		=> $values['adblock'],
			'BRYXFR_ADS_MEMBERS'		=> $values['adblock_members'],
			'BRYXFR_ADS_PRIVACY'		=> $values['privacy'],
			'BRYXFR_ADS_MESSAGE'		=> $message,
			'BRYXFR_ADS_MESSAGE_MAX'	=> blockers::MESSAGE_MAX,
			'S_BRYXFR_ADS_NONE'			=> !$blockers->has_advertisements(),
			'U_ACTION'					=> $this->u_action,
			'U_BRYXFR_ADS_PREVIEW'		=> append_sid($root_path . 'index.' . $php_ext, blockers::PREVIEW . '=1'),
		));
	}
}
