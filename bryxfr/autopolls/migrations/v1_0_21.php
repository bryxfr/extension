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
 * Automatic Polls 1.0.21: sorted the pages of the Bryxfr ACP category alphabetically.
 *
 * Their order now comes from v1_0_26. This migration is empty: it stays because phpBB keeps its name on the boards
 * where it has run.
 */
class v1_0_21 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\autopolls\migrations\v1_0_20');
	}
}
