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
 * Whois 1.0.7: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v107_menu extends v106_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\whois\migrations\v106_menu');
	}
}
