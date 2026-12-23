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
 * Site Menu 1.0.19: labels no longer in capitals. The setting has a new name, so that the new default value applies
 * as soon as the files are updated, before this migration runs.
 */
class v1019 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\sitemenu\migrations\v1015');
	}

	public function update_data()
	{
		return array(
			array('config.remove', array('bryxfr_sitemenu_capitals')),
			array('config.add', array('bryxfr_sitemenu_uppercase', 0)),
		);
	}
}
