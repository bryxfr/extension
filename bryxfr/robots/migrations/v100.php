<?php
/**
 *
 * Robots. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\robots\migrations;

/**
 * Robots 1.0.0: settings, list of unwanted crawlers, permission and the ACP module.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_robots_enabled']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_robots_enabled', 1)),
			array('config.add', array('bryxfr_robots_phpbb_rules', 1)),
			array('config.add', array('bryxfr_robots_ai_disallow', 0)),
			array('config.add', array('bryxfr_robots_deny', 0)),
			array('config.add', array('bryxfr_robots_sitemap_ext', 1)),

			// Crawlers of SEO and marketing tools, which bring no visitor to a board
			array('config_text.add', array('bryxfr_robots_blocked', implode("\n", array(
				'AhrefsBot',
				'SemrushBot',
				'MJ12bot',
				'DotBot',
				'BLEXBot',
				'DataForSeoBot',
				'serpstatbot',
				'SeekportBot',
			)))),
			array('config_text.add', array('bryxfr_robots_custom', '')),
			array('config_text.add', array('bryxfr_robots_sitemaps', '')),

			array('permission.add', array('a_bryxfr_robots')),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_FULL')),
				array('permission.permission_set', array('ROLE_ADMIN_FULL', 'a_bryxfr_robots')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_STANDARD')),
				array('permission.permission_set', array('ROLE_ADMIN_STANDARD', 'a_bryxfr_robots')),
			)),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_ROBOTS')),
			array('module.add', array('acp', 'ACP_BRYXFR_ROBOTS', array(
				'module_basename'	=> '\bryxfr\robots\acp\main_module',
				'modes'				=> array('settings'),
			))),
		);
	}
}
