<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage;

/**
 * Settings of the panel, kept as JSON in the config_text table.
 */
class settings
{
	/** @var string Name of the config_text entry */
	const KEY = 'bryxfr_homepage_settings';

	/** @var string Setting that shows or hides the panel */
	const ENABLED = 'bryxfr_homepage_enabled';

	/** @var array Blocks in their default order */
	const BLOCKS = array('welcome', 'links', 'news', 'context', 'activity');

	/** @var string Setting present once the data of the activity block is in place */
	const ACTIVITY_READY = 'bryxfr_homepage_activity';

	/** @var array Places of the activity block: in the panel, or under the statistics of the board index */
	const ACTIVITY_PLACES = array('panel', 'statistics');

	/** @var array Layouts */
	const LAYOUTS = array('grid', 'stacked');

	/** @var array Blocks always spanning the whole width: the welcome banner and the quick links bar */
	const WIDE_BLOCKS = array('welcome', 'links');

	/** @var array Blocks made of a text with BBCodes */
	const TEXT_BLOCKS = array('welcome', 'context');

	/** @var int Most links in the links block */
	const MAX_LINKS = 20;

	/** @var int Most topics in the news block */
	const MAX_NEWS = 50;

	/** @var array Sources of the news block: new topics, active topics (latest reply), recent posts */
	const NEWS_SOURCES = array('topics', 'active', 'posts');

	/** @var string Cache entry of the decoded settings, renamed when blocks are added */
	const CACHE_KEY = '_bryxfr_homepage_settings_v108';

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var array|null */
	protected $settings;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\db_text					$config_text
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 */
	public function __construct(\phpbb\config\db_text $config_text, \phpbb\cache\driver\driver_interface $cache)
	{
		$this->config_text = $config_text;
		$this->cache = $cache;
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults()
	{
		$text = array('title' => '', 'text' => '', 'uid' => '', 'bitfield' => '', 'flags' => 7);

		return array(
			'layout'	=> 'grid',
			'blocks'	=> array(
				'welcome'	=> array('enabled' => true, 'order' => 1),
				'links'		=> array('enabled' => false, 'order' => 2),
				'news'		=> array('enabled' => true, 'order' => 3),
				'context'	=> array('enabled' => false, 'order' => 4),
				'activity'	=> array('enabled' => false, 'order' => 5),
			),
			'welcome'	=> $text,
			'links'		=> array('title' => '', 'items' => array()),
			'news'		=> array('title' => '', 'source' => 'topics', 'forums' => array(), 'count' => 5),
			'context'	=> $text,
			'activity'	=> array('title' => '', 'place' => 'panel'),
		);
	}

	/**
	 * Settings, completed with the defaults. They are kept in the cache of phpBB, so that the board index does not
	 * query the database for them; the entry is renewed on save.
	 *
	 * @return array
	 */
	public function get()
	{
		if ($this->settings === null)
		{
			$settings = $this->cache->get(self::CACHE_KEY);

			if (!is_array($settings))
			{
				$lock = $this->lock();

				// Another page may have read them in the meantime
				$settings = $this->cache->get(self::CACHE_KEY);

				if (!is_array($settings))
				{
					$stored = json_decode((string) $this->config_text->get(self::KEY), true);
					$settings = self::merge(self::defaults(), is_array($stored) ? $stored : array());
					$this->cache->put(self::CACHE_KEY, $settings);
				}

				$lock->release();
			}

			$this->settings = $settings;
		}

		return $this->settings;
	}

	/**
	 * Saves the settings.
	 *
	 * @param array $settings
	 * @return void
	 */
	public function set(array $settings)
	{
		$this->settings = self::merge(self::defaults(), $settings);
		$this->config_text->set(self::KEY, json_encode($this->settings));

		$lock = $this->lock();
		$this->cache->destroy(self::CACHE_KEY);
		$lock->release();
	}

	/**
	 * Lock of the cached settings: a page that read them just before a change does not put them back after it. It has
	 * a file of its own, as the cache already locks the one of its entry to write it.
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
	 * Block with a new text, parsed for storage.
	 *
	 * @param array		$block
	 * @param string	$text	Text with its BBCodes, escaped as phpBB receives it
	 * @return array
	 */
	public static function with_text(array $block, $text)
	{
		$uid = $bitfield = '';
		$flags = 0;

		// phpBB refuses an empty text, with a message that the administration does not load. The last argument keeps the
		// limits of the messages of the members out: a shorter or longer text would be shown with its BBCodes.
		if ($text !== '')
		{
			generate_text_for_storage($text, $uid, $bitfield, $flags, true, true, true, true, true, true, true, 'homepage');
		}

		return array_merge($block, array(
			'text'		=> $text,
			'uid'		=> $uid,
			'bitfield'	=> $bitfield,
			'flags'		=> $flags,
		));
	}

	/**
	 * Enabled blocks, in their order.
	 *
	 * @return array Block names
	 */
	public function blocks()
	{
		$blocks = array_filter($this->get()['blocks'], function ($block) {
			return !empty($block['enabled']);
		});

		uasort($blocks, function ($a, $b) {
			return (int) $a['order'] - (int) $b['order'];
		});

		return array_keys($blocks);
	}

	/**
	 * Default values completed with the stored ones, keeping only the known keys and their types.
	 *
	 * @param array $defaults
	 * @param array $values
	 * @return array
	 */
	protected static function merge(array $defaults, array $values)
	{
		foreach ($defaults as $key => $default)
		{
			if (!array_key_exists($key, $values))
			{
				continue;
			}

			if ($key === 'items')
			{
				$defaults[$key] = is_array($values[$key]) ? array_values($values[$key]) : array();
			}
			else if ($key === 'forums')
			{
				$defaults[$key] = is_array($values[$key]) ? array_values(array_unique(array_map('intval', $values[$key]))) : array();
			}
			else if (is_array($default))
			{
				$defaults[$key] = self::merge($default, is_array($values[$key]) ? $values[$key] : array());
			}
			else if (is_bool($default))
			{
				$defaults[$key] = (bool) $values[$key];
			}
			else if (is_int($default))
			{
				$defaults[$key] = (int) $values[$key];
			}
			else
			{
				$defaults[$key] = (string) $values[$key];
			}
		}

		return $defaults;
	}
}
