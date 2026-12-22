<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\migrations;

/**
 * Advertisements 1.0.14: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v1014_menu extends v1013_menu
{
	public static function depends_on()
	{
		return array('\bryxfr\advertisements\migrations\v1013_menu');
	}
}
