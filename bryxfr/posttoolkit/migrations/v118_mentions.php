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
 * Post Toolkit 1.1.8: mentions. Settings and permission.
 */
class v118_mentions extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_posttoolkit_mentions_enabled']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\posttoolkit\migrations\v118_models');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_posttoolkit_mentions_enabled', 1)),
			array('config.add', array('bryxfr_posttoolkit_mentions_min_chars', 2)),
			array('config.add', array('bryxfr_posttoolkit_mentions_max_results', 8)),
			array('config.add', array('bryxfr_posttoolkit_mentions_per_post', 10)),
			array('config.add', array('bryxfr_posttoolkit_mentions_per_hour', 50)),

			array('permission.add', array('u_bryxfr_posttoolkit_mentions')),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_STANDARD')),
				array('permission.permission_set', array('ROLE_USER_STANDARD', 'u_bryxfr_posttoolkit_mentions')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_FULL')),
				array('permission.permission_set', array('ROLE_USER_FULL', 'u_bryxfr_posttoolkit_mentions')),
			)),
			array('permission.permission_set', array('REGISTERED', 'u_bryxfr_posttoolkit_mentions', 'group')),
		);
	}
}
