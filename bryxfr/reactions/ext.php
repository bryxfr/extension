<?php
/**
 *
 * Reactions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\reactions;

/**
 * Extension base: enables, disables and purges the notification type with the extension.
 */
class ext extends \phpbb\extension\base
{
	/** @var string Notification type */
	const NOTIFICATION_TYPE = 'bryxfr.reactions.notification.type.reaction';

	/**
	 * Requires phpBB 3.3.0 or later and PHP 7.2 or later. Cannot be enabled once Badges and Levels 1.0.4 took over
	 * its data.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return !isset($config['bryxfr_reactions_enabled']) && phpbb_version_compare($config['version'], '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}

	/**
	 * {@inheritdoc}
	 */
	public function enable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('notification_manager')->enable_notifications(self::NOTIFICATION_TYPE);

			return 'notification';
		}

		return parent::enable_step($old_state);
	}

	/**
	 * {@inheritdoc}
	 */
	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('notification_manager')->disable_notifications(self::NOTIFICATION_TYPE);

			return 'notification';
		}

		return parent::disable_step($old_state);
	}

	/**
	 * {@inheritdoc}
	 */
	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$db = $this->container->get('dbal.conn');
			$table_prefix = $this->container->getParameter('core.table_prefix');

			// phpBB keeps the e-mails already sent for the type, which only its id tells apart
			$sql = 'SELECT notification_type_id
				FROM ' . $table_prefix . "notification_types
				WHERE notification_type_name = '" . $db->sql_escape(self::NOTIFICATION_TYPE) . "'";
			$result = $db->sql_query($sql);
			$type_id = (int) $db->sql_fetchfield('notification_type_id');
			$db->sql_freeresult($result);

			if ($type_id)
			{
				$sql = 'DELETE FROM ' . $table_prefix . 'notification_emails
					WHERE notification_type_id = ' . (int) $type_id;
				$db->sql_query($sql);
			}

			$this->container->get('notification_manager')->purge_notifications(self::NOTIFICATION_TYPE);

			// phpBB keeps the members' choices for the type: they are removed with the rest
			$sql = 'DELETE FROM ' . $table_prefix . "user_notifications
				WHERE item_type = '" . $db->sql_escape(self::NOTIFICATION_TYPE) . "'";
			$db->sql_query($sql);

			return 'notification';
		}

		$state = parent::purge_step($old_state);

		// What the extension kept in the cache of the board goes with the rest of its data
		if ($state === false)
		{
			$this->container->get('cache')->purge();
		}

		return $state;
	}
}
