<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\controller;

use bryxfr\posttoolkit\history\access;
use bryxfr\posttoolkit\history\diff;
use bryxfr\posttoolkit\history\versions;
use phpbb\exception\http_exception;

/**
 * History page of a post, and restoration of an earlier version.
 */
class history
{
	/** @var string Form key of the restoration */
	const FORM_KEY = 'bryxfr_posttoolkit_history';

	/** @var access */
	protected $access;

	/** @var diff */
	protected $diff;

	/** @var versions */
	protected $versions;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\user_loader */
	protected $user_loader;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param access							$access
	 * @param diff								$diff
	 * @param versions							$versions
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param \phpbb\user_loader				$user_loader
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(access $access, diff $diff, versions $versions, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, \phpbb\user_loader $user_loader, $root_path, $php_ext)
	{
		$this->access = $access;
		$this->diff = $diff;
		$this->versions = $versions;
		$this->config = $config;
		$this->db = $db;
		$this->helper = $helper;
		$this->language = $language;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->user_loader = $user_loader;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * History of a post: current version, then each earlier version with what changed.
	 *
	 * @param int $post_id
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function view($post_id)
	{
		$post = $this->load_post($post_id);
		$can_restore = $this->access->can_restore($post);
		$kept = $this->versions->for_post($post_id);
		$entries = array_merge(array(versions::describe($post, $kept ? $kept[0] : array())), $kept);

		$this->user_loader->load_users(array_merge(array_column($entries, 'version_user_id'), array_column($entries, 'replaced_user_id')));

		foreach ($entries as $index => $entry)
		{
			$this->template->assign_block_vars('bryxfr_posttoolkit_history', array_merge(array(
				'SUBJECT'	=> censor_text($entry['post_subject']),
				'TEXT'		=> generate_text_for_display($entry['post_text'], $entry['bbcode_uid'], $entry['bbcode_bitfield'], (int) $entry['text_options']),
				'TIME'		=> $this->user->format_date((int) $entry['version_time']),
				'AUTHOR'	=> $this->username($entry['version_user_id']),
				'REASON'	=> $entry['version_reason'],
				'S_CURRENT'	=> $index === 0,
				'S_RESTORE'	=> $index > 0 && $can_restore,
			), $index > 0 ? $this->changes($entry, $entries[$index - 1]) : array()));
		}

		add_form_key(self::FORM_KEY);

		$this->template->assign_vars(array(
			'BRYXFR_POSTTOOLKIT_HISTORY_TITLE'		=> $this->language->lang('BRYXFR_POSTTOOLKIT_HISTORY_TITLE', censor_text($post['post_subject'])),
			'BRYXFR_POSTTOOLKIT_HISTORY_CHECKSUM'	=> $this->checksum($post),
			'U_BRYXFR_POSTTOOLKIT_HISTORY_POST'		=> $this->post_url($post_id),
			'U_BRYXFR_POSTTOOLKIT_HISTORY_RESTORE'	=> $this->helper->route('bryxfr_posttoolkit_history_restore', array('post_id' => (int) $post_id)),
		));

		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $post['forum_name'],
			'U_VIEW_FORUM'	=> append_sid($this->root_path . 'viewforum.' . $this->php_ext, 'f=' . (int) $post['forum_id']),
		));

		$response = $this->helper->render('@bryxfr_posttoolkit/history.html', $this->language->lang('BRYXFR_POSTTOOLKIT_HISTORY'));

		// Earlier versions are not for search engines nor for shared caches.
		$response->headers->set('X-Robots-Tag', 'noindex, nofollow');
		$response->headers->set('Cache-Control', 'private, no-store');

