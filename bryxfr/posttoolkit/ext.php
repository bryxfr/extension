<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit;

/**
 * Extension base: enables, disables and purges the notification type of the mentions with the extension.
 */
class ext extends \phpbb\extension\base
{
	/** @var string Notification type of the mentions */
	const NOTIFICATION_TYPE = 'bryxfr.posttoolkit.notification.type.mention';

	/**
	 * Requires phpBB 3.3.2 or later (role_exists in the migrations) and PHP 7.2 or later.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.2', '>=') && phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}

	/**
	 * Enable: names of the ACP pages loaded before the migrations add them. The notifications come last, once the
	 * migrations gave them their type.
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
			$this->container->get('notification_manager')->enable_notifications(self::NOTIFICATION_TYPE);
		}

		return $this->purge_cache($state);
	}

	/**
	 * Disable: phpBB must not look for a notification type that is no longer there.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('notification_manager')->disable_notifications(self::NOTIFICATION_TYPE);

			return 'notification';
		}

		return $this->purge_cache(parent::disable_step($old_state));
	}

	/**
	 * Removes the notifications of the mentions, then the data, then what the extension kept in the cache of the board.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$this->purge_notifications();

			return 'notification';
		}

		$this->load_page_names();

		return $this->purge_cache(parent::purge_step($old_state));
	}

	/**
	 * Notifications of the mentions, with the e-mails already sent and the choices of the members, which phpBB keeps.
	 *
	 * @return void
	 */
	protected function purge_notifications()
	{
		$db = $this->container->get('dbal.conn');
		$table_prefix = $this->container->getParameter('core.table_prefix');

		// Only the ID of the type tells its e-mails apart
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

		$sql = 'DELETE FROM ' . $table_prefix . "user_notifications
			WHERE item_type = '" . $db->sql_escape(self::NOTIFICATION_TYPE) . "'";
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

		if (!$language->is_set('ACP_BRYXFR_POSTTOOLKIT'))
		{
			$language->add_lang('info_acp_posttoolkit', $this->extension_name);
		}
	}
}
