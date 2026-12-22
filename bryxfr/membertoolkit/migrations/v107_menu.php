<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\migrations;

/**
 * Member Toolkit 1.0.7: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v107_menu extends v106_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\membertoolkit\migrations\v106_menu');
	}
}
