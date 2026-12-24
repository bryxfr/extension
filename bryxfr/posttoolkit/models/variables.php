<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\models;

/**
 * Variables of the templates and their values, from what the member is writing: forum, topic, post or recipient.
 */
class variables
{
	/** @var array Variables of the templates, with their key in the context */
	const NAMES = array(
		'{RECIPIENT_USERNAME}'	=> 'recipient',
		'{POSTER_USERNAME}'		=> 'username',
		'{USERNAME}'			=> 'username',
		'{BOARD_NAME}'			=> 'sitename',
		'{SITE_NAME}'			=> 'sitename',
		'{BOARD_URL}'			=> 'board_url',
		'{FORUM_NAME}'			=> 'forum_name',
		'{FORUM_URL}'			=> 'forum_url',
		'{FORUM_LINK}'			=> 'forum_link',
		'{TOPIC_TITLE}'			=> 'topic_title',
		'{TOPIC_URL}'			=> 'topic_url',
		'{TOPIC_LINK}'			=> 'topic_link',
		'{POST_URL}'			=> 'post_url',
		'{POST_LINK}'			=> 'post_link',
		'{CURRENT_DATE}'		=> 'date',
		'{DATE}'				=> 'date',
		'{CURRENT_TIME}'		=> 'time',
		'{TIME}'				=> 'time',
	);

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\user						$user
	 * @param string							$php_ext
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\user $user, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->language = $language;
		$this->user = $user;
		$this->php_ext = $php_ext;
	}

	/**
	 * Values of the variables. What the member may not read, or what does not apply, stays empty.
	 * Names and titles are kept as phpBB stores them, with their HTML entities.
	 *
	 * @param int $forum_id		0 in private messages
	 * @param int $topic_id
	 * @param int $post_id		Post replied to or quoted
	 * @param int $user_id		Recipient of a private message
	 * @return array Variable => value
	 */
	public function values($forum_id, $topic_id, $post_id, $user_id)
	{
		$board_url = generate_board_url();
		$now = time();

		$context = array(
			'recipient'		=> '',
			'username'		=> $this->user->data['username'],
			'sitename'		=> $this->config['sitename'],
			'board_url'		=> $board_url . '/',
			'forum_name'	=> '',
			'forum_url'		=> '',
			'topic_title'	=> '',
			'topic_url'		=> '',
			'post_url'		=> '',
			'date'			=> $this->user->format_date($now, $this->language->lang('BRYXFR_POSTTOOLKIT_MODELS_DATE_FORMAT')),
			'time'			=> $this->user->format_date($now, 'H:i'),
		);

		if ($forum_id)
		{
			$this->forum($context, $forum_id, $topic_id, $post_id, $board_url);
		}
		else if ($user_id)
		{
			$context['recipient'] = $this->username($user_id);
		}

		// Names and titles are the words of other members: what they contain does not become a BBCode of the message
		foreach (array('recipient', 'username', 'forum_name', 'topic_title') as $name)
		{
			$context[$name] = self::plain($context[$name]);
		}

		$context['forum_link'] = self::link($context['forum_url'], $context['forum_name']);
		$context['topic_link'] = self::link($context['topic_url'], $context['topic_title']);
		$context['post_link'] = self::link($context['post_url'], $context['topic_title'] !== '' ? $context['topic_title'] : $context['post_url']);

		$values = array();
		foreach (self::NAMES as $variable => $key)
		{
			$values[$variable] = (string) $context[$key];
		}

		return $values;
	}

	/**
	 * Example values of the variables, for the preview in the ACP.
	 *
	 * @return array Variable => value
	 */
	public function samples()
	{
		$url = 'https://example.com';
		$now = time();

		$context = array(
			'recipient'		=> $this->language->lang('BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_RECIPIENT'),
			'username'		=> $this->user->data['username'],
			'sitename'		=> $this->config['sitename'],
			'board_url'		=> $url . '/',
			'forum_name'	=> $this->language->lang('FORUM'),
			'forum_url'		=> $url . '/forum',
			'forum_link'	=> self::link($url . '/forum', $this->language->lang('FORUM')),
			'topic_title'	=> $this->language->lang('TOPIC'),
			'topic_url'		=> $url . '/topic',
			'topic_link'	=> self::link($url . '/topic', $this->language->lang('TOPIC')),
			'post_url'		=> $url . '/post',
			'post_link'		=> self::link($url . '/post', $this->language->lang('POST')),
			'date'			=> $this->user->format_date($now, $this->language->lang('BRYXFR_POSTTOOLKIT_MODELS_DATE_FORMAT')),
			'time'			=> $this->user->format_date($now, 'H:i'),
		);

		$values = array();
		foreach (self::NAMES as $variable => $key)
		{
			$values[$variable] = $context[$key];
		}

		return $values;
	}

	/**
	 * Forum, topic and post the member may read.
	 *
	 * @param array		$context
	 * @param int		$forum_id
	 * @param int		$topic_id
	 * @param int		$post_id
	 * @param string	$board_url
	 * @return void
	 */
	protected function forum(array &$context, $forum_id, $topic_id, $post_id, $board_url)
	{
		$sql = 'SELECT forum_name, forum_password
			FROM ' . FORUMS_TABLE . '
			WHERE forum_id = ' . (int) $forum_id;
		$result = $this->db->sql_query($sql);
		$forum = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$forum)
		{
			return;
		}

		$context['forum_name'] = $forum['forum_name'];
		$context['forum_url'] = $this->url($board_url, 'viewforum', 'f=' . (int) $forum_id);

		// Password not given yet: nothing about the topics and the posts of the forum
		if ($forum['forum_password'] !== '' && in_array((int) $forum_id, $this->user->get_passworded_forums()))
		{
			return;
		}

		$moderator = $this->auth->acl_get('m_approve', (int) $forum_id);

		if ($post_id)
		{
			$sql = 'SELECT p.topic_id, p.poster_id, p.post_username, p.post_visibility, u.username
				FROM ' . POSTS_TABLE . ' p
				LEFT JOIN ' . USERS_TABLE . ' u
					ON u.user_id = p.poster_id
				WHERE p.post_id = ' . (int) $post_id . '
					AND p.forum_id = ' . (int) $forum_id;
			$result = $this->db->sql_query($sql);
			$post = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			if ($post && ((int) $post['post_visibility'] === ITEM_APPROVED || $moderator))
			{
				$topic_id = (int) $post['topic_id'];
				$context['recipient'] = ((int) $post['poster_id'] === ANONYMOUS || $post['username'] === null) ? $post['post_username'] : $post['username'];
				$context['post_url'] = $this->url($board_url, 'viewtopic', 'p=' . (int) $post_id) . '#p' . (int) $post_id;
			}
		}

		if ($topic_id)
		{
			$sql = 'SELECT topic_title, topic_visibility
				FROM ' . TOPICS_TABLE . '
				WHERE topic_id = ' . (int) $topic_id . '
					AND forum_id = ' . (int) $forum_id;
			$result = $this->db->sql_query($sql);
			$topic = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			if ($topic && ((int) $topic['topic_visibility'] === ITEM_APPROVED || $moderator))
			{
				$context['topic_title'] = censor_text($topic['topic_title']);
				$context['topic_url'] = $this->url($board_url, 'viewtopic', 't=' . (int) $topic_id);
			}
		}
	}

	/**
	 * Name of a member.
	 *
	 * @param int $user_id
	 * @return string
	 */
	protected function username($user_id)
	{
		$sql = 'SELECT username
			FROM ' . USERS_TABLE . '
			WHERE user_id = ' . (int) $user_id . '
				AND user_type <> ' . USER_IGNORE;
		$result = $this->db->sql_query($sql);
		$username = $this->db->sql_fetchfield('username');
		$this->db->sql_freeresult($result);

		return $username === false ? '' : $username;
	}

	/**
	 * Address of a page of the board, without session, rewritten by extensions that change addresses.
	 *
	 * @param string $board_url
	 * @param string $page
	 * @param string $params
	 * @return string
	 */
	protected function url($board_url, $page, $params)
	{
		return append_sid($board_url . '/' . $page . '.' . $this->php_ext, $params, false, '');
	}

	/**
	 * Text that phpBB does not read as a BBCode, nor the editor as a field to fill in: an invisible word joiner follows
	 * the brackets that would open one, as in the fields filled in by the member (tools_models.js). SCEditor drops the zero
	 * width spaces.
	 *
	 * @param string $text
	 * @return string
	 */
	protected static function plain($text)
	{
		return preg_replace('#\[(?=/?[a-z*])|\{(?=\{)#i', "$0\u{2060}", $text);
	}

	/**
	 * BBCode link, empty without address.
	 *
	 * @param string $url
	 * @param string $text
	 * @return string
	 */
	protected static function link($url, $text)
	{
		return $url === '' ? '' : '[url=' . $url . ']' . $text . '[/url]';
	}
}
