<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\badges\notification\type;

/**
 * Tells a member who reached a higher level.
 */
class level extends \phpbb\notification\type\base
{
	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var array Option shown in the UCP notification settings */
	public static $notification_option = array(
		'lang'	=> 'NOTIFICATION_TYPE_BRYXFR_BADGES_LEVEL',
		'group'	=> 'NOTIFICATION_GROUP_MISCELLANEOUS',
	);

	/**
	 * Set the controller helper
	 *
	 * @param \phpbb\controller\helper $helper
	 * @return void
	 */
	public function set_helper(\phpbb\controller\helper $helper)
	{
		$this->helper = $helper;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_type()
	{
		return 'bryxfr.badges.notification.type.level';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_available()
	{
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_item_id($data)
	{
		return (int) $data['rank'];
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_item_parent_id($data)
	{
		return 0;
	}

	/**
	 * {@inheritdoc}
	 */
	public function find_users_for_notification($data, $options = array())
	{
		return $this->check_user_notification_options(array((int) $data['user_id']), $options);
	}

	/**
	 * {@inheritdoc}
	 */
	public function users_to_query()
	{
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title()
	{
		return $this->language->lang('BRYXFR_BADGES_NOTIFICATION', $this->language->lang('BRYXFR_BADGES_LEVEL_' . strtoupper((string) $this->get_data('level'))));
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_url()
	{
		return $this->helper->route('bryxfr_badges_page');
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template()
	{
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template_variables()
	{
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function create_insert_array($data, $pre_create_data = array())
	{
		$this->set_data('level', (string) $data['level']);

		parent::create_insert_array($data, $pre_create_data);
	}
}
