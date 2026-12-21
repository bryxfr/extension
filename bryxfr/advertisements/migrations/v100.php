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
 * Advertisements 1.0.0: settings, places and the ACP module. Nothing shows before an advertisement is set.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_advertisements_enabled']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_advertisements_enabled', 1)),
			array('config.add', array('bryxfr_advertisements_client', '')),
			array('config.add', array('bryxfr_advertisements_members', 1)),
			array('config.add', array('bryxfr_advertisements_hide_groups', '')),
			array('config.add', array('bryxfr_advertisements_list_every', 5)),
			array('config.add', array('bryxfr_advertisements_adblock', 0)),
			array('config_text.add', array('bryxfr_advertisements_slots', '')),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_ADVERTISEMENTS')),
			array('module.add', array('acp', 'ACP_BRYXFR_ADVERTISEMENTS', array(
				'module_basename'	=> '\bryxfr\advertisements\acp\main_module',
				'modes'				=> array('settings'),
			))),
		);
	}
}
