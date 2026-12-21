<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\migrations;

/**
 * Advertisements 1.0.1: views and clicks of the image advertisements, counted when the setting is on.
 */
class v101 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_advertisements_stats']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\advertisements\migrations\v100');
	}

	public function update_data()
	{
		$data = array(
			array('config.add', array('bryxfr_advertisements_stats', 0)),
		);

		// Dynamic settings: changed at each view without emptying the cache of the settings
		foreach (array('top', 'bottom', 'post', 'list') as $place)
		{
			$data[] = array('config.add', array('bryxfr_advertisements_views_' . $place, 0, true));
			$data[] = array('config.add', array('bryxfr_advertisements_clicks_' . $place, 0, true));
		}

		return $data;
	}
}
