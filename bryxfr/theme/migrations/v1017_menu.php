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
 * Theme Editor 1.0.17: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v1017_menu extends v1016_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\theme\migrations\v1016_menu');
	}
}
