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
 * Advertisement places and their settings, kept as JSON in the config_text table, and the checks of the values.
 */
class slots
{
	/** @var string Prefix of the settings */
	const CONFIG_PREFIX = 'bryxfr_advertisements_';

	/** @var string Name of the config_text entry */
	const KEY = 'bryxfr_advertisements_slots';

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

	/** @var array|null */
	protected $slots;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\db_text $config_text
	 */
	public function __construct(\phpbb\config\db_text $config_text)
	{
		$this->config_text = $config_text;
	}

	/**
	 * Empty settings of a place.
	 *
	 * @return array
	 */
	public static function blank()
	{
		return array(
			'source'	=> 'none',
			'unit'		=> '',
			'desktop'	=> '',
			'mobile'	=> '',
			'link'		=> '',
			'alt'		=> '',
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
			$stored = json_decode((string) $this->config_text->get(self::KEY), true);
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
		$this->config_text->set(self::KEY, json_encode($slots));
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
	 * Whether an address is absolute (HTTPS for images) or starts at the root of the site.
	 *
	 * @param string	$url
	 * @param bool		$image
	 * @return bool
	 */
	public static function valid_url($url, $image)
	{
		$schemes = $image ? 'https://' : 'https?://';

		return strlen($url) <= 2000 && (bool) preg_match('#^(' . $schemes . '[^\s"<>]+|/[^\s"<>]*)$#i', $url);
	}
}
