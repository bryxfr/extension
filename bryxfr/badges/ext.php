<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\badges;

/**
 * Extension base: enables, disables and purges the notification types with the extension.
 */
class ext extends \phpbb\extension\base
{
	/** @var string Notification type of the levels */
	const NOTIFICATION_TYPE = 'bryxfr.badges.notification.type.level';

	/** @var string Notification type of the reactions */
	const REACTION_NOTIFICATION = 'bryxfr.badges.notification.type.reaction';

	/** @var array Every notification type */
	const NOTIFICATION_TYPES = array(
		self::NOTIFICATION_TYPE,
		self::REACTION_NOTIFICATION,
	);

	/**
	 * Requires phpBB 3.3.0 or later and PHP 7.2 or later.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}

	/**
	 * Enable: the notifications come last, once the migrations gave them their type.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function enable_step($old_state)
	{
		$state = parent::enable_step($old_state);

		if ($state === false)
		{
			$notifications = $this->container->get('notification_manager');

			foreach (self::NOTIFICATION_TYPES as $type)
			{
				$notifications->enable_notifications($type);
			}
		}

		return $state;
	}

	/**
	 * {@inheritdoc}
	 */
	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$notifications = $this->container->get('notification_manager');

			foreach (self::NOTIFICATION_TYPES as $type)
			{
				$notifications->disable_notifications($type);
			}

			return 'notification';
		}

		return parent::disable_step($old_state);
	}

	/**
	 * Removes the notifications, then the data, then what the extension kept in the cache of the board.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			foreach (self::NOTIFICATION_TYPES as $type)
			{
				$this->purge_notifications($type);
			}

			return 'notification';
		}

		$state = parent::purge_step($old_state);

		if ($state === false)
		{
			$this->container->get('cache')->purge();
		}

		return $state;
	}

	/**
	 * Notifications of a type, with the e-mails already sent and the choices of the members, which phpBB keeps.
	 *
	 * @param string $type
	 * @return void
	 */
	protected function purge_notifications($type)
	{
		$db = $this->container->get('dbal.conn');
		$table_prefix = $this->container->getParameter('core.table_prefix');

		// Only the ID of the type tells its e-mails apart
		$sql = 'SELECT notification_type_id
			FROM ' . $table_prefix . "notification_types
			WHERE notification_type_name = '" . $db->sql_escape($type) . "'";
		$result = $db->sql_query($sql);
		$type_id = (int) $db->sql_fetchfield('notification_type_id');
		$db->sql_freeresult($result);

		if ($type_id)
		{
			$sql = 'DELETE FROM ' . $table_prefix . 'notification_emails
				WHERE notification_type_id = ' . (int) $type_id;
			$db->sql_query($sql);
		}

		$this->container->get('notification_manager')->purge_notifications($type);

		$sql = 'DELETE FROM ' . $table_prefix . "user_notifications
			WHERE item_type = '" . $db->sql_escape($type) . "'";
		$db->sql_query($sql);
	}
}
