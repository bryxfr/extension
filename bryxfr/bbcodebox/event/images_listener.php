<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\bbcodebox\event;

use bryxfr\bbcodebox\controller\images as controller;
use bryxfr\bbcodebox\images\library;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Permission, the sending panel of the editors, and the images of deleted members.
 */
class images_listener implements EventSubscriberInterface
{
	/** @var library */
	protected $images;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param library					$images
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 */
	public function __construct(library $images, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->images = $images;
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * Events listened to.
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'						=> 'add_permission',
			'core.posting_modify_template_vars'		=> 'show_panel',
			'core.ucp_pm_compose_template'			=> 'show_panel',
			'core.delete_user_after'				=> 'forget_users',
		);
	}

	/**
	 * Permission to send images, in the Posting tab of the user permissions.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['u_bryxfr_imagehost'] = array('lang' => 'ACL_U_BRYXFR_IMAGEHOST', 'cat' => 'post');
		$event['permissions'] = $permissions;
	}

	/**
	 * Sending panel under the buttons of the editor of posts and private messages.
	 *
	 * @return void
	 */
	public function show_panel()
	{
		if (!$this->config['bryxfr_bbcodebox_merged'] || !controller::allowed($this->config, $this->auth, $this->user))
		{
			return;
		}

		$this->language->add_lang('images', 'bryxfr/bbcodebox');

		$file_limit = controller::bytes($this->config['bryxfr_imagehost_file_limit']);
		$this->template->assign_vars(array(
			'S_BRYXFR_BBCB_IMAGES'			=> true,
			'U_BRYXFR_IMAGEHOST_UPLOAD'		=> $this->helper->route('bryxfr_bbcodebox_images_upload', array('hash' => generate_link_hash(controller::HASH))),
			'U_BRYXFR_IMAGEHOST_MINE'		=> $this->helper->route('bryxfr_bbcodebox_images_mine'),
			'U_BRYXFR_IMAGEHOST_PANEL'		=> $this->helper->route('bryxfr_bbcodebox_images_panel'),
			'U_BRYXFR_IMAGEHOST_DELETE'		=> $this->helper->route('bryxfr_bbcodebox_images_delete', array('image_id' => 0, 'hash' => generate_link_hash(controller::HASH))),
			'BRYXFR_IMAGEHOST_FILE_LIMIT'	=> $file_limit,
			'BRYXFR_IMAGEHOST_HELP'			=> $this->language->lang('BRYXFR_IMAGEHOST_HELP', get_formatted_filesize($file_limit)),
			'BRYXFR_IMAGEHOST_TOO_BIG'		=> $this->language->lang('BRYXFR_IMAGEHOST_TOO_BIG', get_formatted_filesize($file_limit)),
		));
	}

	/**
	 * Images of deleted members.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_users($event)
	{
		if (!$this->config['bryxfr_bbcodebox_merged'])
		{
			return;
		}

		$this->images->forget_users((array) $event['user_ids'], $event['mode'] === 'remove');
	}
}
