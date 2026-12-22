<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\migrations;

/**
 * Home Panel 1.0.16: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v1016_menu extends v1015_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\homepage\migrations\v1015_menu');
	}
}
