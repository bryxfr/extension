<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\contactadmin;

/**
 * Delivers a contact request by email, by private message or as a new topic. A private message or a topic is sent
 * by the account chosen in the ACP; when that cannot be done, the request goes by email and the administrators are
 * told in the error log, at most once an hour.
 */
class sender
{
	/** Prefix of the configuration keys. */
	public const CONFIG_PREFIX = 'bryxfr_contactadmin_';

	/** Delivery methods. */
	public const METHODS = array('email', 'pm', 'topic');

	/** Recipients of emails and private messages. */
	public const RECIPIENTS = array('admins', 'contact', 'founders');

	/** Least time between two alerts about the settings, in seconds. */
	public const ALERT_INTERVAL = 3600;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var int Topic posted by the last delivery */
	protected $topic_id = 0;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\log\log_interface			$log
	 * @param \phpbb\user						$user
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\log\log_interface $log, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->language = $language;
		$this->log = $log;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Delivers a request with the configured method, or by email when that method cannot be used.
	 *
	 * @param array $request			Logged request (texts escaped as phpBB stores them)
	 * @param array $attachment_data	Uploaded attachment, for a private message or a topic
	 * @param bool	$copy				Whether a member asked for a copy of the email
	 * @return array Method used (an empty string when the request could not be delivered) and topic posted
	 */
	public function deliver(array $request, array $attachment_data = array(), $copy = false)
	{
		$method = $this->method();
		$this->topic_id = 0;

		if ($method === 'pm' || $method === 'topic')
		{
			$problem = ($method === 'pm') ? $this->send_pm($request, $attachment_data) : $this->post_topic($request, $attachment_data);

			if ($problem === null)
			{
				return array($method, $this->topic_id);
			}

			$this->alert($method, $problem);
		}

		return array($this->send_email($request, $copy) ? 'email' : '', 0);
	}

	/**
	 * Configured method.
	 *
	 * @return string email, pm or topic
	 */
	public function method()
	{
		$method = (string) $this->config[self::CONFIG_PREFIX . 'method'];

		return in_array($method, self::METHODS, true) ? $method : 'email';
	}

	/**
	 * Whether the current user may join a file: attachments allowed by the settings and by the board, a private
	 * message or a topic as method, and the permissions of the user to attach a file there.
	 *
	 * @return bool
	 */
	public function attachments_allowed()
	{
		$method = $this->method();

		if ($method === 'email' || empty($this->config[self::CONFIG_PREFIX . 'attachments']) || empty($this->config['allow_attachments']) || !@ini_get('file_uploads'))
		{
			return false;
		}

		if ($method === 'topic')
		{
			return $this->auth->acl_get('f_attach', (int) $this->config[self::CONFIG_PREFIX . 'forum_id']) && $this->auth->acl_get('u_attach');
		}

		return !empty($this->config['allow_pm_attach']) && $this->auth->acl_get('u_pm_attach');
	}

	/**
	 * Uploads the file joined to the form, as the sending account which will own it.
	 *
	 * @param string $field Name of the file field
	 * @return array Attachment data and error messages
	 */
	public function upload($field)
	{
		$sender = $this->sender_account();

		if ($sender === null)
		{
			return array(array(), array());
		}

		if (!class_exists('parse_message'))
		{
			include($this->root_path . 'includes/message_parser.' . $this->php_ext);
		}

		$this->language->add_lang('posting');

		$method = $this->method();
		$parser = new \parse_message();

		$this->run_as($sender, function () use ($parser, $field, $method) {
			$parser->parse_attachments($field, 'post', ($method === 'topic') ? (int) $this->config[self::CONFIG_PREFIX . 'forum_id'] : 0, true, false, false, $method === 'pm');
		});

		return array($parser->attachment_data, $parser->warn_msg);
	}

