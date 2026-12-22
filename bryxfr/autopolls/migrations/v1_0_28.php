<?php
/**
 *
 * Automatic Polls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\autopolls\migrations;

/**
 * Automatic Polls 1.0.28: pages of the Bryxfr ACP category put in order again, after a change of acp/menu_order.php.
 */
class v1_0_28 extends v1_0_27
{
	public static function depends_on()
	{
		return array('\bryxfr\autopolls\migrations\v1_0_27');
	}
}
