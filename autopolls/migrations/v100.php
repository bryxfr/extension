<?php

/**
 * Sondages automatiques : réglages (noms propres à la fonctionnalité), options par forum (hs_autopolls_forum_options, vides)
 * et module ACP. Les options sont enregistrées par l'ACP.
 */
namespace bryxfr\autopolls\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

class v100 extends \phpbb\db\migration\container_aware_migration
{
	use \bryxfr\autopolls\db\modules;

	public static function depends_on()
	{
		return array('\\phpbb\\db\\migration\\data\\v33x\\v3319');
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
			array('custom', array(array($this, 'modules_add'), array('acp', 'ACP_CAT_DOT_MODS', 'ACP_AUTOPOLLS_TITLE', array('manage')))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'modules_remove'), array('acp', 'ACP_AUTOPOLLS_TITLE'))),
			array('config_text.remove', array('hs_feature_autopolls_options')),
			array('config_text.remove', array('hs_feature_autopolls_options_translations')),
		);
	}
}
