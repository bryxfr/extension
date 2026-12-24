<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit;

/**
 * Which BBCodes are offered, and to which groups. Kept as JSON in config_text.
 *
 * {"disabled": ["fx"], "groups": {"mod": [4, 5]}}: a BBCode with groups is kept for members of these groups.
 */
class settings
{
	/** @var string config_text name */
	const NAME = 'bryxfr_posttoolkit_settings';

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var array|null */
	protected $settings;

	/** @var array BBCodes offered to everyone on this page */
	protected $offered = array();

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
	 * The settings, with every key present.
	 *
	 * @return array
	 */
	public function get()
	{
		if ($this->settings === null)
		{
			$settings = json_decode((string) $this->config_text->get(self::NAME), true);
			$this->settings = self::clean(is_array($settings) ? $settings : array());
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
		$this->settings = self::clean($settings);
		$this->config_text->set(self::NAME, json_encode($this->settings));
	}

	/**
	 * Offers some BBCodes on this page, whatever the settings.
	 *
	 * @param array $names
	 * @return void
	 */
	public function offer(array $names)
	{
		$this->offered = $names;
	}

	/**
	 * Whether a BBCode is offered to a member of these groups.
	 *
	 * @param string	$name
	 * @param array		$group_ids
	 * @return bool
	 */
	public function allowed($name, array $group_ids)
	{
		if (in_array($name, $this->offered, true))
		{
			return true;
		}

		$settings = $this->get();
		$name = definitions::owner($name);

		if (in_array($name, $settings['disabled'], true))
		{
			return false;
		}

		return empty($settings['groups'][$name]) || (bool) array_intersect($settings['groups'][$name], $group_ids);
	}

	/**
	 * Forgets a deleted group. A BBCode kept for this group alone is turned off, not offered to everyone.
	 *
	 * @param int $group_id
	 * @return void
	 */
	public function forget_group($group_id)
	{
		$settings = $this->get();

		foreach ($settings['groups'] as $name => $group_ids)
		{
			$settings['groups'][$name] = array_diff($group_ids, array((int) $group_id));

			if (!$settings['groups'][$name])
			{
				$settings['disabled'][] = $name;
			}
		}

		$this->set($settings);
	}

	/**
	 * Keeps known BBCodes and group IDs only.
	 *
	 * @param array $settings
	 * @return array
	 */
	protected static function clean(array $settings)
	{
		$names = array_keys(definitions::main());
		$clean = array('disabled' => array(), 'groups' => array());

		if (isset($settings['disabled']) && is_array($settings['disabled']))
		{
			$clean['disabled'] = array_values(array_intersect($names, $settings['disabled']));
		}

		if (isset($settings['groups']) && is_array($settings['groups']))
		{
			foreach ($settings['groups'] as $name => $group_ids)
			{
				$group_ids = array_values(array_filter(array_map('intval', (array) $group_ids)));
				if ($group_ids && in_array($name, $names, true))
				{
					$clean['groups'][$name] = $group_ids;
				}
			}
		}

		return $clean;
	}
}
