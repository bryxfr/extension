<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements;

/**
 * Advertisement places and their settings, kept as JSON in the config_text table with the message shown to the visitors
 * who block them, and the checks of the values.
 */
class slots
{
	/** @var string Prefix of the settings */
	const CONFIG_PREFIX = 'bryxfr_advertisements_';

	/** @var string Name of the config_text entry */
	const KEY = 'bryxfr_advertisements_slots';

	/** @var string Name of the config_text entry of the message shown to the visitors who block the advertisements */
	const MESSAGE_KEY = 'bryxfr_advertisements_message';

	/** @var string Name of both entries in the cache, so that the pages of the board read no table */
	const CACHE_KEY = '_bryxfr_advertisements';

	/** @var array Places, with the pages where they show */
	const PLACES = array(
		'top'		=> array('index', 'viewforum', 'viewtopic'),
		'bottom'	=> array('index', 'viewforum', 'viewtopic'),
		'post'		=> array('viewtopic'),
		'list'		=> array('viewforum'),
	);

	/** @var array Sources of an advertisement */
	const SOURCES = array('none', 'adsense', 'image');

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var \phpbb\cache\driver\driver_interface|null */
	protected $cache;

	/** @var array|null */
	protected $slots;

	/** @var array|null Entries of the config_text table */
	protected $stored;

	/**
	 * Constructor
	 *
	 * The cache may be missing: between the copy of the files and the purge of the cache, phpBB still creates this
	 * service with the arguments of the former version.
	 *
	 * @param \phpbb\config\db_text						$config_text
	 * @param \phpbb\cache\driver\driver_interface|null	$cache
	 */
	public function __construct(\phpbb\config\db_text $config_text, ?\phpbb\cache\driver\driver_interface $cache = null)
	{
		$this->config_text = $config_text;
		$this->cache = $cache;
	}

	/**
	 * Empty settings of a place.
	 *
	 * @return array
	 */
	public static function blank()
	{
		return array(
			'source'		=> 'none',
			'unit'			=> '',
			'desktop'		=> '',
			'desktop_size'	=> '',
			'mobile'		=> '',
			'mobile_size'	=> '',
			'link'			=> '',
			'alt'			=> '',
		);
	}

	/**
	 * Settings of every place.
	 *
	 * @return array [place => settings]
	 */
	public function get()
	{
		if ($this->slots === null)
		{
			$stored = json_decode($this->read(self::KEY), true);
			$this->slots = array();

			foreach (array_keys(self::PLACES) as $place)
			{
				$slot = (is_array($stored) && isset($stored[$place]) && is_array($stored[$place])) ? $stored[$place] : array();
				$this->slots[$place] = array_merge(self::blank(), array_intersect_key(array_map('strval', $slot), self::blank()));
			}
		}

		return $this->slots;
	}

	/**
	 * Saves the settings of every place.
	 *
	 * @param array $slots
	 * @return void
	 */
	public function set(array $slots)
	{
		$this->slots = null;
		$this->write(self::KEY, json_encode($slots));
	}

	/**
	 * Message shown to the visitors who block the advertisements, ready for the page.
	 *
	 * @return string Empty for the message of the language pack
	 */
	public function message()
	{
		return $this->read(self::MESSAGE_KEY);
	}

	/**
	 * Saves the message shown to the visitors who block the advertisements.
	 *
	 * @param string $message Escaped text, as phpBB reads it in a form
	 * @return void
	 */
	public function set_message($message)
	{
		$this->write(self::MESSAGE_KEY, $message);
	}

	/**
	 * What the places of the board show: adsense, image for a file of the board, remote for an image of another site.
	 *
	 * @param string $client AdSense publisher ID
	 * @return array
	 */
	public function sources($client)
	{
		$sources = array();

		foreach ($this->get() as $slot)
		{
			if (self::is_adsense($slot, $client))
			{
				$sources['adsense'] = 'adsense';
			}
			else if (self::is_image($slot))
			{
				$source = preg_grep('#^https?://#i', array($slot['desktop'], $slot['mobile'])) ? 'remote' : 'image';
				$sources[$source] = $source;
			}
		}

		return array_values($sources);
	}

	/**
	 * Whether a place shows an AdSense unit.
	 *
	 * @param array		$slot	Settings of the place
	 * @param string	$client	AdSense publisher ID
	 * @return bool
	 */
	public static function is_adsense(array $slot, $client)
	{
		return $slot['source'] === 'adsense' && self::valid_client($client) && self::valid_unit($slot['unit']);
	}

	/**
	 * Whether a place shows an image.
	 *
	 * @param array $slot Settings of the place
	 * @return bool
	 */
	public static function is_image(array $slot)
	{
		return $slot['source'] === 'image' && $slot['desktop'] !== '';
	}

	/**
	 * Whether a publisher ID has the AdSense form: ca-pub- and 16 digits.
	 *
	 * @param string $client
	 * @return bool
	 */
	public static function valid_client($client)
	{
		return (bool) preg_match('/^ca-pub-\d{16}$/', $client);
	}

	/**
	 * Whether an ad unit ID has only digits.
	 *
	 * @param string $unit
	 * @return bool
	 */
	public static function valid_unit($unit)
	{
		return (bool) preg_match('/^\d{1,20}$/', $unit);
	}

	/**
	 * Whether the address of a link is absolute or starts at the root of the site.
	 *
	 * @param string $url
	 * @return bool
	 */
	public static function valid_url($url)
	{
		return strlen($url) <= 2000 && (bool) preg_match('#^(https?://[^\s"<>]+|/[^\s"<>]*)$#i', $url);
	}

	/**
	 * Reads an entry of the config_text table, through the cache.
	 *
	 * @param string $key
	 * @return string Empty when the entry is missing
	 */
	protected function read($key)
	{
		if ($this->stored === null)
		{
			$this->stored = $this->cache ? $this->cached() : $this->load();
		}

		return isset($this->stored[$key]) ? (string) $this->stored[$key] : '';
	}

	/**
	 * Both entries as the cache keeps them.
	 *
	 * @return array [key => value]
	 */
	protected function cached()
	{
		$stored = $this->cache->get(self::CACHE_KEY);

		if (!is_array($stored))
		{
			$lock = $this->lock();

			// Another page may have read them in the meantime
			$stored = $this->cache->get(self::CACHE_KEY);

			if (!is_array($stored))
			{
				$stored = $this->load();
				$this->cache->put(self::CACHE_KEY, $stored);
			}

			$lock->release();
		}

		return $stored;
	}

	/**
	 * Both entries as they are in the config_text table.
	 *
	 * @return array [key => value]
	 */
	protected function load()
	{
		return $this->config_text->get_array(array(self::KEY, self::MESSAGE_KEY));
	}

	/**
	 * Saves an entry of the config_text table.
	 *
	 * @param string $key
	 * @param string $value
	 * @return void
	 */
	protected function write($key, $value)
	{
		$this->config_text->set($key, $value);
		$this->stored = null;

		if ($this->cache)
		{
			$lock = $this->lock();
			$this->cache->destroy(self::CACHE_KEY);
			$lock->release();
		}
	}

	/**
	 * Lock of the cached entries: a page that read them just before a change does not put them back after it. It has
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
}
