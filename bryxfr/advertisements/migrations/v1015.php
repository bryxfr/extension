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
 * Advertisements 1.0.15: settings of the message about ad blockers. A board that already shows it keeps showing it to
 * its members too. A setting already saved in the ACP is kept.
 */
class v1015 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\advertisements\migrations\v1014_menu');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_advertisements_adblock_members', empty($this->config['bryxfr_advertisements_adblock']) ? 0 : 1)),
			array('config.add', array('bryxfr_advertisements_privacy', 1)),
			array('config_text.add', array('bryxfr_advertisements_message', '')),
		);
	}
}
