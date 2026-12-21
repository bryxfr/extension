<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\contactadmin\acp;

use bryxfr\contactadmin\controller\main;
use bryxfr\contactadmin\sender;
use bryxfr\contactadmin\store;

/**
 * ACP module: settings and log of the requests.
 */
class main_module
{
	/** Name of the form key. */
	public const FORM_KEY = 'bryxfr_contactadmin_acp';

	/** Requests per page. */
	public const PER_PAGE = 25;

	/** Bounds of the numeric settings. */
	public const BOUNDS = array(
		'hourly_limit'	=> array(1, 50),
		'retention'		=> array(1, 365),
	);

	/** @var string */
	public $u_action;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $page_title;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/**
	 * Module entry.
	 *
	 * @param string $id
	 * @param string $mode settings or requests
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		$this->config = $phpbb_container->get('config');
		$this->language = $phpbb_container->get('language');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');

		$this->language->add_lang(array('common', 'acp_contactadmin'), 'bryxfr/contactadmin');
		add_form_key(self::FORM_KEY);

		if ($mode === 'requests')
		{
			$this->tpl_name = 'acp_bryxfr_contactadmin_requests';
			$this->page_title = 'ACP_BRYXFR_CONTACTADMIN_REQUESTS';
			$this->requests($phpbb_container->get('bryxfr.contactadmin.store'), $phpbb_container->get('pagination'), $phpbb_container->get('user'));
			return;
		}

		$this->tpl_name = 'acp_bryxfr_contactadmin';
		$this->page_title = 'ACP_BRYXFR_CONTACTADMIN_SETTINGS';
		$this->settings($phpbb_container->get('config_text'), $phpbb_container->get('dbal.conn'), $phpbb_container->get('log'), $phpbb_container->get('user'));
	}

	/**
	 * Settings form.
	 *
	 * @param \phpbb\config\db_text				$config_text
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\log\log_interface			$log
	 * @param \phpbb\user						$user
	 * @return void
	 */
	protected function settings(\phpbb\config\db_text $config_text, \phpbb\db\driver\driver_interface $db, \phpbb\log\log_interface $log, \phpbb\user $user)
	{
		$prefix = sender::CONFIG_PREFIX;
		$errors = array();
		$bot_name = $this->request->variable('bot_name', '', true);

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$bot_id = 0;
			if ($bot_name !== '')
			{
				$sql = 'SELECT user_id
					FROM ' . USERS_TABLE . "
					WHERE username_clean = '" . $db->sql_escape(utf8_clean_string($bot_name)) . "'
						AND " . $db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER));
				$result = $db->sql_query($sql);
				$bot_id = (int) $db->sql_fetchfield('user_id');
				$db->sql_freeresult($result);

				if (!$bot_id)
				{
					$errors[] = $this->language->lang('ACP_BRYXFR_CONTACTADMIN_BOT_UNKNOWN');
				}
			}

			$method = $this->request->variable('method', 'email');
			if ($method !== 'email' && !$bot_id)
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_CONTACTADMIN_BOT_REQUIRED');
			}

