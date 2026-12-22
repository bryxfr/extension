<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin\migrations;

/**
 * Recycle Bin 1.0.10: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v1010_menu extends v109_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\recyclebin\migrations\v109_menu');
	}
}