		return $response;
	}

	/**
	 * Restores an earlier version as a new edit of the post; the version it replaces is kept like any edit.
	 *
	 * @param int $post_id
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function restore($post_id)
	{
		$post = $this->load_post($post_id);

		if (!$this->access->can_restore($post))
		{
			throw new http_exception(403, 'NOT_AUTHORISED');
		}

		if (!check_form_key(self::FORM_KEY))
		{
			return $this->refuse('FORM_INVALID', $post_id);
		}

		if (!hash_equals($this->checksum($post), $this->request->variable('checksum', '')))
		{
			return $this->refuse('BRYXFR_POSTTOOLKIT_HISTORY_CONFLICT', $post_id);
		}

		$version = $this->versions->get($post_id, $this->request->variable('version_id', 0));

		if ($version === null)
		{
			throw new http_exception(404, 'BRYXFR_POSTTOOLKIT_HISTORY_NO_VERSION');
		}

		$post_url = $this->post_url($post_id);
		$version['post_text'] = $this->renumber($version['post_text'], array_column($this->attachments($post_id), 'real_filename'));

		// The version is already the current one (restored twice, or edited back): no new edit.
		if (!versions::changed($post, array_merge($version, versions::option_columns($version))))
		{
			redirect($post_url);
		}

		$this->submit_version($post, $version);

		meta_refresh(3, $post_url);

		return $this->helper->message($this->language->lang('BRYXFR_POSTTOOLKIT_HISTORY_RESTORED') . '<br /><br />' . $this->language->lang('BRYXFR_POSTTOOLKIT_HISTORY_BACK_POST', '<a href="' . $post_url . '">', '</a>'));
	}

	/**
	 * Post with its topic and forum, when the current user may read its history. Asks guests to log in, and members for
	 * the password of the forum.
	 *
	 * @param int $post_id
	 * @return array Post row
	 * @throws http_exception
	 */
	protected function load_post($post_id)
	{
		$this->language->add_lang('history', 'bryxfr/posttoolkit');

		if (!$this->config['bryxfr_posttoolkit_history_enabled'])
		{
			throw new http_exception(403, 'NOT_AUTHORISED');
		}

		$sql = 'SELECT p.*, t.topic_title, t.topic_poster, t.topic_first_post_id, t.topic_last_post_id, t.topic_posts_approved,
				t.topic_posts_unapproved, t.topic_posts_softdeleted, t.topic_visibility, t.topic_status, t.topic_type,
				t.topic_time_limit, t.topic_attachment, t.poll_title, t.poll_start, t.poll_length, t.poll_max_options,
				t.poll_vote_change, f.forum_name, f.forum_password, f.enable_indexing, u.username
			FROM ' . POSTS_TABLE . ' p
			JOIN ' . TOPICS_TABLE . ' t
				ON t.topic_id = p.topic_id
			JOIN ' . FORUMS_TABLE . ' f
				ON f.forum_id = p.forum_id
			LEFT JOIN ' . USERS_TABLE . ' u
				ON u.user_id = p.poster_id
			WHERE p.post_id = ' . (int) $post_id;
		$result = $this->db->sql_query($sql);
		$post = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$post)
		{
			throw new http_exception(404, 'BRYXFR_POSTTOOLKIT_HISTORY_NO_POST');
		}

		if (!$this->access->can_see($post) || !$this->access->can_read($post['forum_id'], $post['poster_id']))
		{
			if ((int) $this->user->data['user_id'] === ANONYMOUS)
			{
				login_box('', $this->language->lang('BRYXFR_POSTTOOLKIT_HISTORY_LOGIN'));
			}

			throw new http_exception(403, 'NOT_AUTHORISED');
		}

		if ($post['forum_password'] !== '')
		{
			login_forum_box($post);
		}

		return $post;
	}

	/**
	 * What the page shows of an earlier version only: its differences with the version that replaced it.
	 *
	 * @param array $entry
	 * @param array $newer
	 * @return array
	 */
	protected function changes(array $entry, array $newer)
	{
		return array(
			'DIFF'			=> $this->diff->render($this->source($entry), $this->source($newer)),
			'SUBJECT_DIFF'	=> ($entry['post_subject'] !== $newer['post_subject']) ? $this->diff->render($this->subject($entry), $this->subject($newer)) : '',
			'REPLACED'		=> $this->language->lang('BRYXFR_POSTTOOLKIT_HISTORY_REPLACED', $this->user->format_date((int) $entry['replaced_time']), $this->username($entry['replaced_user_id'])),
			'VERSION_ID'	=> (int) $entry['version_id'],
		);
	}

	/**
	 * Subject of a version, as written by its author (not escaped) but for the censored words, with its emojis, which phpBB
	 * saves as entities.
	 *
	 * @param array $entry
	 * @return string
	 */
	protected function subject(array $entry)
	{
		return htmlspecialchars_decode(utf8_decode_ncr(censor_text($entry['post_subject'])), ENT_COMPAT);
	}

	/**
	 * BBCode source of a version, as written by its author (not escaped) but for the censored words.
	 *
	 * @param array $entry
	 * @return string
	 */
	protected function source(array $entry)
	{
		$text = generate_text_for_edit($entry['post_text'], $entry['bbcode_uid'], (int) $entry['text_options']);

		return htmlspecialchars_decode(censor_text($text['text']), ENT_COMPAT);
	}

	/**
	 * Fingerprint of the current version, to notice an edit made while the history page was open.
	 *
	 * @param array $post
	 * @return string
	 */
	protected function checksum(array $post)
	{
		return hash('sha256', $post['post_subject'] . "\0" . $post['post_text']);
	}

	/**
	 * Linked name of a member loaded before, "Guest" for guests and deleted members.
	 *
	 * @param int $user_id
	 * @return string
	 */
	protected function username($user_id)
	{
		return $this->user_loader->get_username((int) $user_id, 'full', $this->language->lang('GUEST'));
	}

	/**
	 * Address of a post in its topic.
	 *
	 * @param int $post_id
	 * @return string
	 */
	protected function post_url($post_id)
	{
		return append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 'p=' . (int) $post_id) . '#p' . (int) $post_id;
	}

	/**
	 * Message of a restoration that must be tried again, with a link back to the history.
	 *
	 * @param string	$message	Language key
	 * @param int		$post_id
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	protected function refuse($message, $post_id)
	{
		$link = '<a href="' . $this->helper->route('bryxfr_posttoolkit_history_view', array('post_id' => (int) $post_id)) . '">';

		return $this->helper->message($this->language->lang($message) . '<br /><br />' . $this->language->lang('BRYXFR_POSTTOOLKIT_HISTORY_BACK', $link, '</a>'));
	}

	/**
	 * Saves a version as a new edit of the post with phpBB's own posting function, so that the search index,
	 * the topic title and the last post data follow.
	 *
	 * @param array $post
	 * @param array $version
	 * @return void
	 */
	protected function submit_version(array $post, array $version)
	{
		if (!function_exists('submit_post'))
		{
			include($this->root_path . 'includes/functions_posting.' . $this->php_ext);
		}

		$options = versions::option_columns($version);
		$first = (int) $post['topic_first_post_id'] === (int) $post['post_id'];

		// A reply without a title that became the first post of a topic
		$subject = ($first && $version['post_subject'] === '') ? $post['topic_title'] : $version['post_subject'];
		$poll = $this->poll($post);
		$data = array(
			'forum_id'					=> (int) $post['forum_id'],
			'forum_name'				=> $post['forum_name'],
			'topic_id'					=> (int) $post['topic_id'],
			'topic_title'				=> $first ? $subject : $post['topic_title'],
			'topic_first_post_id'		=> (int) $post['topic_first_post_id'],
			'topic_last_post_id'		=> (int) $post['topic_last_post_id'],
			'topic_posts_approved'		=> (int) $post['topic_posts_approved'],
			'topic_posts_unapproved'	=> (int) $post['topic_posts_unapproved'],
			'topic_posts_softdeleted'	=> (int) $post['topic_posts_softdeleted'],
			'topic_visibility'			=> (int) $post['topic_visibility'],
			'topic_status'				=> (int) $post['topic_status'],
			'topic_time_limit'			=> (int) $post['topic_time_limit'] / 86400,
			'topic_attachment'			=> (int) $post['topic_attachment'],
			'post_id'					=> (int) $post['post_id'],
			'poster_id'					=> (int) $post['poster_id'],
			'post_visibility'			=> (int) $post['post_visibility'],
			'icon_id'					=> (int) $post['icon_id'],
			'enable_sig'				=> (bool) $post['enable_sig'],
			'enable_bbcode'				=> (bool) $options['enable_bbcode'],
			'enable_smilies'			=> (bool) $options['enable_smilies'],
			'enable_urls'				=> (bool) $options['enable_magic_url'],
			'enable_indexing'			=> (bool) $post['enable_indexing'],
			'message'					=> $version['post_text'],
			'message_md5'				=> md5($version['post_text']),
			'bbcode_uid'				=> $version['bbcode_uid'],
			'bbcode_bitfield'			=> $version['bbcode_bitfield'],
			'post_edit_locked'			=> (int) $post['post_edit_locked'],
			'post_edit_reason'			=> $this->language->lang('BRYXFR_POSTTOOLKIT_HISTORY_RESTORE_REASON', $this->user->format_date((int) $version['version_time'], 'Y-m-d H:i')),
			'post_edit_user'			=> (int) $this->user->data['user_id'],
			'notify'					=> false,
			'notify_set'				=> false,
			'force_approved_state'		=> (int) $post['post_visibility'],
			'force_visibility'			=> (int) $post['post_visibility'],
			'attachment_data'			=> $this->attachments((int) $post['post_id']),
			'filename_data'				=> array(),
		);

		// Name of the author, as posting.php gives it (also used by the moderator log entry).
		$username = ((int) $post['poster_id'] === ANONYMOUS) ? $post['post_username'] : (string) $post['username'];

		submit_post('edit', $subject, $username, (int) $post['topic_type'], $poll, $data);
	}

	/**
	 * Poll of the topic, so that the edit of its first post keeps it.
	 *
	 * @param array $post
	 * @return array
	 */
	protected function poll(array $post)
	{
		if (!$post['poll_start'] || (int) $post['topic_first_post_id'] !== (int) $post['post_id'])
		{
			return array();
		}

		$sql = 'SELECT poll_option_text
			FROM ' . POLL_OPTIONS_TABLE . '
			WHERE topic_id = ' . (int) $post['topic_id'] . '
			ORDER BY poll_option_id';
		$result = $this->db->sql_query($sql);
		$options = array_column($this->db->sql_fetchrowset($result), 'poll_option_text');
		$this->db->sql_freeresult($result);

		return array(
			'poll_title'		=> $post['poll_title'],
			'poll_start'		=> (int) $post['poll_start'],
			'poll_length'		=> (int) $post['poll_length'] / 86400,
			'poll_max_options'	=> (int) $post['poll_max_options'],
			'poll_vote_change'	=> (int) $post['poll_vote_change'],
			'poll_options'		=> $options,
		);
	}

	/**
	 * Text of a version whose attachments placed inline have the numbers that phpBB gives now to the files of the post. A file
	 * deleted since takes a number that no file has.
	 *
	 * @param string	$xml
	 * @param array		$names	Names of the files, in the order of phpBB
	 * @return string
	 */
	protected function renumber($xml, array $names)
	{
		// phpBB writes the & of a name one more time in the text than with the file
		$plain = function ($name) {
			return htmlspecialchars_decode(htmlspecialchars_decode($name, ENT_COMPAT), ENT_COMPAT);
		};
		$names = array_map($plain, $names);

		return preg_replace_callback('#<ATTACHMENT filename="([^"]*)" index="(\d+)"><s>\[attachment=\d+\]</s>#', function ($match) use ($names, $plain) {
			$index = (int) $match[2];
			$name = $plain($match[1]);

			if (!isset($names[$index]) || $names[$index] !== $name)
			{
				$found = array_search($name, $names, true);

				// Without an extension, it is a text that the member wrote between the tags, not the name of a deleted file
				if ($found !== false || preg_match('#\.\w+$#', $name))
				{
					$index = $found === false ? count($names) : $found;
				}
			}

			return '<ATTACHMENT filename="' . $match[1] . '" index="' . $index . '"><s>[attachment=' . $index . ']</s>';
		}, $xml);
	}

	/**
	 * Attachments of a post, so that the edit keeps them.
	 *
	 * @param int $post_id
	 * @return array
	 */
	protected function attachments($post_id)
	{
		$sql = 'SELECT attach_id, is_orphan, attach_comment, real_filename, filesize
			FROM ' . ATTACHMENTS_TABLE . '
			WHERE post_msg_id = ' . (int) $post_id . '
				AND in_message = 0
				AND is_orphan = 0
			ORDER BY attach_id DESC';
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}
}
