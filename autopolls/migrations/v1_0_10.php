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
 * Automatic Polls 1.0.10: settings and ACP module renamed with the vendor prefix (bryxfr_autopolls_*).
 *
 * The values of the former hs_* settings are taken over. The list of forums moves to config_text, which has no
 * 255 characters limit.
 */
class v1_0_10 extends \phpbb\db\migration\container_aware_migration
{
	public static function depends_on()
	{
		return array('\bryxfr\autopolls\migrations\v101');
	}

	public function update_data()
	{
		/** @var \phpbb\config\db_text $config_text */
		$config_text = $this->container->get('config_text');

		return array(
			// Settings: new keys with the former values, then removal of the former keys.
			array('config.add', array('bryxfr_autopolls_enabled', (int) ($this->config['hs_feature_autopolls_enabled'] ?? 0))),
			array('config.add', array('bryxfr_autopolls_poll_length', (int) ($this->config['hs_feature_autopolls_poll_length'] ?? 0))),
			array('config.add', array('bryxfr_autopolls_poll_max_options', (int) ($this->config['hs_feature_autopolls_poll_max_options'] ?? 1))),
			array('config.add', array('bryxfr_autopolls_poll_vote_change', (int) ($this->config['hs_feature_autopolls_poll_vote_change'] ?? 0))),
			array('config_text.add', array('bryxfr_autopolls_forum_ids', (string) ($this->config['hs_feature_autopolls_forum_ids'] ?? ''))),
			array('config_text.add', array('bryxfr_autopolls_options', (string) $config_text->get('hs_feature_autopolls_options'))),
			array('config_text.add', array('bryxfr_autopolls_forum_options', (string) ($config_text->get('hs_autopolls_forum_options') ?: '{}'))),

			array('config.remove', array('hs_feature_autopolls_enabled')),
			array('config.remove', array('hs_feature_autopolls_forum_ids')),
			array('config.remove', array('hs_feature_autopolls_poll_length')),
			array('config.remove', array('hs_feature_autopolls_poll_max_options')),
			array('config.remove', array('hs_feature_autopolls_poll_vote_change')),
			array('config_text.remove', array('hs_feature_autopolls_options')),
			array('config_text.remove', array('hs_autopolls_forum_options')),

			// ACP module: former mode and category removed, then added again under the new names.
			array('module.remove', array('acp', 'ACP_AUTOPOLLS_TITLE', v100::legacy_module())),
			array('module.remove', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_AUTOPOLLS_TITLE')),
			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_AUTOPOLLS_TITLE')),
			array('module.add', array('acp', 'ACP_BRYXFR_AUTOPOLLS_TITLE', array(
				'module_basename'	=> '\bryxfr\autopolls\acp\main_module',
				'modes'				=> array('manage'),
			))),
		);
	}
}
