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

/**
 * Tells a member who reached a higher level.
 */
class level extends \phpbb\notification\type\base
{
	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language_file_loader */
	protected $language_loader;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var array Option shown in the UCP notification settings */
	public static $notification_option = array(
		'lang'	=> 'NOTIFICATION_TYPE_BRYXFR_MTK_BADGES_LEVEL',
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
	 * Set the language file loader, to write the e-mail in the language of the member
	 *
	 * @param \phpbb\language\language_file_loader $language_loader
	 * @return void
	 */
	public function set_language_loader(\phpbb\language\language_file_loader $language_loader)
	{
		$this->language_loader = $language_loader;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_type()
	{
		return ext::LEVEL_NOTIFICATION;
	}

	/**
	 * Offered to the members only while levels are on.
	 *
	 * {@inheritdoc}
	 */
	public function is_available()
	{
		return (bool) $this->config[features::BADGES];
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
		return $this->language->lang('BRYXFR_MTK_BADGES_NOTIFICATION', $this->language->lang('BRYXFR_MTK_BADGES_LEVEL_' . strtoupper((string) $this->get_data('level'))));
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_url()
	{
		return $this->helper->route('bryxfr_membertoolkit_badges');
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template()
	{
		return '@bryxfr_membertoolkit/level';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_email_template_variables()
	{
		$language = $this->recipient_language();

		return array(
			'LEVEL'		=> htmlspecialchars_decode($language->lang('BRYXFR_MTK_BADGES_LEVEL_' . strtoupper((string) $this->get_data('level'))), ENT_COMPAT),
			'POINTS'	=> (int) $this->get_data('points'),
			'U_BADGES'	=> generate_board_url() . '/' . (empty($this->config['enable_mod_rewrite']) ? 'app.' . $this->php_ext . '/' : '') . 'badges',
		);
	}

	/**
	 * Language of the member who is told, since another member may have raised the level: the name of the level is
	 * written in it.
	 *
	 * @return \phpbb\language\language
	 */
	protected function recipient_language()
	{
		$sql = 'SELECT user_lang
			FROM ' . USERS_TABLE . '
			WHERE user_id = ' . (int) $this->user_id;
		$result = $this->db->sql_query($sql);
		$lang_name = (string) $this->db->sql_fetchfield('user_lang');
		$this->db->sql_freeresult($result);

		$language = new \phpbb\language\language($this->language_loader);
		$language->set_default_language($this->config['default_lang']);
		$language->set_user_language($lang_name !== '' ? $lang_name : $this->config['default_lang']);
		$language->add_lang('common', 'bryxfr/membertoolkit');

		return $language;
	}

	/**
	 * {@inheritdoc}
	 */
	public function create_insert_array($data, $pre_create_data = array())
	{
		$this->set_data('level', (string) $data['level']);
		$this->set_data('points', isset($data['points']) ? (int) $data['points'] : 0);

		parent::create_insert_array($data, $pre_create_data);
	}
}
