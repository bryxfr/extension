<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\migrations;

/**
 * Theme Editor 1.0.21: entry of the periods during which a theme takes the place of the usual one.
 */
class v1021 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\theme\migrations\v1019_menu');
	}

	public function update_data()
	{
		return array(
			array('config_text.add', array('bryxfr_theme_schedule', '')),
		);
	}
}
