<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\migrations;

use bryxfr\aiassistant\answers;

/**
 * Choice of the answers for all the forums and forum by forum, and kinds of topics. The former choices are kept.
 */
class v102 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\aiassistant\migrations\v101');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_aiassistant_answers', answers::pack_former($this->config, $this->db))),
			array('config_text.add', array('bryxfr_aiassistant_topics', '')),

			// 0 used to mean never: this is now a choice of each forum.
			array('if', array(
				!$this->config['bryxfr_aiassistant_answer_delay'],
				array('config.update', array('bryxfr_aiassistant_answer_delay', 24)),
			)),

			array('config.remove', array('bryxfr_aiassistant_talk_forum')),
			array('config.remove', array('bryxfr_aiassistant_answer_forums')),
		);
	}
}
