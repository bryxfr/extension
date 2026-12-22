<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset\migrations;

/**
 * Board Reset 1.0.9: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v109_menu extends v108_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\boardreset\migrations\v108_menu');
	}
}
