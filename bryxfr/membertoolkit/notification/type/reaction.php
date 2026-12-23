<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\notification\type;

use bryxfr\membertoolkit\ext;
use bryxfr\membertoolkit\features;
use bryxfr\membertoolkit\reactions\manager;

/**
 * Tells the author of a post that members reacted to it. One notification per post, renewed on each reaction.
 */
class reaction extends \phpbb\notification\type\base
{
	/** @var \phpbb\user_loader */
	protected $user_loader;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var array Option shown in the UCP notification settings */
	public static $notification_option = array(
		'lang'	=> 'NOTIFICATION_TYPE_BRYXFR_MTK_REACTIONS',
		'group'	=> 'NOTIFICATION_GROUP_POSTING',
	);

	/**
	 * Set the user loader
	 *
	 * @param \phpbb\user_loader $user_loader
	 * @return void
	 */
	public function set_user_loader(\phpbb\user_loader $user_loader)
	{
		$this->user_loader = $user_loader;
	}

	/**
	 * Set the board configuration
	 *
	 * @param \phpbb\config\config $config
	 * @return void
	 */
	public function set_config(\phpbb\config\config $config)
	{
		$this->config = $config;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_type()
	{
		return ext::REACTION_NOTIFICATION;
	}

	/**
	 * Offered to the members only while they can react.
	 *
	 * {@inheritdoc}
	 */
	public function is_available()
	{
		return (bool) $this->config[features::REACTIONS];
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_item_id($data)
	{
		return (int) $data['post_id'];
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_item_parent_id($data)
	{
		return (int) $data['topic_id'];
	}

	/**
	 * Only the author of the post, when another member reacted and the author can still read the forum.
	 *
	 * {@inheritdoc}
	 */
	public function find_users_for_notification($data, $options = array())
	{
		$poster_id = (int) $data['poster_id'];

		if ($poster_id === ANONYMOUS || $poster_id === (int) $data['user_id'])
		{
			return array();
		}

		$recipients = $this->get_authorised_recipients(array($poster_id), (int) $data['forum_id'], $options);

		if (!empty($data['board_only']))
		{
			foreach ($recipients as $user_id => $methods)
			{
				$recipients[$user_id] = array_intersect($methods, array(ext::BOARD_METHOD));
			}
		}

		return array_filter($recipients);
	}

	/**
	 * {@inheritdoc}
	 */
	public function users_to_query()
	{
		return $this->get_data('reactor_ids');
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_avatar()
	{
		return $this->user_loader->get_avatar((int) $this->get_data('user_id'), false, true);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title()
	{
		$names = array();
		foreach ((array) $this->get_data('reactor_ids') as $user_id)
		{
			$names[] = $this->user_loader->get_username((int) $user_id, 'no_profile');
		}

		$type = (string) $this->get_data('reaction_type');
		$emoji = isset(manager::TYPES[$type]) ? manager::TYPES[$type] : '';
		$others = (int) $this->get_data('total') - count($names);

		if ($others > 0)
		{
			return $this->language->lang('BRYXFR_MTK_REACTIONS_NOTIFICATION_OTHERS', $others, implode($this->language->lang('COMMA_SEPARATOR'), $names));
		}

		if (count($names) > 1)
		{
			return $this->language->lang('BRYXFR_MTK_REACTIONS_NOTIFICATION_MANY', implode($this->language->lang('COMMA_SEPARATOR'), $names));
		}

		return $this->language->lang('BRYXFR_MTK_REACTIONS_NOTIFICATION', $emoji, implode('', $names));
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_reference()
	{
		return $this->language->lang('NOTIFICATION_REFERENCE', censor_text($this->get_data('post_subject')));
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_url()
	{
		return append_sid($this->phpbb_root_path . 'viewtopic.' . $this->php_ext, 'p=' . (int) $this->item_id) . '#p' . (int) $this->item_id;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template()
	{
		return '@bryxfr_membertoolkit/reaction';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template_variables()
	{
		$type = (string) $this->get_data('reaction_type');
		$post_id = (int) $this->item_id;

		return array(
			'REACTOR_NAME'	=> htmlspecialchars_decode($this->user_loader->get_username((int) $this->get_data('user_id'), 'username'), ENT_COMPAT),
			'REACTION'		=> isset(manager::TYPES[$type]) ? manager::TYPES[$type] : '',
			'POST_SUBJECT'	=> htmlspecialchars_decode(censor_text($this->get_data('post_subject')), ENT_COMPAT),
			'U_VIEW_POST'	=> generate_board_url() . '/viewtopic.' . $this->php_ext . '?p=' . $post_id . '#p' . $post_id,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function create_insert_array($data, $pre_create_data = array())
	{
		$this->set_data('post_subject', (string) $data['post_subject']);
		$this->set_data('user_id', (int) $data['user_id']);
		$this->set_data('reaction_type', (string) $data['reaction_type']);
		$this->set_data('reactor_ids', array_map('intval', (array) $data['reactor_ids']));
		$this->set_data('total', (int) $data['total']);

		parent::create_insert_array($data, $pre_create_data);
	}

	/**
	 * An unread notification updated by a new reaction moves to the top of the list.
	 *
	 * {@inheritdoc}
	 */
	public function create_update_array($type_data)
	{
		$data = parent::create_update_array($type_data);
		$data['notification_time'] = time();

		return $data;
	}
}
