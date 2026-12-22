<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\migrations;

/**
 * API key saved from the administration, encrypted.
 */
class v101 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\aiassistant\migrations\v100_menu');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_aiassistant_key', '')),
		);
	}
}
