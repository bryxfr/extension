<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\notification\type;

/**
 * A member was mentioned in a post. Built on the post notification of phpBB for its texts, links and e-mail.
 */
class mention extends \phpbb\notification\type\post
{
	/** @var string */
	protected $language_key = 'BRYXFR_POSTTOOLKIT_MENTIONS_NOTIFICATION';

	/** @var array */
	public static $notification_option = array(
		'lang'	=> 'NOTIFICATION_TYPE_BRYXFR_POSTTOOLKIT_MENTIONS',
		'group'	=> 'NOTIFICATION_GROUP_POSTING',
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_type()
	{
		return 'bryxfr.posttoolkit.notification.type.mention';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_available()
	{
		return (bool) $this->config['bryxfr_posttoolkit_mentions_enabled'];
	}

	/**
	 * Members chosen by the notifier, who may read the forum and want this notification.
	 *
	 * @param array $post
	 * @param array $options
	 * @return array
	 */
	public function find_users_for_notification($post, $options = array())
	{
		$options = array_merge(array(
			'ignore_users'	=> array(),
		), $options);

		$users = isset($post['bryxfr_posttoolkit_mentions_ids']) ? array_map('intval', (array) $post['bryxfr_posttoolkit_mentions_ids']) : array();
		$users = array_diff($users, array((int) $post['poster_id']));

		if (!$users)
		{
			return array();
		}

		// Members who have the author as foe are never notified.
		$sql = 'SELECT user_id
			FROM ' . ZEBRA_TABLE . '
			WHERE zebra_id = ' . (int) $post['poster_id'] . '
				AND foe = 1
				AND ' . $this->db->sql_in_set('user_id', array_values($users));
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$users = array_diff($users, array((int) $row['user_id']));
		}
		$this->db->sql_freeresult($result);

		if (!$users)
		{
			return array();
		}

		return $this->get_authorised_recipients($users, (int) $post['forum_id'], $options, true);
	}

	/**
	 * On edit, notifies the members newly mentioned and removes the notifications of those no longer mentioned.
	 *
	 * @param array $post
	 * @return bool
	 */
	public function update_notifications($post)
	{
		$old = $this->notification_manager->get_notified_users($this->get_type(), array(
			'item_id'	=> static::get_item_id($post),
		));
		$users = $this->find_users_for_notification($post);

		$add = array_diff_key($users, $old);
		if ($add)
		{
			$this->notification_manager->add_notifications_for_users($this->get_type(), $post, $add);
		}

		$remove = array_keys(array_diff_key($old, $users));
		if ($remove)
		{
			$this->notification_manager->delete_notifications($this->get_type(), static::get_item_id($post), false, $remove);
		}

		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_redirect_url()
	{
		return $this->get_url();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template()
	{
		return '@bryxfr_posttoolkit/mention';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template_variables()
	{
		$user_data = $this->user_loader->get_user($this->get_data('poster_id'));

		return array_merge(parent::get_email_template_variables(), array(
			'AUTHOR_NAME'	=> html_entity_decode($user_data['username'], ENT_COMPAT),
		));
	}
}
