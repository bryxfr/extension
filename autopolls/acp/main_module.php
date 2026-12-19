<?php
/**
 *
 * Automatic Polls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\autopolls\acp;

use bryxfr\autopolls\event\listener;

/**
 * ACP module: forums, shared choices, choices per forum and poll options.
 */
class main_module
{
	/** @var string */
	public $u_action;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $page_title;

	public function main($id, $mode)
	{
		global $auth, $config, $db, $phpbb_container, $phpbb_log, $phpbb_root_path, $phpEx, $request, $template, $user;

		if (!$auth->acl_get('a_board'))
		{
			trigger_error('NOT_AUTHORISED', E_USER_WARNING);
		}

		include_once $phpbb_root_path . 'includes/functions_admin.' . $phpEx;

		/** @var \phpbb\config\db_text $config_text */
		$config_text = $phpbb_container->get('config_text');

		// phpBB's own messages (parse_poll) for the poll templates.
		$user->add_lang('posting');
		$user->add_lang_ext('bryxfr/autopolls', 'acp_autopolls');

		$this->tpl_name = 'acp_bryxfr_autopolls';
		$this->page_title = 'ACP_BRYXFR_AUTOPOLLS_TITLE';
		add_form_key('bryxfr_autopolls');

		$errors = array();
		$prefix = listener::CONFIG_PREFIX;
		$enabled = !empty($config[$prefix . 'enabled']);
		$forum_ids = listener::forum_ids($config_text);
		$options = (string) $config_text->get($prefix . 'options');
		$forum_options = listener::forum_options($config_text);
		$poll_length = (int) $config[$prefix . 'poll_length'];
		$poll_max_options = max(1, (int) $config[$prefix . 'poll_max_options']);
		$poll_vote_change = !empty($config[$prefix . 'poll_vote_change']);
		$max_poll_options = (int) $config['max_poll_options'];

		if ($request->is_set_post('submit'))
		{
			if (!check_form_key('bryxfr_autopolls'))
			{
				$errors[] = $user->lang['FORM_INVALID'];
			}

			$enabled = (bool) $request->variable('enabled', 0);
			$forum_ids = array_values(array_unique(array_filter(array_map('intval', $request->variable('forum_ids', array(0))))));

			// No implicit "all forums": an empty selection disables the extension.
			$no_forum = $enabled && empty($forum_ids);
			$enabled = $enabled && !empty($forum_ids);

			// 4-byte characters (emoji) are stored as NCR, like phpBB does for posts.
			$option_lines = listener::lines($request->variable('poll_options', '', true));
			$options = utf8_encode_ucr(implode("\n", $option_lines));
			$poll_length = $request->variable('poll_length', 0);
			$poll_max_options = max(1, $request->variable('poll_max_options', 1));
			$poll_vote_change = (bool) $request->variable('poll_vote_change', 0);

			$submitted_options = $request->variable('forum_poll_options', array(0 => ''), true);
			$forum_options = array_intersect_key(array_replace($forum_options, $submitted_options), array_fill_keys($forum_ids, true));

			foreach ($forum_options as $forum_id => $text)
			{
				$choices = listener::lines((string) $text);

				if (!$choices)
				{
					unset($forum_options[$forum_id]);
					continue;
				}

				$forum_options[$forum_id] = utf8_encode_ucr(implode("\n", $choices));

				if (count($choices) < 2 || count($choices) > $max_poll_options)
				{
					$errors[] = $user->lang('BRYXFR_AUTOPOLLS_OPTIONS_COUNT', $max_poll_options);
				}

				// Same rule as the shared template: no more votes per member than choices.
				if ($enabled && $poll_max_options > count($choices))
				{
					$errors[] = $user->lang['BRYXFR_AUTOPOLLS_MAX_OPTIONS_INVALID'];
				}
			}

			if ($enabled && (count($option_lines) < 2 || count($option_lines) > $max_poll_options))
			{
				$errors[] = $user->lang('BRYXFR_AUTOPOLLS_OPTIONS_COUNT', $max_poll_options);
			}

			if ($enabled && $poll_max_options > count($option_lines))
			{
				$errors[] = $user->lang['BRYXFR_AUTOPOLLS_MAX_OPTIONS_INVALID'];
			}

			// Duration from 0 (unlimited) to 365 days.
			if ($poll_length < 0 || $poll_length > 365)
			{
				$errors[] = $user->lang['BRYXFR_AUTOPOLLS_POLL_LENGTH_INVALID'];
			}

			// Same check as posting (listener::parse_poll()): length, encoding and phpBB's limits.
			$templates = $forum_options;

			if ($enabled)
			{
				$templates[0] = $options;
			}

			foreach ($templates as $text)
			{
				$choices = listener::lines((string) $text);

				if (count($choices) >= 2)
				{
					[, $warnings] = listener::parse_poll($choices, $user->lang('ACP_BRYXFR_AUTOPOLLS_TITLE'), max(0, $poll_length),
						max(1, min(count($choices), $poll_max_options)), $poll_vote_change, $phpbb_root_path, $phpEx);
					$errors = array_merge($errors, $warnings);
				}
			}

			if ($forum_ids)
			{
				$sql = 'SELECT COUNT(forum_id) AS total
					FROM ' . FORUMS_TABLE . '
					WHERE ' . $db->sql_in_set('forum_id', $forum_ids) . '
						AND forum_type = ' . FORUM_POST;
				$result = $db->sql_query($sql);
				$valid_forums = (int) $db->sql_fetchfield('total');
				$db->sql_freeresult($result);

				if ($valid_forums !== count($forum_ids))
				{
					$errors[] = $user->lang['BRYXFR_AUTOPOLLS_FORUM_INVALID'];
				}
			}

			$errors = array_values(array_unique($errors));

			if (!$errors)
			{
				$config->set($prefix . 'enabled', (int) $enabled);
				$config->set($prefix . 'poll_length', $poll_length);
				$config->set($prefix . 'poll_max_options', $poll_max_options);
				$config->set($prefix . 'poll_vote_change', (int) $poll_vote_change);
				$config_text->set_array(array(
					$prefix . 'forum_ids'		=> implode(',', $forum_ids),
					$prefix . 'options'			=> $options,
					$prefix . 'forum_options'	=> json_encode((object) $forum_options),
				));

				$phpbb_log->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_AUTOPOLLS_SAVED');

				$message = $user->lang['BRYXFR_AUTOPOLLS_SETTINGS_SAVED'];

				if ($no_forum)
				{
					$message .= '<br /><br />' . $user->lang['BRYXFR_AUTOPOLLS_NO_FORUM_DISABLED'];
				}

				trigger_error($message . adm_back_link($this->u_action));
			}
		}

		if ($forum_ids)
		{
			$sql = 'SELECT forum_id, forum_name
				FROM ' . FORUMS_TABLE . '
				WHERE forum_type = ' . FORUM_POST . '
					AND ' . $db->sql_in_set('forum_id', $forum_ids) . '
				ORDER BY left_id';
			$result = $db->sql_query($sql);

			while ($row = $db->sql_fetchrow($result))
			{
				$template->assign_block_vars('forum_models', array(
					'ID'		=> (int) $row['forum_id'],
					'NAME'		=> $row['forum_name'],
					'OPTIONS'	=> $forum_options[(int) $row['forum_id']] ?? '',
				));
			}
			$db->sql_freeresult($result);
		}

		$template->assign_vars(array(
			'S_ERROR'			=> !empty($errors),
			'ERROR_MSG'			=> implode('<br />', $errors),
			'U_ACTION'			=> $this->u_action,

			'ENABLED'			=> $enabled,
			'FORUM_OPTIONS'		=> make_forum_select($forum_ids, false, true, true, false),
			'POLL_OPTIONS'		=> $options,
			'POLL_LENGTH'		=> $poll_length,
			'POLL_MAX_OPTIONS'	=> $poll_max_options,
			'POLL_VOTE_CHANGE'	=> $poll_vote_change,
			'MAX_POLL_OPTIONS'	=> $max_poll_options,
		));
	}
}
