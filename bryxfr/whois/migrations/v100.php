<?php
/**
 *
 * Whois. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\whois\migrations;

/**
 * Whois 1.0.0: lookup limits and the permission for users who are neither administrators nor moderators.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_whois_user_limit']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_whois_user_limit', 30)),
			array('config.add', array('bryxfr_whois_board_limit', 300)),
			array('permission.add', array('u_bryxfr_whois')),
		);
	}
}
