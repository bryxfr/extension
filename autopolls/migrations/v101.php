<?php

/**
 * Sondages automatiques : modèle global (hs_feature_autopolls_options) déclaré par migration. Il était seulement créé par
 * l'ACP ; une installation déjà réglée garde son modèle (config_text.add ne remplace pas une valeur existante).
 */
namespace bryxfr\autopolls\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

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
