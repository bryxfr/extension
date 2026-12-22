<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu\acp;

use bryxfr\sitemenu\menu;

/**
 * Settings of the look of the menu
 */
class look_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_SITEMENU_LOOK_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function load()
	{
		parent::load();

		// The settings work before the migration that adds them has run
		foreach (menu::SETTINGS as $name => $default)
		{
			if (!isset($this->config[$name]))
			{
				$this->config->set($name, $default);
			}
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		$settings = array('legend_bar' => 'ACP_BRYXFR_SITEMENU_PARENT_NONE');

		foreach (array_keys(menu::SETTINGS) as $name)
		{
			$settings[$name] = $this->yes_no('ACP_' . strtoupper($name));
		}

		return $settings;
	}
}