	/**
	 * Sends the request by email to the recipients, and a copy to the member who sent it when asked.
	 *
	 * @param array	$request
	 * @param bool	$copy
	 * @return bool Whether at least one email was sent
	 */
	protected function send_email(array $request, $copy = false)
	{
		if (empty($this->config['email_enable']))
		{
			return false;
		}

		if ((string) $this->config[self::CONFIG_PREFIX . 'recipients'] === 'contact' && !empty($this->config['board_contact']))
		{
			$recipients = array(array(
				'username'		=> $this->config['board_contact_name'] ?: $this->config['sitename'],
				'user_email'	=> $this->config['board_contact'],
				'user_lang'		=> $this->config['default_lang'],
			));
		}
		else
		{
			$recipients = $this->recipient_users();
		}

		if (!$recipients)
		{
			return false;
		}

		if (!class_exists('messenger'))
		{
			include($this->root_path . 'includes/functions_messenger.' . $this->php_ext);
		}

		$messenger = new \messenger(false);
		$sent = false;

		if ($copy && (int) $request['user_id'] !== ANONYMOUS && $request['sender_email'] !== '')
		{
			$recipients[] = array(
				'username'		=> htmlspecialchars_decode($request['sender_name'], ENT_COMPAT),
				'user_email'	=> htmlspecialchars_decode($request['sender_email'], ENT_COMPAT),
				'user_lang'		=> $this->user->data['user_lang'],
				'copy'			=> true,
			);
		}

		foreach ($recipients as $recipient)
		{
			$is_copy = !empty($recipient['copy']);

			$messenger->template('@bryxfr_contactadmin/contactadmin', $recipient['user_lang']);
			$messenger->to($recipient['user_email'], $recipient['username']);

			if ($request['sender_email'] !== '' && !$is_copy)
			{
				$messenger->replyto(htmlspecialchars_decode($request['sender_email'], ENT_COMPAT));
			}

			$messenger->anti_abuse_headers($this->config, $this->user);
			$messenger->assign_vars(array(
				'SENDER_NAME'	=> htmlspecialchars_decode($request['sender_name'], ENT_COMPAT),
				'SENDER_EMAIL'	=> htmlspecialchars_decode($request['sender_email'], ENT_COMPAT),
				'SENDER_IP'		=> $request['sender_ip'],
				'REASON'		=> htmlspecialchars_decode($request['reason'], ENT_COMPAT),
				'SUBJECT'		=> htmlspecialchars_decode($request['subject'], ENT_COMPAT),
				'MESSAGE'		=> htmlspecialchars_decode($request['message'], ENT_COMPAT),
				'S_COPY'		=> $is_copy,
			));

			$sent = $messenger->send(NOTIFY_EMAIL) || $sent;
		}

		$messenger->save_queue();

		return $sent;
	}

	/**
	 * Sends the request as a private message from the configured account.
	 *
	 * @param array $request
	 * @param array $attachment_data
	 * @return string|null Language key of the problem found, null when the message was sent
	 */
	protected function send_pm(array $request, array $attachment_data = array())
	{
		if (empty($this->config['allow_privmsg']))
		{
			return 'BRYXFR_CONTACTADMIN_PROBLEM_PM_OFF';
		}

		$sender = $this->sender_account();
		if ($sender === null)
		{
			return 'BRYXFR_CONTACTADMIN_PROBLEM_SENDER';
		}

		$address_list = array();
		foreach ($this->recipient_users() as $recipient)
		{
			$address_list[(int) $recipient['user_id']] = 'to';
		}

		if (!$address_list)
		{
			return 'BRYXFR_CONTACTADMIN_PROBLEM_RECIPIENT';
		}

		if (!function_exists('submit_pm'))
		{
			include($this->root_path . 'includes/functions_privmsgs.' . $this->php_ext);
		}

		$text = $this->post_text($request);
		$pm_data = array(
			'from_user_id'		=> (int) $sender['user_id'],
			'from_user_ip'		=> $request['sender_ip'],
			'from_username'		=> $sender['username'],
			'icon_id'			=> 0,
			'enable_sig'		=> false,
			'enable_bbcode'		=> true,
			'enable_smilies'	=> false,
			'enable_urls'		=> true,
			'bbcode_bitfield'	=> $text['bitfield'],
			'bbcode_uid'		=> $text['uid'],
			'message'			=> $text['text'],
			'address_list'		=> array('u' => $address_list),
			'attachment_data'	=> $attachment_data,
			'filename_data'		=> array(),
		);

		$this->run_as($sender, function () use ($request, &$pm_data) {
			submit_pm('post', $this->title($request), $pm_data, false);
		});

		return null;
	}

