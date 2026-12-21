<?php
/**
 *
 * SEO Meta. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seometa\migrations;

/**
 * SEO Meta 1.0.0: settings.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_seometa_opengraph']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_seometa_opengraph', 1)),
			array('config.add', array('bryxfr_seometa_jsonld', 1)),
			array('config.add', array('bryxfr_seometa_image', '')),
		);
	}
}
