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
 * SEO Meta 1.0.3: readable addresses, sitemap and robots.txt, taken over from the former SEO Urls, Sitemap and Robots
 * extensions.
 *
 * The settings keep their names, so nothing is copied and nothing can be lost on the way. The former extensions are
 * taken off phpBB's list, which leaves no way to delete that data through them. A feature is on afterwards only when
 * its former extension was enabled: public addresses never change by themselves.
 */
class v103_settings extends \phpbb\db\migration\migration
{
	/** @var array Former extension => setting that turns its feature on */
	const FORMER = array(
		'bryxfr/robots'		=> 'bryxfr_robots_enabled',
		'bryxfr/seourls'	=> 'bryxfr_seourls_enabled',
		'bryxfr/sitemap'	=> 'bryxfr_sitemap_enabled',
	);

	public static function depends_on()
	{
		return array('\bryxfr\seometa\migrations\v103_pages');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'take_over'))),

			// Settings already there are left as they are
			array('config.add', array('bryxfr_seourls_enabled', 0)),
			array('config.add', array('bryxfr_seourls_rules', 0)),
			array('config.add', array('bryxfr_seourls_htaccess', '', true)),

			array('config.add', array('bryxfr_sitemap_enabled', 0)),
			array('config.add', array('bryxfr_sitemap_urls_per_file', 10000)),
			array('config.add', array('bryxfr_sitemap_cache_time', 60)),
			array('config.add', array('bryxfr_sitemap_generation', 1, true)),

			array('config.add', array('bryxfr_robots_enabled', 0)),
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
		);
	}

	/**
	 * Turn on the features whose former extension is enabled, then take the former extensions off phpBB's list,
	 * together with their migrations.
	 *
	 * @return void
	 */
	public function take_over()
	{
		$sql = 'SELECT ext_name, ext_active
			FROM ' . $this->table_prefix . 'ext
			WHERE ' . $this->db->sql_in_set('ext_name', array_keys(self::FORMER));
		$result = $this->db->sql_query($sql);
		$active = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$active[$row['ext_name']] = (bool) $row['ext_active'];
		}
		$this->db->sql_freeresult($result);

		foreach (self::FORMER as $name => $setting)
		{
			if (empty($active[$name]))
			{
				$this->config->set($setting, 0);
			}
			else if (!isset($this->config[$setting]))
			{
				// Robots already has this setting: its value is kept
				$this->config->set($setting, 1);
			}
		}

		if (empty($active['bryxfr/robots']))
		{
			// Neither does a disabled extension refuse crawlers
			$this->config->set('bryxfr_robots_deny', 0);
		}

		$sql = 'SELECT migration_name
			FROM ' . $this->table_prefix . 'migrations
			WHERE migration_name ' . $this->db->sql_like_expression($this->db->get_any_char() . 'bryxfr' . $this->db->get_any_char());
		$result = $this->db->sql_query($sql);
		$migrations = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$parts = explode('\\', ltrim($row['migration_name'], '\\'));

			if (isset($parts[1], self::FORMER[$parts[0] . '/' . $parts[1]]))
			{
				$migrations[] = $row['migration_name'];
			}
		}
		$this->db->sql_freeresult($result);

		if ($migrations)
		{
			$this->db->sql_query('DELETE FROM ' . $this->table_prefix . 'migrations
				WHERE ' . $this->db->sql_in_set('migration_name', $migrations));
		}

		$this->db->sql_query('DELETE FROM ' . $this->table_prefix . 'ext
			WHERE ' . $this->db->sql_in_set('ext_name', array_keys(self::FORMER)));
	}
}
