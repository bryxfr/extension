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
			$this->container->get('notification_manager')->purge_notifications(self::NOTIFICATION_TYPE);

			// phpBB keeps the members' choices for the type: they are removed with the rest
			$db = $this->container->get('dbal.conn');
			$sql = 'DELETE FROM ' . $this->container->getParameter('core.table_prefix') . "user_notifications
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
