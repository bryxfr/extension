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
 * Board Reset 1.0.8: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v108_menu extends v107_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\boardreset\migrations\v107_menu');
	}
}
