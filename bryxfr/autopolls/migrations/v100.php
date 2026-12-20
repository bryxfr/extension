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
 * Automatic Polls 1.0.0: settings, choices per forum (empty) and ACP module.
 *
 * The settings and module names of this release are renamed by v1_0_10 with the vendor prefix.
 */
class v100 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('hs_feature_autopolls_enabled', 0)),
			array('config.add', array('hs_feature_autopolls_forum_ids', '')),
			array('config.add', array('hs_feature_autopolls_poll_length', 0)),
			array('config.add', array('hs_feature_autopolls_poll_max_options', 1)),
			array('config.add', array('hs_feature_autopolls_poll_vote_change', 0)),
			array('config_text.add', array('hs_autopolls_forum_options', '{}')),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_AUTOPOLLS_TITLE')),
			array('module.add', array('acp', 'ACP_AUTOPOLLS_TITLE', self::legacy_module())),
		);
	}

	/**
	 * ACP mode of this release, given in full: main_info now holds the renamed module.
	 *
	 * @return array
	 */
	public static function legacy_module()
	{
		return array(
			'module_basename'	=> '\\bryxfr\\autopolls\\acp\\main_module',
			'module_langname'	=> 'ACP_AUTOPOLLS_MANAGE',
			'module_mode'		=> 'manage',
			'module_auth'		=> 'ext_bryxfr/autopolls && acl_a_board',
		);
	}
}
