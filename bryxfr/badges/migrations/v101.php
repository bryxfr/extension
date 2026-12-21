<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\badges\migrations;

/**
 * Badges and Levels 1.0.2: one full recount of the counters with the new rules (topics in forums that count
 * posts, reactions recounted from the Reactions extension), without notifying the levels it changes.
 */
class v101 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\badges\migrations\v100');
	}

	public function update_data()
	{
		return array(
			array('config.update', array('bryxfr_badges_ready', 0)),
			array('config.update', array('bryxfr_badges_resync_from', 0)),
			array('config.update', array('bryxfr_badges_resync_last', 0)),
		);
	}
}
