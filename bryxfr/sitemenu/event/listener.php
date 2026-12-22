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
use bryxfr\sitemenu\page;
use bryxfr\sitemenu\pages;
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

	/** @var \phpbb\request\request_interface|null */
	protected $request;

	/** @var \phpbb\config\config|null */
	protected $config;

	/** @var pages|null */
	protected $pages;

	/**
	 * Constructor
	 *
	 * The last arguments may be missing: between the copy of the files and the purge of the cache, phpBB still
	 * creates this listener with the arguments of the former version.
	 *
	 * @param \phpbb\auth\auth							$auth
	 * @param \phpbb\template\template					$template
	 * @param \phpbb\user								$user
	 * @param menu										$menu
	 * @param \phpbb\request\request_interface|null	$request
	 * @param \phpbb\config\config|null				$config
	 * @param pages|null								$pages
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\template\template $template, \phpbb\user $user, menu $menu, ?\phpbb\request\request_interface $request = null, ?\phpbb\config\config $config = null, ?pages $pages = null)
	{
		$this->auth = $auth;
		$this->template = $template;
		$this->user = $user;
		$this->menu = $menu;
		$this->request = $request;
		$this->config = $config;
		$this->pages = $pages;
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
	 * Links the visitor may see, as template blocks of three levels, one per zone, and the look of the bar.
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

		if ($this->pages)
		{
			$items = $this->pages->resolve($items);
		}

		$level = menu::level($this->user, $this->auth);
		$left = $this->menu->visible($this->menu->tree($items, menu::ZONE_LEFT), $level);
		$right = $this->menu->visible($this->menu->tree($items, menu::ZONE_RIGHT), $level);

		if (!$left && !$right)
		{
			return;
		}

		$addresses = $this->request ? array($this->request->server('SCRIPT_NAME'), $this->request->server('REQUEST_URI')) : array();
		$page = new page($this->user, $addresses);
		$current = $page->current(menu::flatten(array_merge($left, $right)));

		$this->user->add_lang_ext('bryxfr/sitemenu', 'common');
		$this->assign(menu::mark($left, $current), 'bryxfr_sitemenu_left');
		$this->assign(menu::mark($right, $current), 'bryxfr_sitemenu_right');
		$this->template->assign_var('S_BRYXFR_SITEMENU', true);

		foreach (menu::SETTINGS as $name => $default)
		{
			$this->template->assign_var('S_' . strtoupper($name), isset($this->config[$name]) ? (bool) $this->config[$name] : (bool) $default);
		}
	}

	/**
	 * Assigns a branch of links to a block and their sub-links to its nested blocks.
	 * In a sub-menu, every link is a plain one, with its label, or a separator.
	 *
	 * @param array		$branch
	 * @param string	$block
	 * @return void
	 */
	protected function assign(array $branch, $block)
	{
		foreach ($branch as $item)
		{
			$style = $item['depth'] === 1 || $item['style'] === menu::STYLE_SEPARATOR ? $item['style'] : menu::STYLE_LINK;

			// rel="me": the site of the brand can tell that the profile belongs to the board
			$rel = array_filter(array(
				$item['new_window'] ? 'noopener' : '',
				strpos($item['icon'], 'brands/') === 0 ? 'me' : '',
			));

			$this->template->assign_block_vars($block, array(
				'LABEL'			=> $item['label'],
				'URL'			=> $item['url'],
				'SVG'			=> $item['svg'],
				'REL'			=> implode(' ', $rel),
				'CURRENT'		=> $item['current'],
				'S_NEW_WINDOW'	=> $item['new_window'],
				'S_BUTTON'		=> $style === menu::STYLE_BUTTON,
				'S_ICON'		=> $style === menu::STYLE_ICON && $item['svg'] !== '',
				'S_SEPARATOR'	=> $style === menu::STYLE_SEPARATOR,
				'S_CHILDREN'	=> !empty($item['children']),
				'S_ANCESTOR'	=> $item['ancestor'],
			));

			$this->assign($item['children'], $block . '.sub');
		}
	}
}
