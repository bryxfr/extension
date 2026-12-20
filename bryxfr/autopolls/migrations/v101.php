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
 * Automatic Polls 1.0.8: the shared template is declared by a migration; it was only created by the ACP. A board that
 * already saved it keeps it (config_text.add does not replace an existing value).
 */
class v101 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\autopolls\migrations\v100');
	}

	public function update_data()
	{
		return array(
			array('config_text.add', array('hs_feature_autopolls_options', '')),
		);
	}
}
