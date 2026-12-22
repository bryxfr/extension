<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu\migrations;

/**
 * Site Menu 1.0.15: settings of the look. A setting already saved in the ACP is kept.
 */
class v1015 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\sitemenu\migrations\v1014_menu');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_sitemenu_dark', 0)),
			array('config.add', array('bryxfr_sitemenu_capitals', 1)),
			array('config.add', array('bryxfr_sitemenu_name', 0)),
		);
	}
}
