<?php
/**
 *
 * Sitemap. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemap\migrations;

/**
 * Sitemap 1.0.0: settings.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_sitemap_urls_per_file']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_sitemap_urls_per_file', 10000)),
			array('config.add', array('bryxfr_sitemap_cache_time', 60)),
			array('config.add', array('bryxfr_sitemap_generation', 1, true)),
		);
	}
}
