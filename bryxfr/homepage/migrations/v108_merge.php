<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\migrations;

/**
 * Home Panel 1.0.8: takes over the Activity Overview extension.
 *
 * Tables, settings and permission keep their names, so that nothing is lost. When the former extension was enabled,
 * its block goes on at the same place, under the statistics of the board index. The former extension is then
 * forgotten by phpBB: it can no longer be enabled along with this one, nor have its data deleted. The last setting
 * turns the activity block on.
 */
class v108_merge extends \phpbb\db\migration\container_aware_migration
{
	const FORMER_EXTENSION = 'bryxfr/activity24hours';
	const SETTINGS = 'bryxfr_homepage_settings';

	public static function depends_on()
	{
		return array('\bryxfr\homepage\migrations\v108_visits');
	}

	/**
	 * Settings that exist keep their value.
	 */
	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_activity24hours_salt', '', true)),
			array('config.add', array('bryxfr_activity24hours_salt_day', '', true)),

			array('custom', array(array($this, 'take_over_block'))),
			array('custom', array(array($this, 'forget_extension'))),

			array('config.add', array('bryxfr_homepage_activity', 1)),
		);
	}

	/**
	 * Enables the activity block under the statistics when the former extension was enabled.
	 *
	 * @return void
	 */
	public function take_over_block()
	{
		$sql = 'SELECT ext_active
			FROM ' . $this->table_prefix . "ext
			WHERE ext_name = '" . $this->db->sql_escape(self::FORMER_EXTENSION) . "'";
		$result = $this->db->sql_query($sql);
		$active = (bool) $this->db->sql_fetchfield('ext_active');
		$this->db->sql_freeresult($result);

		if (!$active)
		{
			return;
		}

		/** @var \phpbb\config\db_text $config_text */
		$config_text = $this->container->get('config_text');

		$settings = json_decode((string) $config_text->get(self::SETTINGS), true);
		$settings = is_array($settings) ? $settings : array();
		$settings['blocks']['activity'] = array('enabled' => true, 'order' => 5);
		$settings['activity'] = array('title' => '', 'place' => 'statistics');

		$config_text->set(self::SETTINGS, json_encode($settings));
	}

	/**
	 * Removes the former extension, its migrations and its first record settings. Its data now belongs to this one.
	 *
	 * @return void
	 */
	public function forget_extension()
	{
		$sql = 'DELETE FROM ' . $this->table_prefix . "ext
			WHERE ext_name = '" . $this->db->sql_escape(self::FORMER_EXTENSION) . "'";
		$this->db->sql_query($sql);

		$migrations = array();

		$sql = 'SELECT migration_name
			FROM ' . $this->table_prefix . 'migrations';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			if (preg_match('#^\\\\?bryxfr\\\\activity24hours\\\\#', $row['migration_name']))
			{
				$migrations[] = $row['migration_name'];
			}
		}
		$this->db->sql_freeresult($result);

		if ($migrations)
		{
			$sql = 'DELETE FROM ' . $this->table_prefix . 'migrations
				WHERE ' . $this->db->sql_in_set('migration_name', $migrations);
			$this->db->sql_query($sql);
		}

		foreach (array('record', 'record_time', 'record_period') as $name)
		{
			$this->config->delete('bryxfr_activity24hours_' . $name);
		}
	}
}
