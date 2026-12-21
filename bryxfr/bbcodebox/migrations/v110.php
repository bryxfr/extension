<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\bbcodebox\migrations;

/**
 * 1.1.0: WYSIWYG editor (SCEditor), on by default.
 */
class v110 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_bbcodebox_editor']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\bbcodebox\migrations\v100');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_bbcodebox_editor', 1)),
		);
	}
}
