<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin\acp;

use bryxfr\recyclebin\store;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP module: list of the deleted items (newest first, 25 per page), Restore and Erase (phpBB confirmation box)
 * and retention period. Private messages: founders only, without their content.
 */
class main_module
{
	public const PER_PAGE = 25;
	public const TYPES = array('topic', 'post', 'attachment', 'pm', 'forum');

	public $u_action;
	public $tpl_name;
	public $page_title;

	public function main($id, $mode)
	{
		global $user, $request, $template, $auth, $config, $phpbb_container, $phpbb_log, $db, $table_prefix;

		if (!$auth->acl_get('a_board'))
		{
			trigger_error('NOT_AUTHORISED', E_USER_WARNING);
		}
		$user->add_lang_ext('bryxfr/recyclebin', 'recyclebin_acp');
		$this->tpl_name = 'acp_bryxfr_recyclebin';
		$this->page_title = 'ACP_BRYXFR_RECYCLEBIN';
		/** @var store $store */
		$store = $phpbb_container->get('bryxfr.recyclebin.store');
		$founder = (int) $user->data['user_type'] === USER_FOUNDER;
		$start = max(0, $request->variable('start', 0));
		$action = $request->variable('action', '');
		$item_id = $request->variable('item', 0);
		add_form_key('bryxfr_recyclebin');

		if ($request->is_set_post('save_days'))
		{
			if (!check_form_key('bryxfr_recyclebin'))
			{
				trigger_error($user->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$setting = array(store::DAYS_CONFIG => array('lang' => 'ACP_BRYXFR_RECYCLEBIN_DAYS', 'validate' => 'int:1:' . store::MAX_DAYS));
			$values = array(store::DAYS_CONFIG => $request->variable('recyclebin_days', 0));
			$errors = array();
			validate_config_vars($setting, $values, $errors);

			if ($errors)
			{
				trigger_error(implode('<br />', $errors) . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$config->set(store::DAYS_CONFIG, $values[store::DAYS_CONFIG]);
			trigger_error($user->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
		}

		if (in_array($action, array('restore', 'delete'), true) && $item_id > 0)
		{
			$item = $store->item($item_id);

			if (!$item || (int) $item['item_state'] !== store::READY || (store::is_private($item) && !$founder))
			{
				trigger_error($user->lang('ACP_BRYXFR_RECYCLEBIN_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$label = $this->label($item, $user);
			/** @var \bryxfr\recyclebin\restorer $restorer */
			$restorer = $phpbb_container->get('bryxfr.recyclebin.restorer');

			if (!confirm_box(true))
			{
				$question = $user->lang($action === 'restore' ? 'ACP_BRYXFR_RECYCLEBIN_RESTORE_CONFIRM' : 'ACP_BRYXFR_RECYCLEBIN_DELETE_CONFIRM', $label);

				foreach ($action === 'restore' ? $this->destinations($restorer, $item_id) : array() as $topic)
				{
					$question .= '<br />' . $user->lang('ACP_BRYXFR_RECYCLEBIN_RESTORE_MERGED', $topic['topic_title'], $topic['forum_name']);
				}
				confirm_box(false, $question, build_hidden_fields(array('item' => $item_id, 'action' => $action, 'start' => $start)));
				redirect($this->u_action . '&amp;start=' . $start);
			}

			$back = adm_back_link($this->u_action . '&amp;start=' . $start);

			// Exclusive claim: another restore, an erasure or the purge can no longer process it.
			if (!$store->claim($item_id))
			{
				trigger_error($user->lang('ACP_BRYXFR_RECYCLEBIN_BUSY') . $back, E_USER_WARNING);
			}

			// A large item takes longer than the usual time limit of PHP, and the recounts after a restore must not be cut.
			@set_time_limit(0);
			@ignore_user_abort(true);

			if ($action === 'delete')
			{
				$complete = $store->delete($item_id);
				$phpbb_log->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_RECYCLEBIN_DELETED', false, array($label));

				if (!$complete)
				{
					$phpbb_log->add('critical', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_RECYCLEBIN_FILES_LEFT', false, array($label));
					trigger_error($user->lang('ACP_BRYXFR_RECYCLEBIN_DELETED_FILES_LEFT') . $back, E_USER_WARNING);
				}
				trigger_error($user->lang('ACP_BRYXFR_RECYCLEBIN_DELETED') . $back);
			}

			try
			{
				$errors = $restorer->check($item_id);
			}
			catch (\RuntimeException $error)
			{
				$errors = array(array('ACP_BRYXFR_RECYCLEBIN_DATA_INVALID'));
			}

			if ($errors)
			{
				$store->release($item_id);
				trigger_error(implode('<br />', array_map(function ($error) use ($user)
				{
					return $user->lang(...$error);
				}, $errors)) . $back, E_USER_WARNING);
			}

			try
			{
				$done = $restorer->restore($item_id);
			}
			catch (\Throwable $error)
			{
				// Restore cancelled (database and files): the item is restorable again; no recount, no log.
				$store->release($item_id);
				trigger_error($user->lang($error->getMessage() === 'recyclebin_files' ? 'ACP_BRYXFR_RECYCLEBIN_RESTORE_FILES_FAILED' : 'ACP_BRYXFR_RECYCLEBIN_RESTORE_FAILED') . $back, E_USER_WARNING);
			}
			$warnings = array();

			try
			{
				$phpbb_container->get('bryxfr.recyclebin.resync')->run($done);
			}
			catch (\Throwable $error)
			{
				$warnings[] = $user->lang('ACP_BRYXFR_RECYCLEBIN_RESYNC_FAILED');
			}

			if ($done['skipped'])
			{
				$warnings[] = $user->lang('ACP_BRYXFR_RECYCLEBIN_EXTENSION_ROWS_SKIPPED', $done['skipped']);
			}

			// Content back in the database and files in place: the backup is no longer needed, except for what had no place.
			$left = $restorer->close($item_id);
			$message = $user->lang('ACP_BRYXFR_RECYCLEBIN_RESTORED') . ($left ? '<br />' . $user->lang('ACP_BRYXFR_RECYCLEBIN_LEFT', $left) : '');
			$phpbb_log->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_RECYCLEBIN_RESTORED', false, array($label));

			if ($warnings)
			{
				$phpbb_log->add('critical', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_RECYCLEBIN_RESTORE_INCOMPLETE', false, array($label));
				trigger_error($message . '<br />' . implode('<br />', $warnings) . $back, E_USER_WARNING);
			}
			trigger_error($message . $back);
		}
		[$rows, $total] = $store->items($start, self::PER_PAGE, $founder);

		// Empty page (last item restored or erased, old address): last page still filled.
		if (!$rows && $start > 0 && $total > 0)
		{
			$start = $phpbb_container->get('pagination')->validate_start($start, self::PER_PAGE, $total);
			[$rows, $total] = $store->items($start, self::PER_PAGE, $founder);
		}
		$days = min(max(1, (int) ($config[store::DAYS_CONFIG] ?? store::DEFAULT_DAYS)), store::MAX_DAYS);
		$forums = $this->names($db, $table_prefix . 'forums', 'forum_id', 'forum_name', array_column($rows, 'item_forum'));
		$owners = $this->names($db, $table_prefix . 'users', 'user_id', 'username', array_column($rows, 'item_owner'));

		foreach ($rows as $row)
		{
			$item = (int) $row['item_id'];
			$owner = $owners[(int) $row['item_owner']] ?? (string) $row['item_username'];
			$template->assign_block_vars('recyclebin_items', array(
				'TYPE' => $user->lang('ACP_BRYXFR_RECYCLEBIN_TYPE_' . strtoupper(in_array($row['item_type'], self::TYPES, true) ? $row['item_type'] : 'post')),
				'LABEL' => store::is_private($row) ? $user->lang('ACP_BRYXFR_RECYCLEBIN_PM_LABEL', $owner) : (string) $row['item_label'],
				'FORUM' => $forums[(int) $row['item_forum']] ?? '',
				'COUNT' => (int) $row['item_count'],
				'DELETED_BY' => (int) $row['item_user'] ? (string) $row['item_username'] : $user->lang('ACP_BRYXFR_RECYCLEBIN_PRUNED'),
				'DATE' => $user->format_date((int) $row['item_time']),
				'EXPIRES' => $user->format_date((int) $row['item_time'] + $days * 86400, $user->lang('DATE_FORMAT')),
				'U_RESTORE' => $this->u_action . '&amp;action=restore&amp;item=' . $item . '&amp;start=' . $start,
				'U_DELETE' => $this->u_action . '&amp;action=delete&amp;item=' . $item . '&amp;start=' . $start,
			));
		}
		$phpbb_container->get('pagination')->generate_template_pagination($this->u_action, 'pagination', 'start', $total, self::PER_PAGE, $start);
		$template->assign_vars(array(
			'RECYCLEBIN_DAYS' => $days,
			'RECYCLEBIN_MAX_DAYS' => store::MAX_DAYS,
			'U_ACTION' => $this->u_action,
		));
	}

	/** Label of an item for the confirmation and the log (private messages: owner only, without content). */
	protected function label(array $item, \phpbb\user $user): string
	{
		if (store::is_private($item))
		{
			return $user->lang('ACP_BRYXFR_RECYCLEBIN_PM_LABEL', '#' . (int) $item['item_owner']);
		}

		return $user->lang('ACP_BRYXFR_RECYCLEBIN_ITEM_LABEL', $user->lang('ACP_BRYXFR_RECYCLEBIN_TYPE_' . strtoupper(in_array($item['item_type'], self::TYPES, true) ? $item['item_type'] : 'post')),
			$item['item_label']);
	}

	/** Topics where the item would go because its own was merged into another one; none when its data are unreadable. */
	protected function destinations(\bryxfr\recyclebin\restorer $restorer, int $item): array
	{
		try
		{
			return $restorer->destinations($item);
		}
		catch (\RuntimeException $error)
		{
			return array();
		}
	}

	/** Names of the rows $ids of $table (forums, members). */
	protected function names(\phpbb\db\driver\driver_interface $db, string $table, string $key, string $column, array $ids): array
	{
		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		$names = array();

		if (!$ids)
		{
			return $names;
		}
		$result = $db->sql_query('SELECT ' . $key . ' AS id, ' . $column . ' AS name FROM ' . $table . ' WHERE ' . $db->sql_in_set($key, $ids));

		while ($row = $db->sql_fetchrow($result))
		{
			$names[(int) $row['id']] = (string) $row['name'];
		}
		$db->sql_freeresult($result);

		return $names;
	}
}
