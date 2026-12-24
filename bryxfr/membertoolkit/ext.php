<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit;

/**
 * Extension base: enables, disables and purges the notification types with the extension.
 */
class ext extends \phpbb\extension\base
{
	/** @var string Notification type of the levels */
	public const LEVEL_NOTIFICATION = 'bryxfr.membertoolkit.notification.type.level';

	/** @var string Notification type of the reactions */
	public const REACTION_NOTIFICATION = 'bryxfr.membertoolkit.notification.type.reaction';

	/** @var string Method of phpBB that tells the members on the board, without any message sent */
	public const BOARD_METHOD = 'notification.method.board';

	/** @var array Every notification type */
	public const NOTIFICATION_TYPES = array(
		self::LEVEL_NOTIFICATION,
		self::REACTION_NOTIFICATION,
	);

	/**
	 * Requires phpBB 3.3.2 or later (role_exists in the migrations) and PHP 7.2 or later. The GD extension of PHP is
	 * only needed to resize the avatars that are sent: without it, this feature stays off and the others work.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.2', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}

	/**
	 * Enable: the notifications come last, once the migrations have run.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function enable_step($old_state)
	{
		$this->load_page_names();
		$state = parent::enable_step($old_state);

		if ($state === false)
		{
			$notifications = $this->container->get('notification_manager');

			foreach (self::NOTIFICATION_TYPES as $type)
			{
				$notifications->enable_notifications($type);
			}
		}

		return $this->purge_cache($state);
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

		return $this->purge_cache(parent::disable_step($old_state));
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

		$this->load_page_names();
		return $this->purge_cache(parent::purge_step($old_state));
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

	/**
	 * Purges the cache of the board after the last step: what the extension kept there goes, with its services and its
	 * templates. On the command line phpBB leaves them, and the pages of the board would stop.
	 *
	 * @param mixed $state State given by phpBB, false after the last step
	 * @return mixed The same state
	 */
	protected function purge_cache($state)
	{
		if ($state === false)
		{
			$this->container->get('cache')->purge();
		}

		return $state;
	}

	/**
	 * Names of the ACP pages, so that the admin log shows them instead of their language keys.
	 *
	 * @return void
	 */
	protected function load_page_names()
	{
		$language = $this->container->get('language');

		if (!$language->is_set('ACP_BRYXFR_MEMBERTOOLKIT'))
		{
			$language->add_lang('info_acp_membertoolkit', $this->extension_name);
		}
	}
}
