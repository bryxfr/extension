<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu\event;

use bryxfr\sitemenu\menu;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Permission of the extension and the menu shown under the header.
 */
class listener implements EventSubscriberInterface
{
	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var menu */
	protected $menu;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 * @param menu						$menu
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\template\template $template, \phpbb\user $user, menu $menu)
	{
		$this->auth = $auth;
		$this->template = $template;
		$this->user = $user;
		$this->menu = $menu;
	}

	/**
	 * Assign functions defined in this class to event listeners in the core
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'			=> 'add_permission',
			'core.page_header_after'	=> 'show_menu',
		);
	}

	/**
	 * Permission to manage the menu.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['a_bryxfr_sitemenu'] = array('lang' => 'ACL_A_BRYXFR_SITEMENU', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * Links the visitor may see, as template blocks: three levels on the left, one on the right.
	 *
	 * @return void
	 */
	public function show_menu()
	{
		$items = $this->menu->all();
		if (!$items)
		{
			return;
		}

		$level = menu::level($this->user, $this->auth);
		$left = $this->menu->visible($this->menu->tree($items, menu::ZONE_LEFT), $level);
		$right = $this->menu->visible($this->menu->tree($items, menu::ZONE_RIGHT), $level);

		if (!$left && !$right)
		{
			return;
		}

		$this->user->add_lang_ext('bryxfr/sitemenu', 'common');
		$this->assign($left, 'bryxfr_sitemenu_left');
		$this->assign($right, 'bryxfr_sitemenu_right');
		$this->template->assign_var('S_BRYXFR_SITEMENU', true);
	}

	/**
	 * Assigns a branch of links to a block and their sub-links to its nested blocks.
	 *
	 * @param array		$branch
	 * @param string	$block
	 * @return void
	 */
	protected function assign(array $branch, $block)
	{
		foreach ($branch as $item)
		{
			$this->template->assign_block_vars($block, array(
				'LABEL'			=> $item['label'],
				'URL'			=> $item['url'],
				'ICON'			=> $item['icon'],
				'S_NEW_WINDOW'	=> $item['new_window'],
				'S_BUTTON'		=> $item['style'] === menu::STYLE_BUTTON,
				'S_ICON_ONLY'	=> $item['style'] === menu::STYLE_ICON && $item['icon'] !== '',
				'S_CHILDREN'	=> !empty($item['children']),
			));

			$this->assign($item['children'], $block . '.sub');
		}
	}
}
