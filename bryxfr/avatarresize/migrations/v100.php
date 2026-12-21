<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\avatarresize\migrations;

/**
 * Avatar Resize 1.0.0: settings.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_avatarresize_quality']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_avatarresize_quality', 85)),
			array('config.add', array('bryxfr_avatarresize_strip', 1)),
			array('config.add', array('bryxfr_avatarresize_max_megapixels', 40)),
			array('config.add', array('bryxfr_avatarresize_max_upload', 8192)),
		);
	}
}
