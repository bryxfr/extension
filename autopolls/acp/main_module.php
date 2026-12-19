<?php

namespace bryxfr\autopolls\acp;

use bryxfr\autopolls\event\listener;

class main_module
{
	public $u_action;
	public $tpl_name;
	public $page_title;

	public function main($id, $mode)
	{
		global $config, $db, $request, $template, $user, $phpbb_container, $phpbb_root_path, $phpEx, $auth, $phpbb_log;

		if (!$auth->acl_get('a_board'))
		{
			trigger_error('NOT_AUTHORISED', E_USER_WARNING);
		}

		include_once $phpbb_root_path . 'includes/functions_admin.' . $phpEx;
		// Messages de refus de phpBB (parse_poll) pour les modèles de sondage.
		$user->add_lang('posting');
		$user->add_lang_ext('bryxfr/autopolls', 'acp_autopolls');
		$this->tpl_name = 'acp_autopolls';
		$this->page_title = 'ACP_AUTOPOLLS_TITLE';
		add_form_key('hs_autopolls');

		$errors = array();
		$enabled = !empty($config['hs_feature_autopolls_enabled']);
		$forum_ids = array_values(array_filter(array_map('intval', explode(',', $config['hs_feature_autopolls_forum_ids'] ?? ''))));
		$config_text = $phpbb_container->get('config_text');
		$options = (string) $config_text->get('hs_feature_autopolls_options');
		$forum_options = listener::forum_options($config_text);
		$poll_length = (int) ($config['hs_feature_autopolls_poll_length'] ?? 0);
		$poll_max_options = (int) ($config['hs_feature_autopolls_poll_max_options'] ?? 1);
		$poll_vote_change = !empty($config['hs_feature_autopolls_poll_vote_change']);
		if ($request->is_set_post('submit'))
		{
			$enabled = (bool) $request->variable('enabled', 0);
			$forum_ids = array_values(array_unique(array_filter(array_map('intval', $request->variable('forum_ids', array(0))))));
			// Aucun « tous les forums » implicite : une sélection vide désactive la fonctionnalité.
			$no_forum = $enabled && empty($forum_ids);
			$enabled = $enabled && !empty($forum_ids);
			$option_lines = \bryxfr\autopolls\event\listener::lines($request->variable('poll_options', '', true));
			$options = implode("\n", $option_lines);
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
				$forum_options[$forum_id] = implode("\n", $choices);
				if (count($choices) < 2 || count($choices) > (int) $config['max_poll_options'])
				{
					$errors[] = $user->lang('AUTOPOLLS_OPTIONS_COUNT', (int) $config['max_poll_options']);
				}
				// Même règle que le modèle global : pas plus de votes par membre que de choix.
				if ($enabled && $poll_max_options > count($choices))
				{
					$errors[] = $user->lang['AUTOPOLLS_MAX_OPTIONS_INVALID'];
				}
			}
			// Même analyse que la publication (listener::parse_poll()) : longueur, encodage et limites de phpBB.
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
					[, $warnings] = listener::parse_poll($choices, $user->lang('ACP_AUTOPOLLS_TITLE'), max(0, $poll_length),
						max(1, min(count($choices), $poll_max_options)), $poll_vote_change, $phpbb_root_path, $phpEx);
					$errors = array_merge($errors, $warnings);
				}
			}
			$errors = array_values(array_unique($errors));

			if (!check_form_key('hs_autopolls'))
			{
				$errors[] = $user->lang['FORM_INVALID'];
			}
			if ($enabled && (count($option_lines) < 2 || count($option_lines) > (int) $config['max_poll_options']))
			{
				$errors[] = $user->lang('AUTOPOLLS_OPTIONS_COUNT', (int) $config['max_poll_options']);
			}
			// Durée bornée de 0 (sans limite) à 365 jours.
			if ($poll_length < 0 || $poll_length > 365)
			{
				$errors[] = $user->lang['AUTOPOLLS_POLL_LENGTH_INVALID'];
			}
			if ($enabled && $poll_max_options > count($option_lines))
			{
				$errors[] = $user->lang['AUTOPOLLS_MAX_OPTIONS_INVALID'];
			}
			if ($forum_ids)
			{
				$sql = 'SELECT COUNT(forum_id) AS total FROM ' . FORUMS_TABLE . ' WHERE '
					. $db->sql_in_set('forum_id', $forum_ids) . ' AND forum_type = ' . FORUM_POST;
				$result = $db->sql_query($sql);
				$valid_forums = (int) $db->sql_fetchfield('total');
				$db->sql_freeresult($result);
				if ($valid_forums !== count($forum_ids))
				{
					$errors[] = $user->lang['AUTOPOLLS_FORUM_INVALID'];
				}
			}

			if (!$errors)
			{
				$config->set('hs_feature_autopolls_enabled', (int) $enabled);
				$config->set('hs_feature_autopolls_forum_ids', implode(',', $forum_ids));
				$config_text->set('hs_feature_autopolls_options', $options);
				$config_text->set(listener::FORUM_OPTIONS, json_encode((object) $forum_options));
				$config->set('hs_feature_autopolls_poll_length', $poll_length);
				$config->set('hs_feature_autopolls_poll_max_options', $poll_max_options);
				$config->set('hs_feature_autopolls_poll_vote_change', (int) $poll_vote_change);
				$phpbb_log->add('admin', $user->data['user_id'], $user->ip, 'LOG_HS_AUTOPOLLS');
				$message = $user->lang['AUTOPOLLS_SETTINGS_SAVED'];
				if ($no_forum)
				{
					$message .= '<br /><br />' . $user->lang['AUTOPOLLS_NO_FORUM_DISABLED'];
				}
				trigger_error($message . adm_back_link($this->u_action));
			}
		}

		if ($forum_ids)
		{
			$result = $db->sql_query('SELECT forum_id, forum_name FROM ' . FORUMS_TABLE . ' WHERE forum_type = ' . FORUM_POST
				. ' AND ' . $db->sql_in_set('forum_id', $forum_ids) . ' ORDER BY left_id');
			while ($row = $db->sql_fetchrow($result))
			{
				$template->assign_block_vars('forum_models', array(
					'ID' => (int) $row['forum_id'], 'NAME' => $row['forum_name'],
					'OPTIONS' => $forum_options[(int) $row['forum_id']] ?? '',
				));
			}
			$db->sql_freeresult($result);
		}
		$template->assign_vars(array(
			'S_ERROR' => !empty($errors),
			'ERROR_MSG' => implode('<br />', $errors),
			'U_ACTION' => $this->u_action,
			'ENABLED' => $enabled,
			'FORUM_OPTIONS' => make_forum_select($forum_ids, false, true, true, false),
			'POLL_OPTIONS' => $options,
			'POLL_LENGTH' => $poll_length,
			'POLL_MAX_OPTIONS' => $poll_max_options,
			'POLL_VOTE_CHANGE' => $poll_vote_change,
			'MAX_POLL_OPTIONS' => (int) $config['max_poll_options'],
		));
	}
}
