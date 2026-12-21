<?php
/**
 *
 * Edit History. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\edithistory\controller;

use bryxfr\edithistory\diff;
use bryxfr\edithistory\versions;

/**
 * History page of a post and restoration of an earlier version.
 */
class main
{
	/** Name of the form key of the restoration. */
	public const FORM_KEY = 'bryxfr_edithistory_restore';

	/** @var versions */
	protected $versions;

	/** @var diff */
	protected $diff;

	/** @var \phpbb\auth\auth */
	protected $auth;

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

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param versions							$versions
	 * @param diff								$diff
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(versions $versions, diff $diff, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->versions = $versions;
		$this->diff = $diff;
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->helper = $helper;
		$this->language = $language;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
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
		if (!is_array($post))
		{
			return $post;
		}

		$can_restore = $this->can_restore($post);
		$entries = array_merge(array($this->current_entry($post)), $this->versions->for_post($post_id));
		$users = $this->usernames($entries);

		foreach ($entries as $index => $entry)
		{
			$is_current = ($index === 0);
			$newer = $is_current ? null : $entries[$index - 1];

			$this->template->assign_block_vars('bryxfr_edithistory', array(
				'S_CURRENT'		=> $is_current,
				'SUBJECT'		=> $entry['post_subject'],
				'TEXT'			=> generate_text_for_display($entry['post_text'], $entry['bbcode_uid'], $entry['bbcode_bitfield'], (int) $entry['text_options']),
				'DIFF'			=> $is_current ? '' : $this->diff->render($this->source($entry), $this->source($newer)),
				'SUBJECT_DIFF'	=> (!$is_current && $entry['post_subject'] !== $newer['post_subject']) ? $this->diff->render(htmlspecialchars_decode($entry['post_subject'], ENT_COMPAT), htmlspecialchars_decode($newer['post_subject'], ENT_COMPAT)) : '',
				'TIME'			=> $this->user->format_date((int) $entry['version_time']),
				'AUTHOR'		=> $this->username($users, (int) $entry['version_user_id']),
				'REASON'		=> $entry['version_reason'],
				'REPLACED'		=> $is_current ? '' : $this->language->lang('BRYXFR_EDITHISTORY_REPLACED', $this->user->format_date((int) $entry['replaced_time']), $this->username($users, (int) $entry['replaced_user_id'])),
				'VERSION_ID'	=> $is_current ? 0 : (int) $entry['version_id'],
				'S_RESTORE'		=> !$is_current && $can_restore,
			));
		}

		add_form_key(self::FORM_KEY);

		$topic_url = append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 'p=' . (int) $post_id) . '#p' . (int) $post_id;
		$this->template->assign_vars(array(
			'BRYXFR_EDITHISTORY_TITLE'		=> $this->language->lang('BRYXFR_EDITHISTORY_TITLE', $post['post_subject']),
			'U_BRYXFR_EDITHISTORY_POST'		=> $topic_url,
			'U_BRYXFR_EDITHISTORY_RESTORE'	=> $this->helper->route('bryxfr_edithistory_restore', array('post_id' => (int) $post_id)),
			'BRYXFR_EDITHISTORY_CHECKSUM'	=> $this->checksum($post),
		));

		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $post['forum_name'],
			'U_VIEW_FORUM'	=> append_sid($this->root_path . 'viewforum.' . $this->php_ext, 'f=' . (int) $post['forum_id']),
		));

		$response = $this->helper->render('@bryxfr_edithistory/edithistory_body.html', $this->language->lang('BRYXFR_EDITHISTORY'));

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
		if (!is_array($post))
		{
			return $post;
		}

		if (!$this->can_restore($post))
		{
			return $this->helper->message('NOT_AUTHORISED', array(), 'INFORMATION', 403);
		}

		$back = $this->helper->route('bryxfr_edithistory_view', array('post_id' => (int) $post_id));

		if (!check_form_key(self::FORM_KEY))
		{
			return $this->helper->message($this->language->lang('FORM_INVALID') . '<br /><br />' . $this->language->lang('BRYXFR_EDITHISTORY_BACK', '<a href="' . $back . '">', '</a>'));
		}

		if (!hash_equals($this->checksum($post), $this->request->variable('checksum', '')))
		{
			return $this->helper->message($this->language->lang('BRYXFR_EDITHISTORY_CONFLICT') . '<br /><br />' . $this->language->lang('BRYXFR_EDITHISTORY_BACK', '<a href="' . $back . '">', '</a>'));
		}

		$version_id = $this->request->variable('version_id', 0);
		$version = null;
		foreach ($this->versions->for_post($post_id) as $row)
		{
			if ((int) $row['version_id'] === $version_id)
			{
				$version = $row;
			}
		}

		if ($version === null)
		{
			return $this->helper->message('BRYXFR_EDITHISTORY_NO_VERSION', array(), 'INFORMATION', 404);
		}

		$post_url = append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 'p=' . (int) $post_id) . '#p' . (int) $post_id;

		// The version is already the current one (restored twice, or edited back): no new edit.
		if (!versions::changed($post, array(
			'post_subject'		=> $version['post_subject'],
			'post_text'			=> $version['post_text'],
			'enable_bbcode'		=> ((int) $version['text_options'] & OPTION_FLAG_BBCODE) ? 1 : 0,
			'enable_smilies'	=> ((int) $version['text_options'] & OPTION_FLAG_SMILIES) ? 1 : 0,
			'enable_magic_url'	=> ((int) $version['text_options'] & OPTION_FLAG_LINKS) ? 1 : 0,
		)))
		{
			redirect($post_url);
		}

		$this->submit_version($post, $version);

		meta_refresh(3, $post_url);

		return $this->helper->message($this->language->lang('BRYXFR_EDITHISTORY_RESTORED') . '<br /><br />' . $this->language->lang('BRYXFR_EDITHISTORY_BACK_POST', '<a href="' . $post_url . '">', '</a>'));
	}

	/**
	 * Whether the user may restore a version: moderators who can edit the post, and lock it if it is locked,
	 * in their own session (never while testing the permissions of another member).
	 *
	 * @param array $post
	 * @return bool
	 */
	protected function can_restore(array $post)
	{
		$forum_id = (int) $post['forum_id'];

		return versions::moderator($this->auth, $this->user, $forum_id) && empty($this->user->data['user_perm_from'])
			&& (!$post['post_edit_locked'] || $this->auth->acl_get('m_lock', $forum_id));
	}

	/**
	 * Post with its topic and forum, when the user may read its history.
	 *
	 * @param int $post_id
	 * @return array|\Symfony\Component\HttpFoundation\Response Post row, or the answer to send
	 */
	protected function load_post($post_id)
	{
		$this->language->add_lang('common', 'bryxfr/edithistory');

		$sql = 'SELECT p.*, t.topic_title, t.topic_first_post_id, t.topic_last_post_id, t.topic_posts_approved, t.topic_posts_unapproved,
				t.topic_posts_softdeleted, t.topic_visibility, t.topic_status, t.topic_type, t.topic_time_limit, t.topic_attachment,
				f.forum_name, f.forum_password, u.username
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
			return $this->helper->message('BRYXFR_EDITHISTORY_NO_POST', array(), 'INFORMATION', 404);
		}

		$forum_id = (int) $post['forum_id'];
		$visible = (int) $post['post_visibility'] === ITEM_APPROVED || $this->auth->acl_get('m_approve', $forum_id)
			|| $this->own_unapproved($post);

		if (!$this->auth->acl_get('f_read', $forum_id) || !$visible || !$this->forum_password_given($post)
			|| !versions::can_read($this->auth, $this->config, $this->user, $forum_id, (int) $post['poster_id']))
		{
			if ($this->user->data['user_id'] == ANONYMOUS)
			{
				login_box('', $this->language->lang('BRYXFR_EDITHISTORY_LOGIN'));
			}

			return $this->helper->message('NOT_AUTHORISED', array(), 'INFORMATION', 403);
		}

		return $post;
	}

	/**
	 * Unapproved post of the reader, which phpBB shows to its author when the board allows it.
	 *
	 * @param array $post
	 * @return bool
	 */
	protected function own_unapproved(array $post)
	{
		return !empty($this->config['display_unapproved_posts']) && versions::member($this->user)
			&& (int) $post['poster_id'] === (int) $this->user->data['user_id']
			&& in_array((int) $post['post_visibility'], array(ITEM_UNAPPROVED, ITEM_REAPPROVE), true);
	}

	/**
	 * Whether the password of a protected forum was given in this session.
	 *
	 * @param array $post
	 * @return bool
	 */
	protected function forum_password_given(array $post)
	{
		if ($post['forum_password'] === '')
		{
			return true;
		}

		$sql = 'SELECT forum_id
			FROM ' . FORUMS_ACCESS_TABLE . '
			WHERE forum_id = ' . (int) $post['forum_id'] . '
				AND user_id = ' . (int) $this->user->data['user_id'] . "
				AND session_id = '" . $this->db->sql_escape($this->user->session_id) . "'";
		$result = $this->db->sql_query($sql);
		$given = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $given;
	}

	/**
	 * Current version of a post in the shape of a kept version.
	 *
	 * @param array $post
	 * @return array
	 */
	protected function current_entry(array $post)
	{
		$edited = (int) $post['post_edit_time'] > 0;

		return array(
			'post_subject'		=> $post['post_subject'],
			'post_text'			=> $post['post_text'],
			'bbcode_uid'		=> $post['bbcode_uid'],
			'bbcode_bitfield'	=> $post['bbcode_bitfield'],
			'text_options'		=> versions::text_options($post),
			'version_time'		=> $edited ? $post['post_edit_time'] : $post['post_time'],
			'version_user_id'	=> ($edited && $post['post_edit_user']) ? $post['post_edit_user'] : $post['poster_id'],
			'version_reason'	=> $edited ? $post['post_edit_reason'] : '',
		);
	}

	/**
	 * BBCode source of a version, as written by its author (not escaped).
	 *
	 * @param array $entry
	 * @return string
	 */
	protected function source(array $entry)
	{
		$text = generate_text_for_edit($entry['post_text'], $entry['bbcode_uid'], (int) $entry['text_options']);

		return htmlspecialchars_decode($text['text'], ENT_COMPAT);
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
	 * Names and colours of the members named in the history.
	 *
	 * @param array $entries
	 * @return array User id => row
	 */
	protected function usernames(array $entries)
	{
		$user_ids = array();
		foreach ($entries as $entry)
		{
			$user_ids[] = (int) $entry['version_user_id'];
			$user_ids[] = (int) ($entry['replaced_user_id'] ?? 0);
		}

		$user_ids = array_filter(array_unique($user_ids));
		if (!$user_ids)
		{
			return array();
		}

		$sql = 'SELECT user_id, username, user_colour
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
		$result = $this->db->sql_query($sql);

		$users = array();
		while ($row = $this->db->sql_fetchrow($result))
		{
			$users[(int) $row['user_id']] = $row;
		}
		$this->db->sql_freeresult($result);

		return $users;
	}

	/**
	 * Linked name of a member.
	 *
	 * @param array	$users
	 * @param int	$user_id
	 * @return string
	 */
	protected function username(array $users, $user_id)
	{
		if (!isset($users[$user_id]))
		{
			return $this->language->lang('GUEST');
		}

		return get_username_string('full', $user_id, $users[$user_id]['username'], $users[$user_id]['user_colour']);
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

		$options = (int) $version['text_options'];
		$poll = array();
		$data = array(
			'forum_id'					=> (int) $post['forum_id'],
			'forum_name'				=> $post['forum_name'],
			'topic_id'					=> (int) $post['topic_id'],
			'topic_title'				=> ((int) $post['topic_first_post_id'] === (int) $post['post_id']) ? $version['post_subject'] : $post['topic_title'],
			'topic_first_post_id'		=> (int) $post['topic_first_post_id'],
			'topic_last_post_id'		=> (int) $post['topic_last_post_id'],
			'topic_posts_approved'		=> (int) $post['topic_posts_approved'],
			'topic_posts_unapproved'	=> (int) $post['topic_posts_unapproved'],
			'topic_posts_softdeleted'	=> (int) $post['topic_posts_softdeleted'],
			'topic_visibility'			=> (int) $post['topic_visibility'],
			'topic_status'				=> (int) $post['topic_status'],
			'topic_time_limit'			=> (int) $post['topic_time_limit'],
			'topic_attachment'			=> (int) $post['topic_attachment'],
			'post_id'					=> (int) $post['post_id'],
			'poster_id'					=> (int) $post['poster_id'],
			'post_visibility'			=> (int) $post['post_visibility'],
			'icon_id'					=> (int) $post['icon_id'],
			'enable_sig'				=> (bool) $post['enable_sig'],
			'enable_bbcode'				=> (bool) ($options & OPTION_FLAG_BBCODE),
			'enable_smilies'			=> (bool) ($options & OPTION_FLAG_SMILIES),
			'enable_urls'				=> (bool) ($options & OPTION_FLAG_LINKS),
			'enable_indexing'			=> true,
			'message'					=> $version['post_text'],
			'message_md5'				=> md5($version['post_text']),
			'bbcode_uid'				=> $version['bbcode_uid'],
			'bbcode_bitfield'			=> $version['bbcode_bitfield'],
			'post_edit_locked'			=> (int) $post['post_edit_locked'],
			'post_edit_reason'			=> $this->language->lang('BRYXFR_EDITHISTORY_RESTORE_REASON', $this->user->format_date((int) $version['version_time'], 'Y-m-d H:i')),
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

		submit_post('edit', $version['post_subject'], $username, (int) $post['topic_type'], $poll, $data);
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
