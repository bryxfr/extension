<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\postmodels\acp;

use bryxfr\postmodels\catalog;

/**
 * ACP module: the setting, then the list of templates with their form.
 */
class main_module
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_postmodels';

	/** @var int Longest template text */
	const CONTENT_LENGTH = 60000;

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var catalog */
	protected $catalog;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Main ACP module
	 *
	 * @param int		$id
	 * @param string	$mode
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		$this->catalog = $phpbb_container->get('bryxfr.postmodels.catalog');
		$this->config = $phpbb_container->get('config');
		$this->language = $phpbb_container->get('language');
		$this->log = $phpbb_container->get('log');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');

		$this->language->add_lang(array('common', 'acp_postmodels'), 'bryxfr/postmodels');
		$this->tpl_name = 'acp_bryxfr_postmodels';
		$this->page_title = 'ACP_BRYXFR_POSTMODELS_MANAGE';
		add_form_key(self::FORM_KEY);

		$action = $this->request->variable('action', '');
		$model_id = $this->request->variable('id', 0);

		switch ($action)
		{
			case 'add':
			case 'edit':
				$this->edit($model_id);
			break;

			case 'delete':
				$this->delete($model_id);
			break;

			case 'move_up':
			case 'move_down':
				if (!check_link_hash($this->request->variable('hash', ''), 'bryxfr_postmodels_move'))
				{
					trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
				}
				$this->catalog->move($model_id, $action === 'move_up');
				$this->overview();
			break;

			default:
				$this->overview();
			break;
		}
	}

	/**
	 * The setting and the list of templates.
	 *
	 * @return void
	 */
	protected function overview()
	{
		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$this->config->set('bryxfr_postmodels_enabled', $this->request->variable('enabled', 0) ? 1 : 0);
			$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_POSTMODELS_SETTINGS');
			trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
		}

		$forum_names = $this->forum_names();
		$hash = generate_link_hash('bryxfr_postmodels_move');
		$founder = $this->is_founder();

		foreach ($this->catalog->all() as $model)
		{
			$forums = array_intersect_key($forum_names, array_flip($model['forums']));
			$editable = $founder || $model['level'] < catalog::FOUNDERS;

			$this->template->assign_block_vars('bryxfr_postmodels', array(
				'TITLE'		=> $model['title'],
				'LEVEL'		=> $this->language->lang(catalog::LEVELS[$model['level']]),
				'S_PM'		=> $model['pm'],
				'FORUMS'	=> $model['forums'] ? ($forums ? implode(', ', $forums) : $this->language->lang('ACP_BRYXFR_POSTMODELS_FORUMS_GONE')) : $this->language->lang('ACP_BRYXFR_POSTMODELS_FORUMS_ALL'),
				'U_EDIT'	=> $editable ? $this->u_action . '&amp;action=edit&amp;id=' . $model['id'] : '',
				'U_DELETE'	=> $editable ? $this->u_action . '&amp;action=delete&amp;id=' . $model['id'] : '',
				'U_UP'		=> $this->u_action . '&amp;action=move_up&amp;id=' . $model['id'] . '&amp;hash=' . $hash,
				'U_DOWN'	=> $this->u_action . '&amp;action=move_down&amp;id=' . $model['id'] . '&amp;hash=' . $hash,
			));
		}

		$this->template->assign_vars(array(
			'BRYXFR_POSTMODELS_ENABLED'	=> (int) $this->config['bryxfr_postmodels_enabled'],
			'U_ACTION'					=> $this->u_action,
			'U_ADD'						=> $this->u_action . '&amp;action=add',
		));
	}

	/**
	 * Form to add or edit a template.
	 *
	 * @param int $model_id 0 to add
	 * @return void
	 */
	protected function edit($model_id)
	{
		$founder = $this->is_founder();
		$errors = array();

		if ($model_id)
		{
			$model = $this->catalog->get($model_id);
			if ($model === null)
			{
				trigger_error($this->language->lang('BRYXFR_POSTMODELS_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			if (!$founder && (int) $model['model_level'] === catalog::FOUNDERS)
			{
				trigger_error($this->language->lang('ACP_BRYXFR_POSTMODELS_FOUNDERS_ONLY') . adm_back_link($this->u_action), E_USER_WARNING);
			}
		}
		else
		{
			$model = array(
				'model_title'	=> '',
				'model_content'	=> '',
				'model_level'	=> catalog::MEMBERS,
				'model_pm'		=> 1,
				'model_forums'	=> array(),
			);
		}

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$model = array(
				'model_title'	=> trim($this->request->variable('model_title', '', true)),
				'model_content'	=> rtrim(str_replace("\r\n", "\n", $this->request->variable('model_content', '', true))),
				'model_level'	=> $this->request->variable('model_level', 0),
				'model_pm'		=> $this->request->variable('model_pm', 0) ? 1 : 0,
				'model_forums'	=> array_filter(array_map('intval', $this->request->variable('model_forums', array(0)))),
			);

			$errors = $this->validate($model, $model_id, $founder);

			if (!$errors)
			{
				$this->catalog->save($model, $model_id);
				$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, $model_id ? 'LOG_BRYXFR_POSTMODELS_EDITED' : 'LOG_BRYXFR_POSTMODELS_ADDED', false, array($model['model_title']));
				trigger_error($this->language->lang($model_id ? 'ACP_BRYXFR_POSTMODELS_EDITED' : 'ACP_BRYXFR_POSTMODELS_ADDED') . adm_back_link($this->u_action));
			}
		}

		foreach (catalog::LEVELS as $level => $name)
		{
			if ($level < catalog::FOUNDERS || $founder)
			{
				$this->template->assign_block_vars('bryxfr_postmodels_levels', array(
					'VALUE'		=> $level,
					'NAME'		=> $this->language->lang($name),
					'SELECTED'	=> $level === (int) $model['model_level'],
				));
			}
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_POSTMODELS_EDIT'		=> true,
			'BRYXFR_POSTMODELS_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_POSTMODELS_HEADING'		=> $this->language->lang($model_id ? 'ACP_BRYXFR_POSTMODELS_EDIT' : 'ACP_BRYXFR_POSTMODELS_ADD'),
			'BRYXFR_POSTMODELS_TITLE'		=> $model['model_title'],
			'BRYXFR_POSTMODELS_CONTENT'		=> $model['model_content'],
			'BRYXFR_POSTMODELS_PM'			=> (int) $model['model_pm'],
			'BRYXFR_POSTMODELS_FORUMS'		=> make_forum_select($model['model_forums'], false, true, true, false),
			'BRYXFR_POSTMODELS_TITLE_MAX'	=> catalog::TITLE_LENGTH,
			'U_ACTION'						=> $this->u_action . '&amp;action=' . ($model_id ? 'edit&amp;id=' . (int) $model_id : 'add'),
			'U_BACK'						=> $this->u_action,
		));
	}

	/**
	 * Checks a posted template.
	 *
	 * @param array	$model
	 * @param int	$model_id
	 * @param bool	$founder
	 * @return array Error messages
	 */
	protected function validate(array $model, $model_id, $founder)
	{
		$errors = array();

		if ($model['model_title'] === '' || $model['model_content'] === '')
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTMODELS_EMPTY');
		}

		if (utf8_strlen($model['model_title']) > catalog::TITLE_LENGTH)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTMODELS_TITLE_TOO_LONG', catalog::TITLE_LENGTH);
		}

		if (utf8_strlen($model['model_content']) > self::CONTENT_LENGTH)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTMODELS_CONTENT_TOO_LONG', self::CONTENT_LENGTH);
		}

		if (!isset(catalog::LEVELS[$model['model_level']]) || ($model['model_level'] === catalog::FOUNDERS && !$founder))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTMODELS_FOUNDERS_ONLY');
		}

		if ($model['model_title'] !== '' && $this->catalog->title_exists($model['model_title'], $model_id))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTMODELS_TITLE_EXISTS');
		}

		return $errors;
	}

	/**
	 * Deletes a template after confirmation.
	 *
	 * @param int $model_id
	 * @return void
	 */
	protected function delete($model_id)
	{
		$model = $this->catalog->get($model_id);
		if ($model === null)
		{
			trigger_error($this->language->lang('BRYXFR_POSTMODELS_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (!$this->is_founder() && (int) $model['model_level'] === catalog::FOUNDERS)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_POSTMODELS_FOUNDERS_ONLY') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (!confirm_box(true))
		{
			confirm_box(false, $this->language->lang('ACP_BRYXFR_POSTMODELS_DELETE_CONFIRM', $model['model_title']), build_hidden_fields(array(
				'action'	=> 'delete',
				'id'		=> (int) $model_id,
			)));

			redirect($this->u_action);
		}

		$this->catalog->delete($model_id);
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_POSTMODELS_DELETED', false, array($model['model_title']));
		trigger_error($this->language->lang('ACP_BRYXFR_POSTMODELS_DELETED') . adm_back_link($this->u_action));
	}

	/**
	 * Names of the forums, keyed by ID.
	 *
	 * @return array
	 */
	protected function forum_names()
	{
		$names = array();
		foreach (make_forum_select(false, false, true, false, false, false, true) as $forum_id => $forum)
		{
			$names[(int) $forum_id] = $forum['forum_name'];
		}

		return $names;
	}

	/**
	 * Whether the current user is a founder, the only one who may handle templates kept for founders.
	 *
	 * @return bool
	 */
	protected function is_founder()
	{
		return (int) $this->user->data['user_type'] === USER_FOUNDER;
	}
}
