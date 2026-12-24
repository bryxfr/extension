<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant;

/**
 * Account of the assistant on the board: an ordinary member nobody can log in to, whose rank says that it is an AI.
 */
class account
{
	/** Address written with the posts of the assistant, instead of the one of the member whose browser ran the job */
	const IP = '127.0.0.1';

	/** @var settings */
	protected $settings;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language_file_loader */
	protected $language_loader;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var array|null Row of the account, read once per request */
	protected $row;

	/** @var \phpbb\language\language|null Texts in the language of the board */
	protected $language;

	/**
	 * Constructor
	 *
	 * @param settings								$settings
	 * @param \phpbb\auth\auth						$auth
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\language\language_file_loader	$language_loader
	 * @param \phpbb\user							$user
	 * @param string								$root_path
	 * @param string								$php_ext
	 */
	public function __construct(settings $settings, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language_file_loader $language_loader, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->settings = $settings;
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->language_loader = $language_loader;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Id of the account.
	 *
	 * @return int 0 when it does not exist
	 */
	public function id()
	{
		return (int) $this->settings->get('user_id');
	}

	/**
	 * Row of the account in the table of the members.
	 *
	 * @return array Empty when an administrator deleted the account
	 */
	public function row()
	{
		if ($this->row === null)
		{
			$sql = 'SELECT *
				FROM ' . USERS_TABLE . '
				WHERE user_id = ' . (int) $this->id();
			$result = $this->db->sql_query($sql);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			$this->row = $row ? $row : array();
		}

		return $this->row;
	}

	/**
	 * Name of the account, as an administrator may have changed it.
	 *
	 * @return string
	 */
	public function name()
	{
		$row = $this->row();

		return $row ? $row['username'] : '';
	}

	/**
	 * Text of the extension in the language of the board, for what is written in posts and in the administration log.
	 *
	 * @param string $key
	 * @param mixed ...$arguments
	 * @return string
	 */
	public function phrase($key, ...$arguments)
	{
		if ($this->language === null)
		{
			$this->language = new \phpbb\language\language($this->language_loader);
			$this->language->set_default_language($this->config['default_lang']);
			$this->language->set_user_language($this->config['default_lang']);
			$this->language->add_lang('common', 'bryxfr/aiassistant');
		}

		return $this->language->lang($key, ...$arguments);
	}

	/**
	 * Publishes a reply.
	 *
	 * @param array		$topic	Row of the topic, with the settings of its forum
	 * @param string	$text	Text with BBCodes, not escaped
	 * @return int Id of the post
	 */
	public function reply(array $topic, $text)
	{
		return $this->submit('reply', $topic, 'Re: ' . $topic['topic_title'], $text, true);
	}

	/**
	 * Publishes a topic, or puts it in the moderation queue.
	 *
	 * @param array		$forum		Row of the forum
	 * @param string	$title		Not escaped
	 * @param string	$text		Text with BBCodes, not escaped
	 * @param bool		$approved	Whether it is published at once
	 * @return int Id of the post
	 */
	public function publish(array $forum, $title, $text, $approved)
	{
		return $this->submit('post', $forum, utf8_encode_ucr(utf8_htmlspecialchars($title)), $text, $approved);
	}

	/**
	 * Submits a post under the name of the assistant.
	 *
	 * @param string	$mode		post or reply
	 * @param array		$place		Row of the forum, and of the topic for a reply
	 * @param string	$subject	Escaped, as phpBB keeps it
	 * @param string	$text
	 * @param bool		$approved
	 * @return int Id of the post
	 */
	protected function submit($mode, array $place, $subject, $text, $approved)
	{
		if (!$this->row())
		{
			throw new \RuntimeException($this->phrase('BRYXFR_AIASSISTANT_NO_ACCOUNT'));
		}

		$this->load_functions();

		$current = array($this->user->data, $this->user->ip);
		$this->user->data = array_merge($this->user->data, $this->row(), array('is_registered' => true, 'is_bot' => false));
		$this->user->ip = self::IP;
		$this->auth->acl($this->user->data);

		try
		{
			$message = $this->parse($text);
			$data = array(
				'forum_id'				=> (int) $place['forum_id'],
				'forum_name'			=> $place['forum_name'],
				'topic_id'				=> $mode === 'reply' ? (int) $place['topic_id'] : 0,
				'topic_title'			=> $mode === 'reply' ? $place['topic_title'] : $subject,
				'icon_id'				=> 0,
				'enable_bbcode'			=> true,
				'enable_smilies'		=> false,
				'enable_urls'			=> false,
				'enable_sig'			=> (bool) $this->config['allow_sig'],
				'message'				=> $message->message,
				'message_md5'			=> md5($message->message),
				'bbcode_bitfield'		=> $message->bbcode_bitfield,
				'bbcode_uid'			=> $message->bbcode_uid,
				'post_edit_locked'		=> 0,
				'notify_set'			=> 0,
				'notify'				=> false,
				'enable_indexing'		=> (bool) $place['enable_indexing'],
				'force_visibility'		=> $approved ? ITEM_APPROVED : ITEM_UNAPPROVED,
			);
			$poll = array();

			submit_post($mode, truncate_string($subject, 255, 255, false), $this->name(), POST_NORMAL, $poll, $data);
		}
		finally
		{
			list($this->user->data, $this->user->ip) = $current;

			// The command line has no user.
			if (isset($this->user->data['user_permissions']))
			{
				$this->auth->acl($this->user->data);
			}
		}

		return (int) $data['post_id'];
	}

	/**
	 * Parses a text like the one of any member. A text phpBB refuses is published without its BBCodes.
	 *
	 * @param string $text
	 * @return \parse_message
	 * @throws \RuntimeException When phpBB refuses the plain text too
	 */
	protected function parse($text)
	{
		// The limits of the board are for the members: a short answer is an answer.
		$limits = array();

		foreach (array('min_post_chars' => 1, 'max_post_chars' => 0, 'max_post_urls' => 0) as $name => $value)
		{
			$limits[$name] = $this->config[$name];
			$this->config[$name] = $value;
		}

		try
		{
			return $this->parse_text($text);
		}
		finally
		{
			foreach ($limits as $name => $value)
			{
				$this->config[$name] = $value;
			}
		}
	}

	/**
	 * Parses a text with its BBCodes, then without them when phpBB refuses it.
	 *
	 * @param string $text
	 * @return \parse_message
	 * @throws \RuntimeException When phpBB refuses the plain text too
	 */
	protected function parse_text($text)
	{
		$message = $this->read_text($text, true);

		if ($message->warn_msg)
		{
			// phpBB refuses a BBCode that is turned off even when it is only shown in a [code]
			$message = $this->read_text(content\formatter::break_codes($text), true);
		}

		if ($message->warn_msg)
		{
			$message = $this->read_text(content\formatter::strip($text), false);
		}

		if ($message->warn_msg)
		{
			throw new \RuntimeException(strip_tags(implode(' ', $message->warn_msg)));
		}

		return $message;
	}

	/**
	 * Parses a text once.
	 *
	 * @param string	$text
	 * @param bool		$with_bbcodes
	 * @return \parse_message Its warn_msg says why the text is refused
	 */
	protected function read_text($text, $with_bbcodes)
	{
		$message = new \parse_message(utf8_htmlspecialchars($text));

		// The images are allowed for the codes that show their BBCode: the assistant publishes none
		$message->parse($with_bbcodes, false, false, $with_bbcodes, $with_bbcodes, true, true);

		if (preg_match('/<(?:IMG|FLASH)\b/', $message->message))
		{
			$message->warn_msg[] = '[img]';
		}

		return $message;
	}

	/**
	 * Loads the functions of phpBB that publish posts, which the pages of the extensions do not have.
	 *
	 * @return void
	 */
	protected function load_functions()
	{
		if (!function_exists('truncate_string'))
		{
			include($this->root_path . 'includes/functions_content.' . $this->php_ext);
		}

		if (!function_exists('submit_post'))
		{
			include($this->root_path . 'includes/functions_posting.' . $this->php_ext);
		}

		if (!class_exists('parse_message'))
		{
			include($this->root_path . 'includes/message_parser.' . $this->php_ext);
		}
	}
}
