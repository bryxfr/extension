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
 * Member Toolkit 1.0.6: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v106_menu extends v105_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\membertoolkit\migrations\v105_menu');
	}
}