	/**
	 * Posts the request as a new topic of the configured forum, from the configured account.
	 *
	 * @param array $request
	 * @param array $attachment_data
	 * @return string|null Language key of the problem found, null when the topic was posted
	 */
	protected function post_topic(array $request, array $attachment_data = array())
	{
		$sender = $this->sender_account();
		if ($sender === null)
		{
			return 'BRYXFR_CONTACTADMIN_PROBLEM_SENDER';
		}

		$sql = 'SELECT forum_id, forum_name
			FROM ' . FORUMS_TABLE . '
			WHERE forum_id = ' . (int) $this->config[self::CONFIG_PREFIX . 'forum_id'] . '
				AND forum_type = ' . FORUM_POST;
		$result = $this->db->sql_query($sql);
		$forum = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$forum)
		{
			return 'BRYXFR_CONTACTADMIN_PROBLEM_FORUM';
		}

		if (!function_exists('submit_post'))
		{
			include($this->root_path . 'includes/functions_posting.' . $this->php_ext);
		}

		$text = $this->post_text($request);
		$title = $this->title($request);
		$poll = array();
		$data = array(
			'forum_id'				=> (int) $forum['forum_id'],
			'forum_name'			=> $forum['forum_name'],
			'topic_id'				=> 0,
			'topic_title'			=> $title,
			'icon_id'				=> 0,
			'poster_ip'				=> $request['sender_ip'],
			'enable_sig'			=> false,
			'enable_bbcode'			=> true,
			'enable_smilies'		=> false,
			'enable_urls'			=> true,
			'enable_indexing'		=> true,
			'bbcode_bitfield'		=> $text['bitfield'],
			'bbcode_uid'			=> $text['uid'],
			'message'				=> $text['text'],
			'message_md5'			=> md5($text['text']),
			'post_edit_locked'		=> 0,
			'notify'				=> false,
			'notify_set'			=> false,
			'post_time'				=> 0,
			'force_approved_state'	=> ITEM_APPROVED,
			'force_visibility'		=> ITEM_APPROVED,
			'attachment_data'		=> $attachment_data,
			'filename_data'			=> array(),
		);

		$this->run_as($sender, function () use ($title, $sender, &$poll, &$data) {
			submit_post('post', $title, $sender['username'], POST_NORMAL, $poll, $data);
		});

		$this->topic_id = (int) $data['topic_id'];

