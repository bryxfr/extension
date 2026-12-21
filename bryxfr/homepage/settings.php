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
	const BLOCKS = array('welcome', 'links', 'news', 'context');

	/** @var array Layouts */
	const LAYOUTS = array('grid', 'stacked');

	/** @var int Most links in the links block */
	const MAX_LINKS = 20;

	/** @var int Most topics in the news block */
	const MAX_NEWS = 20;

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var array|null */
	protected $settings;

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
			),
			'welcome'	=> $text,
			'links'		=> array('title' => '', 'items' => array()),
			'news'		=> array('title' => '', 'count' => 5),
			'context'	=> $text,
		);
	}

	/**
	 * Settings, completed with the defaults.
	 *
	 * @return array
	 */
	public function get()
	{
		if ($this->settings === null)
		{
			$stored = json_decode((string) $this->config_text->get(self::KEY), true);
			$this->settings = self::merge(self::defaults(), is_array($stored) ? $stored : array());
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
