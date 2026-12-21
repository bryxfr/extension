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
		'max_attempts'	=> array(0, 100),
		'retention'		=> array(1, 365),
	);

	/** Yes / no settings. */
	public const SWITCHES = array('enabled', 'consent', 'check_name', 'check_email', 'attachments');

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

				foreach (self::SWITCHES as $key)
				{
					$this->config->set($prefix . $key, $this->request->variable($key, 0) ? 1 : 0);
				}

				$this->config->set($prefix . 'method', in_array($method, sender::METHODS, true) ? $method : 'email');
				$this->config->set($prefix . 'recipients', in_array($recipients, sender::RECIPIENTS, true) ? $recipients : 'admins');
				$this->config->set($prefix . 'bot_id', $bot_id);
				$this->config->set($prefix . 'forum_id', $forum_id);
				$this->config->set($prefix . 'captcha', min(max($this->request->variable('captcha', main::CAPTCHA_GUESTS), main::CAPTCHA_NOBODY), main::CAPTCHA_EVERYONE));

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

		foreach (self::SWITCHES as $key)
		{
			$this->template->assign_var('BRYXFR_CONTACTADMIN_' . strtoupper($key), (bool) $this->config[$prefix . $key]);
		}

		$this->template->assign_vars(array(
			'U_ACTION'							=> $this->u_action,
			'BRYXFR_CONTACTADMIN_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_CONTACTADMIN_BOT_NAME'		=> $bot_name,
			'BRYXFR_CONTACTADMIN_FORUMS'		=> make_forum_select((int) $this->config[$prefix . 'forum_id'], false, false, true, false),
			'BRYXFR_CONTACTADMIN_HOURLY_LIMIT'	=> (int) $this->config[$prefix . 'hourly_limit'],
			'BRYXFR_CONTACTADMIN_MAX_ATTEMPTS'	=> (int) $this->config[$prefix . 'max_attempts'],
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
	 * Log of the requests, newest first, filtered by status, with their follow-up and their deletion.
	 *
	 * @param store						$store
	 * @param \phpbb\pagination			$pagination
	 * @param \phpbb\user				$user
	 * @return void
	 */
	protected function requests(store $store, \phpbb\pagination $pagination, \phpbb\user $user)
	{
		$status = store::status($this->request->variable('status', -1));
		$start = max(0, $this->request->variable('start', 0));
		$list_url = $this->u_action . (($status >= 0) ? '&amp;status=' . $status : '');
		$action = $this->request->variable('action', '');
		$request_id = $this->request->variable('id', 0);

		if ($request_id && in_array($action, array('edit', 'delete'), true))
		{
			$row = $store->get($request_id);

			if (!$row)
			{
				trigger_error($this->language->lang('ACP_BRYXFR_CONTACTADMIN_REQUEST_NOT_FOUND') . adm_back_link($list_url), E_USER_WARNING);
			}

			if ($action === 'edit')
			{
				$this->edit_request($store, $row, $list_url, $user);
				return;
			}

			$this->delete_requests($store, array($request_id), $list_url, $user, array('action' => 'delete', 'id' => $request_id));
		}

		$marked = array_map('intval', $this->request->variable('mark', array(0)));

		if ($this->request->is_set_post('delete_marked') && $marked)
		{
			$this->delete_requests($store, $marked, $list_url . '&amp;start=' . $start, $user, array('delete_marked' => true, 'mark' => $marked, 'start' => $start));
		}

		$counts = $store->counts();
		$total = $counts[$status];
		$start = $pagination->validate_start($start, self::PER_PAGE, $total);

		foreach ($store->page($status, $start, self::PER_PAGE) as $row)
		{
			$this->template->assign_block_vars('bryxfr_contactadmin_requests', $this->request_vars($row, $user) + array(
				'U_EDIT'	=> $list_url . '&amp;action=edit&amp;id=' . (int) $row['request_id'],
			));
		}

		foreach (array(-1 => 'ALL') + store::STATUSES as $value => $key)
		{
			$this->template->assign_block_vars('bryxfr_contactadmin_filters', array(
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_CONTACTADMIN_STATUS_' . $key),
				'COUNT'		=> $counts[$value],
				'U_FILTER'	=> $this->u_action . (($value >= 0) ? '&amp;status=' . $value : ''),
				'S_ACTIVE'	=> $value === $status,
			));
		}

		$pagination->generate_template_pagination($list_url, 'pagination', 'start', $total, self::PER_PAGE, $start);

		$this->template->assign_vars(array(
			'U_ACTION'						=> $list_url . '&amp;start=' . $start,
			'BRYXFR_CONTACTADMIN_TOTAL'		=> $this->language->lang('ACP_BRYXFR_CONTACTADMIN_TOTAL', $total),
			'BRYXFR_CONTACTADMIN_RETENTION'	=> $this->language->lang('ACP_BRYXFR_CONTACTADMIN_RETENTION_NOTE', (int) $this->config[sender::CONFIG_PREFIX . 'retention']),
		));
	}

	/**
	 * Follow-up of a request: status, note of the team and link to the answer.
	 *
	 * @param store			$store
	 * @param array			$row
	 * @param string		$list_url
	 * @param \phpbb\user	$user
	 * @return void
	 */
	protected function edit_request(store $store, array $row, $list_url, \phpbb\user $user)
	{
		global $phpbb_container;

		$request_id = (int) $row['request_id'];
		$status = (int) $row['request_status'];
		$note = (string) $row['request_note'];
		$url = (string) $row['response_url'];
		$errors = array();

		if ($this->request->is_set_post('submit'))
		{
			$status = store::status($this->request->variable('request_status', -1));
			$note = $this->request->variable('request_note', '', true);
			$url = trim($this->request->variable('response_url', '', true));

			if (!check_form_key(self::FORM_KEY))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}

			if ($status < 0)
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_CONTACTADMIN_STATUS_INVALID');
			}

			if ($url !== '' && store::valid_url($url) === '')
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_CONTACTADMIN_URL_INVALID');
			}

			if (utf8_strlen($note) > store::NOTE_MAX)
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_CONTACTADMIN_NOTE_TOO_LONG', store::NOTE_MAX);
			}

			if (!$errors)
			{
				$store->update($request_id, $status, $note, store::valid_url($url), (int) $user->data['user_id']);
				$phpbb_container->get('log')->add('admin', (int) $user->data['user_id'], $user->ip, 'LOG_BRYXFR_CONTACTADMIN_REQUEST_UPDATED', false, array($row['subject'], $this->language->lang('ACP_BRYXFR_CONTACTADMIN_STATUS_' . store::STATUSES[$status])));

				trigger_error($this->language->lang('ACP_BRYXFR_CONTACTADMIN_REQUEST_SAVED') . adm_back_link($list_url));
			}
		}

		foreach (store::STATUSES as $value => $key)
		{
			$this->template->assign_block_vars('bryxfr_contactadmin_statuses', array(
				'VALUE'		=> $value,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_CONTACTADMIN_STATUS_' . $key),
				'SELECTED'	=> $value === $status,
			));
		}

		$this->template->assign_vars($this->request_vars($row, $user) + array(
			'S_BRYXFR_CONTACTADMIN_EDIT'	=> true,
			'BRYXFR_CONTACTADMIN_ERRORS'	=> implode('<br />', $errors),
			'BRYXFR_CONTACTADMIN_NOTE'		=> $note,
			'BRYXFR_CONTACTADMIN_URL'		=> $url,
			'BRYXFR_CONTACTADMIN_NOTE_MAX'	=> store::NOTE_MAX,
			'U_ACTION'						=> $list_url . '&amp;action=edit&amp;id=' . $request_id,
			'U_DELETE'						=> $list_url . '&amp;action=delete&amp;id=' . $request_id,
			'U_BACK'						=> $list_url,
		));
	}

	/**
	 * Deletes requests once confirmed.
	 *
	 * @param store			$store
	 * @param array			$request_ids
	 * @param string		$back_url
	 * @param \phpbb\user	$user
	 * @param array			$hidden_fields	Fields of the confirmation
	 * @return void
	 */
	protected function delete_requests(store $store, array $request_ids, $back_url, \phpbb\user $user, array $hidden_fields)
	{
		global $phpbb_container;

		if (confirm_box(true))
		{
			$deleted = $store->delete($request_ids);
			$phpbb_container->get('log')->add('admin', (int) $user->data['user_id'], $user->ip, 'LOG_BRYXFR_CONTACTADMIN_REQUESTS_DELETED', false, array($deleted));

			trigger_error($this->language->lang('ACP_BRYXFR_CONTACTADMIN_DELETED') . adm_back_link($back_url));
		}

		confirm_box(false, $this->language->lang('ACP_BRYXFR_CONTACTADMIN_DELETE_CONFIRM'), build_hidden_fields($hidden_fields));
		redirect(str_replace('&amp;', '&', $back_url));
	}

	/**
	 * Template values of a request (texts escaped as stored).
	 *
	 * @param array			$row
	 * @param \phpbb\user	$user
	 * @return array
	 */
	protected function request_vars(array $row, \phpbb\user $user)
	{
		global $phpbb_root_path, $phpEx;

		$status = store::status((int) $row['request_status']);
		$status = ($status < 0) ? 0 : $status;

		return array(
			'ID'			=> (int) $row['request_id'],
			'TIME'			=> $user->format_date((int) $row['request_time']),
			'SENDER'		=> ((int) $row['user_id'] !== ANONYMOUS) ? get_username_string('full', (int) $row['user_id'], $row['sender_name'], '') : $row['sender_name'],
			'EMAIL'			=> $row['sender_email'],
			'IP'			=> $row['sender_ip'],
			'REASON'		=> $row['reason'],
			'SUBJECT'		=> $row['subject'],
			'MESSAGE'		=> nl2br($row['message']),
			'DELIVERY'		=> $row['delivered'] ? $this->language->lang('BRYXFR_CONTACTADMIN_METHOD_' . strtoupper($row['delivery'])) : $this->language->lang('ACP_BRYXFR_CONTACTADMIN_NOT_DELIVERED'),
			'S_FAILED'		=> !$row['delivered'],
			'STATUS'		=> $this->language->lang('ACP_BRYXFR_CONTACTADMIN_STATUS_' . store::STATUSES[$status]),
			'STATUS_KEY'	=> strtolower(store::STATUSES[$status]),
			'NOTE'			=> nl2br($row['request_note']),
			'U_ANSWER'		=> $row['response_url'],
			'HANDLED'		=> $row['handled_time'] ? $this->language->lang('ACP_BRYXFR_CONTACTADMIN_HANDLED', $user->format_date((int) $row['handled_time'])) : '',
			'U_TOPIC'		=> $row['topic_id'] ? append_sid($phpbb_root_path . 'viewtopic.' . $phpEx, 't=' . (int) $row['topic_id']) : '',
		);
	}
}