		return null;
	}

	/**
	 * Text of a private message or a post: the sender, the reason and the message.
	 *
	 * @param array $request
	 * @return array text, uid and bitfield, ready to be stored
	 */
	protected function post_text(array $request)
	{
		$this->language->add_lang('common', 'bryxfr/contactadmin');

		$sender = $request['sender_name'] . ($request['sender_email'] !== '' ? ' (' . $request['sender_email'] . ')' : '');
		if ((int) $request['user_id'] !== ANONYMOUS)
		{
			$sender = '[url=' . generate_board_url() . '/memberlist.' . $this->php_ext . '?mode=viewprofile&amp;u=' . (int) $request['user_id'] . ']' . $sender . '[/url]';
		}

		$lines = array('[b]' . $this->language->lang('BRYXFR_CONTACTADMIN_FROM') . $this->language->lang('COLON') . '[/b] ' . $sender);
		if ($request['reason'] !== '')
		{
			$lines[] = '[b]' . $this->language->lang('BRYXFR_CONTACTADMIN_REASON') . $this->language->lang('COLON') . '[/b] ' . $request['reason'];
		}
		$lines[] = '[b]' . $this->language->lang('IP') . $this->language->lang('COLON') . '[/b] ' . $request['sender_ip'];

		$text = implode("\n", $lines) . "\n\n[quote]" . $request['message'] . '[/quote]';
		$uid = $bitfield = '';
		$flags = 0;

		generate_text_for_storage($text, $uid, $bitfield, $flags, true, true, false, false, false, true, true);

		return array(
			'text'		=> $text,
			'uid'		=> $uid,
			'bitfield'	=> $bitfield,
		);
	}

	/**
	 * Title of a private message or a topic.
	 *
	 * @param array $request
	 * @return string
	 */
	protected function title(array $request)
	{
		$title = ($request['reason'] !== '') ? '[' . $request['reason'] . '] ' . $request['subject'] : $request['subject'];

		return truncate_string($title, 120, 255, false, '…');
	}

	/**
	 * Account that sends private messages and posts topics.
	 *
	 * @return array|null User row
	 */
	protected function sender_account()
	{
		$user_id = (int) $this->config[self::CONFIG_PREFIX . 'bot_id'];

		if ($user_id <= 0 || $user_id == ANONYMOUS)
		{
			return null;
		}

		$sql = 'SELECT *
			FROM ' . USERS_TABLE . '
			WHERE user_id = ' . (int) $user_id . '
				AND ' . $this->db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER));
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: null;
	}

	/**
	 * Active members who receive the requests: administrators or founders.
	 *
	 * @return array User rows (user_id, username, user_email, user_lang)
	 */
	protected function recipient_users()
	{
		if ((string) $this->config[self::CONFIG_PREFIX . 'recipients'] === 'founders')
		{
			$where = 'user_type = ' . USER_FOUNDER;
		}
		else
		{
			$admins = $this->auth->acl_get_list(false, 'a_', false);
			$user_ids = isset($admins[0]['a_']) ? $admins[0]['a_'] : array();

			if (!$user_ids)
			{
				return array();
			}

			$where = $this->db->sql_in_set('user_id', array_map('intval', $user_ids)) . '
				AND ' . $this->db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER));
		}

		$sql = 'SELECT user_id, username, user_email, user_lang
			FROM ' . USERS_TABLE . '
			WHERE ' . $where . "
				AND user_email <> ''";
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Runs a task as another account: phpBB posts and private messages take their author from the current user.
	 *
	 * @param array		$account	User row
	 * @param callable	$task
	 * @return void
	 */
	protected function run_as(array $account, callable $task)
	{
		$original = $this->user->data;
		$this->user->data = array_merge($original, $account);
		$this->auth->acl($this->user->data);

		try
		{
			$task();
		}
		finally
		{
			$this->user->data = $original;
			$this->auth->acl($original);
		}
	}

	/**
	 * Tells the administrators, at most once an hour, that the configured method could not be used.
	 *
	 * @param string $method
	 * @param string $problem Language key
	 * @return void
	 */
	protected function alert($method, $problem)
	{
		$now = time();

		if ($now - (int) $this->config[self::CONFIG_PREFIX . 'alert_last'] < self::ALERT_INTERVAL)
		{
			return;
		}

		$this->config->set(self::CONFIG_PREFIX . 'alert_last', $now, false);
		$this->language->add_lang('common', 'bryxfr/contactadmin');
		$this->log->add('critical', (int) $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_CONTACTADMIN_MISCONFIGURED', $now, array($this->language->lang('BRYXFR_CONTACTADMIN_METHOD_' . strtoupper($method)), $this->language->lang($problem)));
	}
}
