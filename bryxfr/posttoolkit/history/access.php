<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\history;

use bryxfr\posttoolkit\members;

/**
 * Who may read the earlier versions of a post, and who may restore them.
 *
 * Only registered members ever may: guests and bots never do, so that they get neither a text its author removed nor
 * the hidden content of an earlier version.
 */
class access
{
	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\content_visibility */
	protected $content_visibility;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\content_visibility	$content_visibility
	 * @param \phpbb\user				$user
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\content_visibility $content_visibility, \phpbb\user $user)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->content_visibility = $content_visibility;
		$this->user = $user;
	}

	/**
	 * Whether the current user may read the history of a post they can see: moderators who can edit the posts of the
	 * forum, and the author when the settings allow it.
	 *
	 * @param int $forum_id
	 * @param int $poster_id
	 * @return bool
	 */
	public function can_read($forum_id, $poster_id)
	{
		return $this->can_moderate($forum_id)
			|| ($this->enabled() && $this->config['bryxfr_posttoolkit_history_author'] && (int) $poster_id === (int) $this->user->data['user_id']);
	}

	/**
	 * Whether the current user sees a post in its topic, by the rules of phpBB. The password of the forum is left to
	 * the page.
	 *
	 * @param array $post Post row, with topic_visibility and topic_poster
	 * @return bool
	 */
	public function can_see(array $post)
	{
		$forum_id = (int) $post['forum_id'];

		return $this->auth->acl_get('f_read', $forum_id)
			&& $this->content_visibility->is_visible('topic', $forum_id, $post)
			&& $this->content_visibility->is_visible('post', $forum_id, $post);
	}

	/**
	 * Whether the current user may restore a version: moderators who can edit the post, and lock it if it is locked,
	 * in their own session (never while testing the permissions of another member).
	 *
	 * @param array $post Post row
	 * @return bool
	 */
	public function can_restore(array $post)
	{
		return $this->can_moderate($post['forum_id']) && empty($this->user->data['user_perm_from'])
			&& (!$post['post_edit_locked'] || $this->auth->acl_get('m_lock', (int) $post['forum_id']));
	}

	/**
	 * Whether the current user can edit every post of a forum.
	 *
	 * @param int $forum_id
	 * @return bool
	 */
	protected function can_moderate($forum_id)
	{
		return $this->enabled() && $this->auth->acl_get('m_edit', (int) $forum_id);
	}

	/**
	 * Whether the history is on and the current user is a member.
	 *
	 * @return bool
	 */
	protected function enabled()
	{
		return $this->config['bryxfr_posttoolkit_history_enabled'] && members::is_member($this->user);
	}
}
