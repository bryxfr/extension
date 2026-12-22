<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\badges\migrations;

use bryxfr\badges\ext;
use bryxfr\badges\features;

/**
 * Badges and Levels 1.0.4: takes over the Reactions extension, and one switch per feature.
 *
 * Table, settings, permission and addresses keep their names, so that nothing is lost. The former extension is then
 * forgotten by phpBB: it can no longer be enabled along with this one, nor have its data deleted.
 */
class v104_merge extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\badges\migrations\v104_reactions');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'take_over_notifications'))),
			array('custom', array(array($this, 'take_over_extension'))),
			array('config.add', array(features::LEVELS, 1)),
		);
	}

	public function revert_data()
	{
		return array(
			array('config.remove', array(features::REACTIONS)),
		);
	}

	/**
	 * Notifications already sent, and the choices of the members, go on under the notification type of this extension.
	 *
	 * @return void
	 */
	public function take_over_notifications()
	{
		$types_table = $this->table_prefix . 'notification_types';

		$sql = 'SELECT notification_type_id
			FROM ' . $types_table . "
			WHERE notification_type_name = '" . $this->db->sql_escape(features::FORMER_NOTIFICATION) . "'";
		$result = $this->db->sql_query($sql);
		$former_type = (int) $this->db->sql_fetchfield('notification_type_id');
		$this->db->sql_freeresult($result);

		if ($former_type)
		{
			// phpBB records a type as soon as its files are there: this empty one leaves its place to the former one
			$sql = 'DELETE FROM ' . $types_table . "
				WHERE notification_type_name = '" . $this->db->sql_escape(ext::REACTION_NOTIFICATION) . "'";
			$this->db->sql_query($sql);
		}

		$columns = array(
			$types_table								=> 'notification_type_name',
			$this->table_prefix . 'user_notifications'	=> 'item_type',
		);

		foreach ($columns as $table => $column)
		{
			$sql = 'UPDATE ' . $table . '
				SET ' . $column . " = '" . $this->db->sql_escape(ext::REACTION_NOTIFICATION) . "'
				WHERE " . $column . " = '" . $this->db->sql_escape(features::FORMER_NOTIFICATION) . "'";
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Removes the former extension and its migrations from the lists of phpBB, then turns the reactions on or off, as
	 * they were on this board.
	 *
	 * @return void
	 */
	public function take_over_extension()
	{
		$enabled = $this->reactions_expected();
		$migrations = array();

		$sql = 'SELECT migration_name
			FROM ' . $this->table_prefix . 'migrations';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			if (strpos(ltrim($row['migration_name'], '\\'), 'bryxfr\\reactions\\') === 0)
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

		$sql = 'DELETE FROM ' . $this->table_prefix . "ext
			WHERE ext_name = '" . $this->db->sql_escape(features::FORMER_EXTENSION) . "'";
		$this->db->sql_query($sql);

		$this->config->set(features::REACTIONS, (int) $enabled);
	}

	/**
	 * Whether members should be able to react: yes on a new installation or when the former extension was enabled, no
	 * when it was disabled or missing on a board that already had the badges.
	 *
	 * @return bool
	 */
	protected function reactions_expected()
	{
		$sql = 'SELECT ext_active
			FROM ' . $this->table_prefix . "ext
			WHERE ext_name = '" . $this->db->sql_escape(features::FORMER_EXTENSION) . "'";
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if ($row)
		{
			return (bool) $row['ext_active'];
		}

		// The first recount of the members is over: the badges were there before this version
		return empty($this->config['bryxfr_badges_resync_last']);
	}
}
