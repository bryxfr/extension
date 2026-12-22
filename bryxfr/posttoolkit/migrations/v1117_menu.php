<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\migrations;

/**
 * Post Toolkit 1.1.17: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v1117_menu extends v1116_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\posttoolkit\migrations\v1116_menu');
	}
}
