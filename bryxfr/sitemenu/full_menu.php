<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu;

/**
 * Menu with the pages of the board, added when an administrator asks for it.
 */
class full_menu
{
	/** @var string Separator in a list of pages */
	const SEPARATOR = '-';

	/**
	 * Links of the bar: a page of the board, or a sub-menu with the language key of its title, its icon and its pages.
	 */
	const LINKS = array(
		array('page' => 'home'),
		array('page' => 'index'),
		array(
			'title'	=> 'ACP_BRYXFR_SITEMENU_FULL_COMMUNITY',
			'icon'	=> 'solid/people-group',
			'pages'	=> array('new', 'unread', 'active', 'unanswered', self::SEPARATOR, 'members', 'team', 'online', self::SEPARATOR, 'faq', 'terms', 'privacy'),
		),
		array('page' => 'contact'),
		array(
			'title'	=> 'ACP_BRYXFR_SITEMENU_FULL_ACCOUNT',
			'icon'	=> 'solid/circle-user',
			'zone'	=> menu::ZONE_RIGHT,
			'pages'	=> array('profile', 'messages', 'self', 'account', self::SEPARATOR, 'mcp', 'acp', self::SEPARATOR, 'logout', 'login', 'register'),
		),
	);

	/** @var \phpbb\language\language */
	protected $language;

	/** @var menu */
	protected $menu;

	/**
	 * Constructor
	 *
	 * @param \phpbb\language\language	$language
	 * @param menu						$menu
	 */
	public function __construct(\phpbb\language\language $language, menu $menu)
	{
		$this->language = $language;
		$this->menu = $menu;
	}

	/**
	 * Links to add: the pages of the board that no link of the menu leads to yet, in the same order.
	 *
	 * @param array $items From menu::all()
	 * @return array
	 */
	public static function missing(array $items)
	{
		$present = array_map(array('\bryxfr\sitemenu\pages', 'name'), array_column($items, 'url'));
		$links = array();

		foreach (self::LINKS as $link)
		{
			if (isset($link['page']))
			{
				if (!in_array($link['page'], $present, true))
				{
					$links[] = $link;
				}

				continue;
			}

			$pages = array();
			$separate = false;

			foreach ($link['pages'] as $page)
			{
				if ($page === self::SEPARATOR)
				{
					$separate = !empty($pages);
				}
				else if (!in_array($page, $present, true))
				{
					$pages = array_merge($pages, $separate ? array(self::SEPARATOR, $page) : array($page));
					$separate = false;
				}
			}

			if ($pages)
			{
				$links[] = array('pages' => $pages) + $link;
			}
		}

		return $links;
	}

	/**
	 * How many links of the menu a list from missing() makes.
	 *
	 * @param array $links
	 * @return int
	 */
	public static function count(array $links)
	{
		$count = count($links);

		foreach ($links as $link)
		{
			$count += isset($link['pages']) ? count($link['pages']) : 0;
		}

		return $count;
	}

	/**
	 * Adds links at the end of the menu.
	 *
	 * @param array $links From missing()
	 * @return void
	 */
	public function add(array $links)
	{
		foreach ($links as $link)
		{
			$zone = isset($link['zone']) ? $link['zone'] : menu::ZONE_LEFT;
			$order = $this->menu->next_order(0, $zone);

			if (isset($link['page']))
			{
				$this->add_page($link['page'], 0, $zone, $order);
				continue;
			}

			$parent_id = $this->menu->save(array(
				'item_order'	=> $order,
				'item_label'	=> $this->language->lang($link['title']),
				'item_icon'		=> $link['icon'],
				'item_zone'		=> $zone,
			));

			foreach ($link['pages'] as $position => $page)
			{
				$this->add_page($page, $parent_id, $zone, $position + 1);
			}
		}
	}

	/**
	 * Adds a page, or a separator.
	 *
	 * @param string	$name
	 * @param int		$parent_id
	 * @param int		$zone
	 * @param int		$order
	 * @return void
	 */
	protected function add_page($name, $parent_id, $zone, $order)
	{
		$is_page = $name !== self::SEPARATOR;

		$this->menu->save(array(
			'parent_id'		=> $parent_id,
			'item_order'	=> $order,
			'item_url'		=> $is_page ? pages::PREFIX . $name : '',
			'item_icon'		=> $is_page ? pages::find($name)['icon'] : '',
			'item_zone'		=> $zone,
			'item_style'	=> $is_page ? menu::STYLE_LINK : menu::STYLE_SEPARATOR,
		));
	}
}
