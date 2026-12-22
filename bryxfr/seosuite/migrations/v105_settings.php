<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\migrations;

/**
 * SEO Suite 1.0.5: settings. The meta tags are on at once; the readable addresses, the sitemap and robots.txt change or
 * add public addresses, so they wait for an administrator to turn them on.
 */
class v105_settings extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_seosuite_opengraph']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v33x\v3319');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_seosuite_opengraph', 1)),
			array('config.add', array('bryxfr_seosuite_jsonld', 1)),
			array('config.add', array('bryxfr_seosuite_image', '')),

			array('config.add', array('bryxfr_seosuite_urls_enabled', 0)),
			array('config.add', array('bryxfr_seosuite_urls_rules', 0)),
			array('config.add', array('bryxfr_seosuite_urls_htaccess', '', true)),

			array('config.add', array('bryxfr_seosuite_sitemap_enabled', 0)),
			array('config.add', array('bryxfr_seosuite_sitemap_urls_per_file', 10000)),
			array('config.add', array('bryxfr_seosuite_sitemap_cache_time', 60)),
			array('config.add', array('bryxfr_seosuite_sitemap_generation', 1, true)),

			array('config.add', array('bryxfr_seosuite_robots_enabled', 0)),
			array('config.add', array('bryxfr_seosuite_robots_phpbb_rules', 1)),
			array('config.add', array('bryxfr_seosuite_robots_ai_disallow', 0)),
			array('config.add', array('bryxfr_seosuite_robots_deny', 0)),
			array('config.add', array('bryxfr_seosuite_robots_sitemap_ext', 1)),

			// Crawlers of SEO and marketing tools, which bring no visitor to a board
			array('config_text.add', array('bryxfr_seosuite_robots_blocked', implode("\n", array(
				'AhrefsBot',
				'SemrushBot',
				'MJ12bot',
				'DotBot',
				'BLEXBot',
				'DataForSeoBot',
				'serpstatbot',
				'SeekportBot',
			)))),
			array('config_text.add', array('bryxfr_seosuite_robots_custom', '')),
			array('config_text.add', array('bryxfr_seosuite_robots_sitemaps', '')),
		);
	}
}
