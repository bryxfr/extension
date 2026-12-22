<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\bbcodebox\migrations;

/**
 * BBCode Box 1.1.7: takes over the Image Hosting, Mentions and Post Templates extensions.
 *
 * Tables, files, settings, permissions, notifications and addresses keep their names, so that nothing is lost and the
 * images of existing posts still show. The former extensions are then forgotten by phpBB: they can no longer be
 * enabled along with this one, nor have their data deleted. The last setting turns the merged features on.
 */
class v117_merge extends v115
{
	const FORMER_NOTIFICATION = 'bryxfr.mentions.notification.type.mention';
	const NOTIFICATION = 'bryxfr.bbcodebox.notification.type.mention';

	/** @var array Former extensions, with the category their ACP pages had before the shared one */
	const FORMER_EXTENSIONS = array(
		'imagehost'		=> 'ACP_BRYXFR_IMAGEHOST',
		'mentions'		=> '',
		'postmodels'	=> 'ACP_BRYXFR_POSTMODELS',
	);

	public static function depends_on()
	{
		return array('\bryxfr\bbcodebox\migrations\v117_mentions');
	}

	/**
	 * Settings that exist keep their value.
	 */
	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_imagehost_enabled', 1)),
			array('config.add', array('bryxfr_imagehost_file_limit', 2)),
			array('config.add', array('bryxfr_imagehost_user_limit', 50)),
			array('config.add', array('bryxfr_imagehost_board_limit', 1024)),
			array('config.add', array('bryxfr_imagehost_max_side', 2048)),
			array('config.add', array('bryxfr_imagehost_webp', 1)),
			array('config.add', array('bryxfr_imagehost_daily_limit', 100)),

			array('config.add', array('bryxfr_mentions_enabled', 1)),
			array('config.add', array('bryxfr_mentions_min_chars', 2)),
			array('config.add', array('bryxfr_mentions_max_results', 8)),
			array('config.add', array('bryxfr_mentions_per_post', 10)),
			array('config.add', array('bryxfr_mentions_per_hour', 50)),

			array('config.add', array('bryxfr_postmodels_enabled', 1)),

			array('custom', array(array($this, 'take_over_modules'))),
			array('custom', array(array($this, 'take_over_notifications'))),
			array('custom', array(array($this, 'forget_extensions'))),

			array('module.add', array('acp', self::SHARED_CATEGORY, array(
				'module_basename'	=> '\bryxfr\bbcodebox\acp\main_module',
				'modes'				=> array('images', 'models'),
			))),
			array('custom', array(array($this, 'sort_modules'))),

			array('config.add', array('bryxfr_bbcodebox_merged', 1)),
		);
	}

	/**
	 * Removes the ACP pages of the former extensions, replaced by those of this one, and their category once empty.
	 *
	 * @return void
	 */
	public function take_over_modules()
	{
		/** @var \phpbb\module\module_manager $module_manager */
		$module_manager = $this->container->get('module.manager');

		foreach (self::FORMER_EXTENSIONS as $name => $category)
		{
			$this->delete_modules($module_manager, array('module_basename' => '\bryxfr\\' . $name . '\acp\main_module'));

			if ($category !== '')
			{
				$this->delete_modules($module_manager, array(
					'module_basename'	=> '',
					'module_langname'	=> $category,
				));
			}
		}

		$module_manager->remove_cache_file('acp');
	}

	/**
	 * Deletes the ACP modules that have these values, except the categories that still hold pages.
	 *
	 * @param \phpbb\module\module_manager	$module_manager
	 * @param array							$values		Column => value
	 * @return void
	 */
	protected function delete_modules(\phpbb\module\module_manager $module_manager, array $values)
	{
		$values['module_class'] = 'acp';

		$sql = 'SELECT module_id, left_id, right_id
			FROM ' . $this->table_prefix . 'modules
			WHERE ' . $this->db->sql_build_array('SELECT', $values);
		$result = $this->db->sql_query($sql);
		$modules = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		foreach ($modules as $module)
		{
			if ((int) $module['right_id'] === (int) $module['left_id'] + 1)
			{
				$module_manager->delete_module((int) $module['module_id'], 'acp');
			}
		}
	}

	/**
	 * Notifications already sent, and the choices of the members, go on under the notification type of this extension.
	 *
	 * @return void
	 */
	public function take_over_notifications()
	{
		$tables = array(
			'notification_types'	=> 'notification_type_name',
			'user_notifications'	=> 'item_type',
		);

		$sql = 'SELECT notification_type_id
			FROM ' . $this->table_prefix . "notification_types
			WHERE notification_type_name = '" . $this->db->sql_escape(self::FORMER_NOTIFICATION) . "'";
		$result = $this->db->sql_query($sql);
		$former_type = (int) $this->db->sql_fetchfield('notification_type_id');
		$this->db->sql_freeresult($result);

		if ($former_type)
		{
			// phpBB records a type as soon as its files are there: this empty one leaves its place to the former one
			$sql = 'DELETE FROM ' . $this->table_prefix . "notification_types
				WHERE notification_type_name = '" . $this->db->sql_escape(self::NOTIFICATION) . "'";
			$this->db->sql_query($sql);
		}

		foreach ($tables as $table => $column)
		{
			$sql = 'UPDATE ' . $this->table_prefix . $table . '
				SET ' . $column . " = '" . $this->db->sql_escape(self::NOTIFICATION) . "'
				WHERE " . $column . " = '" . $this->db->sql_escape(self::FORMER_NOTIFICATION) . "'";
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Removes the former extensions and their migrations from the lists of phpBB. Their data now belongs to this one.
	 *
	 * @return void
	 */
	public function forget_extensions()
	{
		$names = array_keys(self::FORMER_EXTENSIONS);
		$extensions = $migrations = array();

		foreach ($names as $name)
		{
			$extensions[] = 'bryxfr/' . $name;
		}

		$sql = 'SELECT migration_name
			FROM ' . $this->table_prefix . 'migrations';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			if (preg_match('#^\\\\?bryxfr\\\\(?:' . implode('|', $names) . ')\\\\#', $row['migration_name']))
			{
				$migrations[] = $row['migration_name'];
			}
		}
		$this->db->sql_freeresult($result);

		$sql = 'DELETE FROM ' . $this->table_prefix . 'ext
			WHERE ' . $this->db->sql_in_set('ext_name', $extensions);
		$this->db->sql_query($sql);

		if ($migrations)
		{
			$sql = 'DELETE FROM ' . $this->table_prefix . 'migrations
				WHERE ' . $this->db->sql_in_set('migration_name', $migrations);
			$this->db->sql_query($sql);
		}
	}
}
