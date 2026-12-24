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
 * Links of the menu: storage, tree, and who sees them.
 */
class menu
{
	/** @var string Cache entry of the links */
	const CACHE_KEY = '_bryxfr_sitemenu_links';

	/** @var int Most links in the menu */
	const MAX_ITEMS = 100;

	/** @var int Deepest level: links, sub-links and their own sub-links */
	const MAX_DEPTH = 3;

	/** Zones of the bar */
	const ZONE_LEFT = 0;
	const ZONE_RIGHT = 1;

	/** Ways to show a link. A separator is a line of a sub-menu, with or without a title, that leads nowhere. */
	const STYLE_LINK = 0;
	const STYLE_BUTTON = 1;
	const STYLE_ICON = 2;
	const STYLE_SEPARATOR = 3;

	/** Who sees a link, each level including the next ones, except the last one: guests and nobody else */
	const AUDIENCE_ALL = 0;
	const AUDIENCE_MEMBERS = 1;
	const AUDIENCE_MODERATORS = 2;
	const AUDIENCE_ADMINISTRATORS = 3;
	const AUDIENCE_FOUNDERS = 4;
	const AUDIENCE_GUESTS = 5;

	/** Settings of the look, by name, with their value until they are saved */
	const SETTINGS = array(
		'bryxfr_sitemenu_dark'		=> 0,
		'bryxfr_sitemenu_uppercase'	=> 0,
		'bryxfr_sitemenu_name'		=> 0,
	);

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param string								$table
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\db\driver\driver_interface $db, $table)
	{
		$this->cache = $cache;
		$this->db = $db;
		$this->table = $table;
	}

	/**
	 * All links, by ID, in their order.
	 *
	 * @return array
	 */
	public function all()
	{
		$items = $this->cache->get(self::CACHE_KEY);

		if ($items === false)
		{
			$lock = $this->lock();

			// Another page may have read them in the meantime
			$items = $this->cache->get(self::CACHE_KEY);

			if ($items === false)
			{
				$items = $this->read();
				$this->cache->put(self::CACHE_KEY, $items);
			}

			$lock->release();
		}

		return $items;
	}

	/**
	 * All links, as they are in the database. Icons saved under a name of Font Awesome 4 get their name of today.
	 * A sub-link is in the zone of the link of the bar that holds it, whatever was saved for it. Two changes saved at the
	 * same moment can leave a link in a deleted one, or two links one inside the other: such a link is back in the bar.
	 *
	 * @return array
	 */
	protected function read()
	{
		$items = array();

		$sql = 'SELECT *
			FROM ' . $this->table . '
			ORDER BY parent_id ASC, item_order ASC, item_id ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$icon = icons::name($row['item_icon']);

			$items[(int) $row['item_id']] = array(
				'id'			=> (int) $row['item_id'],
				'parent_id'		=> (int) $row['parent_id'],
				'order'			=> (int) $row['item_order'],
				'label'			=> utf8_decode_ncr($row['item_label']),
				'url'			=> $row['item_url'],
				'icon'			=> $icon,
				'svg'			=> icons::svg($icon),
				'audience'		=> (int) $row['item_audience'],
				'visible'		=> (bool) $row['item_visible'],
				'new_window'	=> (bool) $row['item_new_window'],
				'zone'			=> (int) $row['item_zone'],
				'style'			=> (int) $row['item_style'],
			);
		}
		$this->db->sql_freeresult($result);

		foreach ($items as $id => $item)
		{
			if (!isset($items[$item['parent_id']]) || self::depth($items, $id) > self::MAX_DEPTH)
			{
				$items[$id]['parent_id'] = 0;
			}
		}

		foreach ($items as $id => $item)
		{
			$items[$id]['zone'] = $items[self::root($items, $id)]['zone'];
		}

		return $items;
	}

	/**
	 * Drops the cached links, after a change.
	 *
	 * @return void
	 */
	protected function forget()
	{
		$lock = $this->lock();
		$this->cache->destroy(self::CACHE_KEY);
		$lock->release();
	}

	/**
	 * Lock of the cached links: a page that read the links just before a change does not put them back after it. It has a
	 * file of its own, as the cache already locks the one of its entry to write it.
	 *
	 * @return \phpbb\lock\flock To release once the cache is up to date
	 */
	protected function lock()
	{
		$lock = new \phpbb\lock\flock($this->cache->cache_dir . 'data' . self::CACHE_KEY);

		// The dummy cache of phpBB has no folder
		if ($this->cache->cache_dir !== '')
		{
			$lock->acquire();
		}

		return $lock;
	}

	/**
	 * Links of a zone as a tree: each link with its 'children' and its 'depth'.
	 *
	 * @param array	$items	From all()
	 * @param int	$zone
	 * @return array
	 */
	public function tree(array $items, $zone)
	{
		$children = array();
		foreach ($items as $item)
		{
			$children[$item['parent_id']][] = $item;
		}

		$build = function ($parent_id, $depth) use (&$build, $children, $zone) {
			$branch = array();

			if (isset($children[$parent_id]))
			{
				foreach ($children[$parent_id] as $item)
				{
					if ($item['zone'] !== $zone)
					{
						continue;
					}

					$item['depth'] = $depth;
					$item['children'] = $build($item['id'], $depth + 1);
					$branch[] = $item;
				}
			}

			return $branch;
		};

		return $build(0, 1);
	}

	/**
	 * Tree as a list, each link followed by its sub-links.
	 *
	 * @param array $tree
	 * @return array
	 */
	public static function flatten(array $tree)
	{
		$list = array();

		foreach ($tree as $item)
		{
			$list[] = $item;
			$list = array_merge($list, self::flatten($item['children']));
		}

		return $list;
	}

	/**
	 * Part of a tree a visitor sees: shown links of their level, a hidden link taking its sub-links with it.
	 * The title of a sub-menu goes away when nothing is left in it, and a separator when it no longer separates
	 * anything.
	 *
	 * @param array	$tree
	 * @param int	$level
	 * @return array
	 */
	public function visible(array $tree, $level)
	{
		$branch = array();
		$separator = null;

		foreach ($tree as $item)
		{
			if (!$item['visible'] || !self::is_for($item['audience'], $level))
			{
				continue;
			}

			if ($item['style'] === self::STYLE_SEPARATOR)
			{
				$separator = $item;
				continue;
			}

			$item['children'] = $this->visible($item['children'], $level);

			if ($item['url'] === '' && !$item['children'])
			{
				continue;
			}

			// Above the first link, a separator is only of use for its title
			if ($separator && ($branch || $separator['label'] !== ''))
			{
				$branch[] = $separator;
			}

			$separator = null;
			$branch[] = $item;
		}

		return $branch;
	}

	/**
	 * Whether a link is for the visitors of a level.
	 *
	 * @param int $audience
	 * @param int $level
	 * @return bool
	 */
	protected static function is_for($audience, $level)
	{
		return $audience === self::AUDIENCE_GUESTS ? $level === self::AUDIENCE_ALL : $audience <= $level;
	}

	/**
	 * Marks the links of the page being viewed ('current') and the links whose sub-menu holds one ('ancestor').
	 *
	 * @param array	$tree
	 * @param array	$current From page::current()
	 * @return array
	 */
	public static function mark(array $tree, array $current)
	{
		foreach ($tree as $key => $item)
		{
			$item['children'] = self::mark($item['children'], $current);
			$item['current'] = isset($current[$item['id']]) ? $current[$item['id']] : '';
			$item['ancestor'] = false;

			foreach ($item['children'] as $child)
			{
				$item['ancestor'] = $item['ancestor'] || $child['ancestor'] || $child['current'] !== '';
			}

			$tree[$key] = $item;
		}

		return $tree;
	}

	/**
	 * Level of the visitor: guest or bot, member, moderator, administrator or founder.
	 *
	 * @param \phpbb\user		$user
	 * @param \phpbb\auth\auth	$auth
	 * @return int
	 */
	public static function level(\phpbb\user $user, \phpbb\auth\auth $auth)
	{
		if (empty($user->data['is_registered']) || !empty($user->data['is_bot']))
		{
			return self::AUDIENCE_ALL;
		}

		if ((int) $user->data['user_type'] === USER_FOUNDER)
		{
			return self::AUDIENCE_FOUNDERS;
		}

		if ($auth->acl_get('a_'))
		{
			return self::AUDIENCE_ADMINISTRATORS;
		}

		if ($auth->acl_get('m_') || $auth->acl_getf_global('m_'))
		{
			return self::AUDIENCE_MODERATORS;
		}

		return self::AUDIENCE_MEMBERS;
	}

	/**
	 * Adds or changes a link.
	 *
	 * @param array	$data		Columns of the table
	 * @param int	$item_id	0 to add
	 * @return int	ID of the link
	 */
	public function save(array $data, $item_id = 0)
	{
		if (isset($data['item_label']))
		{
			// The tables of phpBB do not take emojis as they are: all() reads them back
			$data['item_label'] = utf8_encode_ucr($data['item_label']);
		}

		if ($item_id)
		{
			$sql = 'UPDATE ' . $this->table . '
				SET ' . $this->db->sql_build_array('UPDATE', $data) . '
				WHERE item_id = ' . (int) $item_id;
			$this->db->sql_query($sql);
		}
		else
		{
			$this->db->sql_query('INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', $data));
			$item_id = (int) $this->db->sql_nextid();
		}

		$this->forget();

		return (int) $item_id;
	}

	/**
	 * Deletes links.
	 *
	 * @param array $item_ids
	 * @return void
	 */
	public function delete(array $item_ids)
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('item_id', $item_ids);
		$this->db->sql_query($sql);

		$this->forget();
	}

	/**
	 * Swaps a link with the previous or next one of the same parent and zone, and numbers them again.
	 *
	 * @param int $item_id
	 * @param int $direction -1 up, 1 down
	 * @return void
	 */
	public function move($item_id, $direction)
	{
		$items = $this->all();
		$item = $items[$item_id];

		$siblings = array();
		foreach ($items as $other)
		{
			if ($other['parent_id'] === $item['parent_id'] && $other['zone'] === $item['zone'])
			{
				$siblings[] = $other['id'];
			}
		}

		$position = array_search($item_id, $siblings, true);
		$target = $position + $direction;
		if ($target < 0 || $target >= count($siblings))
		{
			return;
		}

		$siblings[$position] = $siblings[$target];
		$siblings[$target] = $item_id;

		$this->db->sql_transaction('begin');
		foreach ($siblings as $order => $id)
		{
			$sql = 'UPDATE ' . $this->table . '
				SET item_order = ' . ($order + 1) . '
				WHERE item_id = ' . (int) $id;
			$this->db->sql_query($sql);
		}
		$this->db->sql_transaction('commit');

		$this->forget();
	}

	/**
	 * Order for a link placed last under a parent, in a zone.
	 *
	 * @param int $parent_id
	 * @param int $zone
	 * @return int
	 */
	public function next_order($parent_id, $zone)
	{
		$order = 0;

		foreach ($this->all() as $item)
		{
			if ($item['parent_id'] === (int) $parent_id && $item['zone'] === (int) $zone)
			{
				$order = max($order, $item['order']);
			}
		}

		return $order + 1;
	}

	/**
	 * Link of the bar that holds a link, itself when it is in the bar.
	 *
	 * @param array	$items
	 * @param int	$item_id
	 * @return int
	 */
	protected static function root(array $items, $item_id)
	{
		for ($depth = 1; $depth < self::MAX_DEPTH && isset($items[$items[$item_id]['parent_id']]); $depth++)
		{
			$item_id = $items[$item_id]['parent_id'];
		}

		return $item_id;
	}

	/**
	 * Level of a link in the tree, 1 for a link of the bar.
	 *
	 * @param array	$items
	 * @param int	$item_id
	 * @return int
	 */
	public static function depth(array $items, $item_id)
	{
		$depth = 0;

		for ($id = (int) $item_id; $id && isset($items[$id]) && $depth <= self::MAX_DEPTH; $id = $items[$id]['parent_id'])
		{
			$depth++;
		}

		return $depth;
	}

	/**
	 * How many levels of sub-links a link carries, 0 without sub-link.
	 *
	 * @param array	$items
	 * @param int	$item_id
	 * @return int
	 */
	public static function height(array $items, $item_id)
	{
		$height = 0;

		foreach ($items as $item)
		{
			if ($item['parent_id'] === (int) $item_id)
			{
				$height = max($height, 1 + self::height($items, $item['id']));
			}
		}

		return $height;
	}

	/**
	 * Whether an address can be used: http(s) address, or path of the site starting with one slash.
	 * No space, no control character, no backslash, 255 characters at most.
	 *
	 * @param string $url
	 * @return bool
	 */
	public static function valid_url($url)
	{
		if ($url === '' || utf8_strlen($url) > 255 || preg_match('/[\x00-\x20\x7f\\\\]/', $url))
		{
			return false;
		}

		if ($url[0] === '/')
		{
			return !isset($url[1]) || $url[1] !== '/';
		}

		// The name of a site may have accents, which browsers know how to read
		return (bool) preg_match('#^https?://[a-z0-9.\x80-\xff-]+(?::[0-9]{1,5})?(?:[/?\#].*)?$#iD', $url);
	}
}