			$forum_id = $this->request->variable('forum_id', 0);
			if ($method === 'topic' && !$forum_id)
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_CONTACTADMIN_FORUM_REQUIRED');
			}

			if (!$errors)
			{
				$recipients = $this->request->variable('recipients', 'admins');

				$this->config->set($prefix . 'enabled', $this->request->variable('enabled', 0) ? 1 : 0);
				$this->config->set($prefix . 'method', in_array($method, sender::METHODS, true) ? $method : 'email');
				$this->config->set($prefix . 'recipients', in_array($recipients, sender::RECIPIENTS, true) ? $recipients : 'admins');
				$this->config->set($prefix . 'bot_id', $bot_id);
				$this->config->set($prefix . 'forum_id', $forum_id);
				$this->config->set($prefix . 'captcha', min(max($this->request->variable('captcha', main::CAPTCHA_GUESTS), main::CAPTCHA_NOBODY), main::CAPTCHA_EVERYONE));
				$this->config->set($prefix . 'consent', $this->request->variable('consent', 0) ? 1 : 0);

				foreach (self::BOUNDS as $key => list($min, $max))
				{
					$this->config->set($prefix . $key, min(max($this->request->variable($key, $min), $min), $max));
				}

				$reasons = main::reasons($this->request->variable('reasons', '', true));
				$config_text->set($prefix . 'reasons', implode("\n", array_slice($reasons, 0, 50)));

				$log->add('admin', (int) $user->data['user_id'], $user->ip, 'LOG_BRYXFR_CONTACTADMIN_SETTINGS');
				trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		if (!$this->request->is_set_post('submit') && (int) $this->config[$prefix . 'bot_id'])
		{
			$sql = 'SELECT username
				FROM ' . USERS_TABLE . '
				WHERE user_id = ' . (int) $this->config[$prefix . 'bot_id'];
			$result = $db->sql_query($sql);
			$bot_name = (string) $db->sql_fetchfield('username');
			$db->sql_freeresult($result);
		}

		if (!function_exists('make_forum_select'))
		{
			global $phpbb_root_path, $phpEx;
			include($phpbb_root_path . 'includes/functions_admin.' . $phpEx);
		}

		$this->template->assign_vars(array(
			'U_ACTION'							=> $this->u_action,
			'BRYXFR_CONTACTADMIN_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_CONTACTADMIN_ENABLED'		=> (bool) $this->config[$prefix . 'enabled'],
			'BRYXFR_CONTACTADMIN_CONSENT'		=> (bool) $this->config[$prefix . 'consent'],
			'BRYXFR_CONTACTADMIN_BOT_NAME'		=> $bot_name,
			'BRYXFR_CONTACTADMIN_FORUMS'		=> make_forum_select((int) $this->config[$prefix . 'forum_id'], false, false, true, false),
			'BRYXFR_CONTACTADMIN_HOURLY_LIMIT'	=> (int) $this->config[$prefix . 'hourly_limit'],
			'BRYXFR_CONTACTADMIN_RETENTION'		=> (int) $this->config[$prefix . 'retention'],
			'BRYXFR_CONTACTADMIN_REASONS'		=> $config_text->get($prefix . 'reasons'),
		));

		$this->assign_options('method', sender::METHODS, (string) $this->config[$prefix . 'method'], 'BRYXFR_CONTACTADMIN_METHOD_');
		$this->assign_options('recipients', sender::RECIPIENTS, (string) $this->config[$prefix . 'recipients'], 'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_');
		$this->assign_options('captcha', array(main::CAPTCHA_NOBODY, main::CAPTCHA_GUESTS, main::CAPTCHA_EVERYONE), (int) $this->config[$prefix . 'captcha'], 'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_');
	}

	/**
	 * Options of a selection.
	 *
	 * @param string	$name		Template block
	 * @param array		$values
	 * @param mixed		$current
	 * @param string	$lang_prefix
	 * @return void
	 */
	protected function assign_options($name, array $values, $current, $lang_prefix)
	{
		foreach ($values as $value)
		{
			$this->template->assign_block_vars('bryxfr_contactadmin_' . $name, array(
				'VALUE'		=> $value,
				'LABEL'		=> $this->language->lang($lang_prefix . strtoupper($value)),
				'SELECTED'	=> $value === $current,
			));
		}
	}

	/**
	 * Log of the requests, newest first, with deletion.
	 *
	 * @param store						$store
	 * @param \phpbb\pagination			$pagination
	 * @param \phpbb\user				$user
	 * @return void
	 */
	protected function requests(store $store, \phpbb\pagination $pagination, \phpbb\user $user)
	{
		$start = max(0, $this->request->variable('start', 0));
		$marked = array_map('intval', $this->request->variable('mark', array(0)));

		if ($this->request->is_set_post('delete_marked') && $marked)
		{
			if (confirm_box(true))
			{
				$store->delete($marked);
				trigger_error($this->language->lang('ACP_BRYXFR_CONTACTADMIN_DELETED') . adm_back_link($this->u_action . '&amp;start=' . $start));
			}

			confirm_box(false, $this->language->lang('ACP_BRYXFR_CONTACTADMIN_DELETE_CONFIRM'), build_hidden_fields(array(
				'delete_marked'	=> true,
				'mark'			=> $marked,
				'start'			=> $start,
			)));
		}

		list($rows, $total) = $store->page($start, self::PER_PAGE);

		foreach ($rows as $row)
		{
			$this->template->assign_block_vars('bryxfr_contactadmin_requests', array(
				'ID'		=> (int) $row['request_id'],
				'TIME'		=> $user->format_date((int) $row['request_time']),
				'SENDER'	=> ((int) $row['user_id'] !== ANONYMOUS) ? get_username_string('full', (int) $row['user_id'], $row['sender_name'], '') : $row['sender_name'],
				'EMAIL'		=> $row['sender_email'],
				'IP'		=> $row['sender_ip'],
				'REASON'	=> $row['reason'],
				'SUBJECT'	=> $row['subject'],
				'MESSAGE'	=> nl2br($row['message']),
				'DELIVERY'	=> $row['delivered'] ? $this->language->lang('BRYXFR_CONTACTADMIN_METHOD_' . strtoupper($row['delivery'])) : $this->language->lang('ACP_BRYXFR_CONTACTADMIN_NOT_DELIVERED'),
				'S_FAILED'	=> !$row['delivered'],
			));
		}

		$pagination->generate_template_pagination($this->u_action, 'pagination', 'start', $total, self::PER_PAGE, $start);

		$this->template->assign_vars(array(
			'U_ACTION'						=> $this->u_action . '&amp;start=' . $start,
			'BRYXFR_CONTACTADMIN_TOTAL'		=> $this->language->lang('ACP_BRYXFR_CONTACTADMIN_TOTAL', $total),
			'BRYXFR_CONTACTADMIN_RETENTION'	=> $this->language->lang('ACP_BRYXFR_CONTACTADMIN_RETENTION_NOTE', (int) $this->config[sender::CONFIG_PREFIX . 'retention']),
		));
	}
}
