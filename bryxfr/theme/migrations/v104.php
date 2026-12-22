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
 * Theme Editor 1.0.4: sorted the pages of the Bryxfr ACP category alphabetically.
 *
 * Their order now comes from v1016_menu. This migration is empty: it stays because phpBB keeps its name on the boards
 * where it has run.
 */
class v104 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\theme\migrations\v103');
	}
}
