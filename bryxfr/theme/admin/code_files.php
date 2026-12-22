<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\admin;

use bryxfr\theme\code;

/**
 * CSS and JavaScript tabs: named files of the theme, each with its own draft, its title, its
 * audience and its pages. Only founders change them, as it is code; other administrators read.
 */
class code_files extends base
{
	/** @var array Filters of the list */
	const FILTERS = array('all', 'published', 'drafts', 'unpublished');

	/** @var string stylesheets or scripts */
	protected $kind = 'stylesheets';

	/**
	 * Sets the kind of files of the tab.
	 *
	 * @param string $kind
	 * @return void
	 */
	public function set_kind($kind)
	{
		$this->kind = $kind;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return $this->kind;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$this->module->page_title = 'ACP_BRYXFR_THEME_TAB_' . strtoupper($this->kind);
		$name = $this->request->variable('file', '');
		$operation = $this->request->variable('operation', '');
		$error = '';

		if ($name !== '' && !code::is_name($this->kind, $name))
		{
			trigger_error($this->language->lang('ACP_BRYXFR_THEME_FILE_NAME_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		$data = $this->store->get($this->theme['id'], $this->kind);

		if ($name !== '' && $this->request->variable('download', false))
		{
			$files = $this->builder->code_files($data, true);
			if (!isset($files[$name]))
			{
				trigger_error($this->language->lang('ACP_BRYXFR_THEME_FILE_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$this->download($name, $files[$name]['code']);
		}

		$submitted = null;
		if ($operation !== '')
		{
			try
			{
				$submitted = $this->operate($operation, $name);
			}
			catch (\InvalidArgumentException $e)
			{
				$error = $this->error_message($e);
			}
			catch (\RuntimeException $e)
			{
				$error = $this->error_message($e);
			}
		}

		add_form_key(self::FORM_KEY);
		$data = $this->store->get($this->theme['id'], $this->kind);

		$this->template->assign_vars(array(
			'BRYXFR_THEME_ERROR'		=> $error,
			'BRYXFR_THEME_REVISION'		=> $data['revision'],
			'BRYXFR_THEME_KIND'			=> $this->kind,
			'BRYXFR_THEME_EXTENSION'	=> code::KINDS[$this->kind],
			'S_BRYXFR_THEME_CAN_EDIT'	=> $this->is_founder(),
		));

		if ($name === '')
		{
			$this->show_list($data);
		}
		else
		{
			$this->show_file($data, $name, $submitted);
		}
	}

	/**
	 * Does an operation on a file.
	 *
	 * @param string $operation
	 * @param string $name
	 * @return array|null	Code and options sent, kept on an error
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function operate($operation, $name)
	{
		if (!$this->is_founder())
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FOUNDERS_ONLY');
		}

		if ($operation === 'create')
		{
			$this->check_form();
			$this->create();

			return null;
		}

		if ($name === '' || !in_array($operation, array('draft', 'publish', 'publish_draft', 'discard', 'unpublish', 'delete'), true))
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		$revision = $this->request->variable('revision', 0);
		$submitted = null;

		if (in_array($operation, array('discard', 'unpublish', 'delete'), true))
		{
			if (!$this->confirmed('ACP_BRYXFR_THEME_CONFIRM_' . strtoupper($operation), array('operation' => $operation, 'file' => $name, 'revision' => $revision)))
			{
				return null;
			}
		}
		else
		{
			$this->check_form();
		}

		if ($operation === 'draft' || $operation === 'publish')
		{
			$submitted = array(
				'code'		=> (string) $this->request->raw_variable('code', '', \phpbb\request\request_interface::POST),
				'options'	=> array(
					'title'		=> htmlspecialchars_decode($this->request->variable('title', '', true), ENT_COMPAT),
					'roles'		=> $this->request->variable('roles', array('')),
					'pages'		=> $this->request->variable('pages', array('')),
					'disabled'	=> $this->request->variable('disabled', false),
				),
			);
		}

		try
		{
			$this->apply($operation, $name, $revision, $submitted);
		}
		catch (\InvalidArgumentException $e)
		{
			if ($submitted !== null)
			{
				$this->template->assign_var('S_BRYXFR_THEME_KEEP', true);
			}
			throw $e;
		}

		return $submitted;
	}

	/**
	 * Applies an operation to the files of the theme.
	 *
	 * @param string		$operation
	 * @param string		$name
	 * @param int			$revision
	 * @param array|null	$submitted
	 * @return void
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function apply($operation, $name, $revision, $submitted)
	{
		$data = $this->store->get($this->theme['id'], $this->kind);
		if ($data['revision'] !== $revision)
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}

		$data['active'] = (array) $data['active'];
		$data['draft'] = (array) $data['draft'];

		if (!isset($data['active'][$name]) && !isset($data['draft'][$name]) && $submitted === null)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILE_NOT_FOUND');
		}

		switch ($operation)
		{
			case 'draft':
			case 'publish':
				$code = code::clean($submitted['code']);
				$options = code::options($submitted['options']['title'], $submitted['options']['roles'], $submitted['options']['pages'], $submitted['options']['disabled']);
				$target = $operation === 'draft' ? 'draft' : 'active';

				$data[$target][$name] = $code;
				$data[$target . '_options'][$name] = $options;
				if ($operation === 'publish')
				{
					unset($data['draft'][$name], $data['draft_options'][$name]);
				}
			break;

			case 'publish_draft':
				if (!isset($data['draft'][$name]))
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NO_DRAFT');
				}
				$data['active'][$name] = $data['draft'][$name];
				$data['active_options'][$name] = isset($data['draft_options'][$name]) ? $data['draft_options'][$name] : code::defaults($name);
				unset($data['draft'][$name], $data['draft_options'][$name]);
			break;

			case 'discard':
				unset($data['draft'][$name], $data['draft_options'][$name]);
			break;

			case 'unpublish':
				// The published file stays as a draft
				if (isset($data['active'][$name]) && !isset($data['draft'][$name]))
				{
					$data['draft'][$name] = $data['active'][$name];
					$data['draft_options'][$name] = isset($data['active_options'][$name]) ? $data['active_options'][$name] : code::defaults($name);
				}
				unset($data['active'][$name], $data['active_options'][$name]);
			break;

			case 'delete':
				unset($data['active'][$name], $data['active_options'][$name], $data['draft'][$name], $data['draft_options'][$name]);
			break;
		}

		if (isset($data['active'][$name]) || isset($data['draft'][$name]))
		{
			$data['modified'][$name] = time();
		}
		else
		{
			unset($data['modified'][$name]);
		}

		$data['active'] = $data['active'] ?: null;
		$data['draft'] = $data['draft'] ?: null;

		$this->store->save($this->theme['id'], $this->kind, $data, $revision);
		$operation = $operation === 'publish_draft' ? 'publish' : $operation;
		$this->changed($operation, $name);
		$this->done($operation, $operation !== 'delete' ? '&amp;file=' . rawurlencode($name) : '');
	}

	/**
	 * Creates an empty file in the draft and opens it.
	 *
	 * @return void
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function create()
	{
		$name = strtolower(trim($this->request->variable('new_file', '')));
		if (strpos($name, '.') === false)
		{
			$name .= '.' . code::KINDS[$this->kind];
		}

		if (!code::is_name($this->kind, $name))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILE_NAME_INVALID');
		}

		$revision = $this->request->variable('revision', 0);
		$data = $this->store->get($this->theme['id'], $this->kind);
		if ($data['revision'] !== $revision)
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}

		$names = array_unique(array_merge(array_keys((array) $data['active']), array_keys((array) $data['draft'])));
		if (in_array($name, $names, true))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILE_EXISTS');
		}

		if (count($names) >= code::FILES_MAX)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILES_LIMIT');
		}

		$data['draft'] = (array) $data['draft'];
		$data['draft'][$name] = '';
		$data['draft_options'][$name] = code::defaults($name);
		$data['modified'][$name] = time();

		$this->store->save($this->theme['id'], $this->kind, $data, $revision);
		$this->changed('draft', $name);
		$this->done('draft', '&amp;file=' . rawurlencode($name));
	}

	/**
	 * List of the files, filtered by state.
	 *
	 * @param array $data
	 * @return void
	 */
	protected function show_list(array $data)
	{
		$this->module->tpl_name = 'acp_bryxfr_theme_files';
		$filter = $this->request->variable('filter', 'all');
		$filter = in_array($filter, self::FILTERS, true) ? $filter : 'all';

		foreach (self::FILTERS as $key)
		{
			$this->template->assign_block_vars('bryxfr_filters', array(
				'KEY'		=> $key,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_FILTER_' . strtoupper($key)),
				'U_FILTER'	=> $this->u_action . '&amp;filter=' . $key,
				'S_ACTIVE'	=> $key === $filter,
			));
		}

		$names = array_unique(array_merge(array_keys((array) $data['active']), array_keys((array) $data['draft'])));
		sort($names, SORT_STRING);

		foreach ($names as $name)
		{
			$published = isset($data['active'][$name]);
			$draft = isset($data['draft'][$name]);
			$options = code::stored_options($draft ? (isset($data['draft_options'][$name]) ? $data['draft_options'][$name] : null) : (isset($data['active_options'][$name]) ? $data['active_options'][$name] : null), $name);

			if (($filter === 'published' && !$published) || ($filter === 'drafts' && !$draft) || ($filter === 'unpublished' && $published))
			{
				continue;
			}

			$url = $this->u_action . '&amp;file=' . rawurlencode($name);
			$this->template->assign_block_vars('bryxfr_files', array(
				'NAME'			=> $name,
				'TITLE'			=> utf8_htmlspecialchars($options['title']),
				'S_PUBLISHED'	=> $published,
				'S_DRAFT'		=> $draft,
				'S_DISABLED'	=> !empty($options['disabled']),
				'MODIFIED'		=> !empty($data['modified'][$name]) ? $this->user->format_date((int) $data['modified'][$name]) : '',
				'U_EDIT'		=> $url,
				'U_DOWNLOAD'	=> $url . '&amp;download=1',
			));
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_HAS_FILES'	=> (bool) $names,
			'BRYXFR_THEME_FILES_MAX'	=> code::FILES_MAX,
		));
	}

	/**
	 * Editor of a file.
	 *
	 * @param array			$data
	 * @param string		$name
	 * @param array|null	$submitted
	 * @return void
	 */
	protected function show_file(array $data, $name, $submitted)
	{
		$this->module->tpl_name = 'acp_bryxfr_theme_file';
		$files = $this->builder->code_files($data, true);

		if (!isset($files[$name]) && $submitted === null)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_THEME_FILE_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		$file = $submitted !== null ? array('code' => $submitted['code'], 'options' => code::stored_options($submitted['options'], $name)) : $files[$name];

		foreach (code::ROLES as $role)
		{
			$this->template->assign_block_vars('bryxfr_roles', array(
				'KEY'		=> $role,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_ROLE_' . strtoupper($role)),
				'SELECTED'	=> in_array($role, (array) $file['options']['roles'], true),
			));
		}

		foreach (array_keys(code::PAGES) as $page)
		{
			$this->template->assign_block_vars('bryxfr_pages', array(
				'KEY'		=> $page,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_PAGE_' . strtoupper($page)),
				'SELECTED'	=> in_array($page, (array) $file['options']['pages'], true),
			));
		}

		$this->template->assign_vars(array(
			'BRYXFR_THEME_FILE'				=> $name,
			'BRYXFR_THEME_CODE'				=> utf8_htmlspecialchars($file['code']),
			'BRYXFR_THEME_CODE_LANGUAGE'	=> $this->kind === 'stylesheets' ? 'css' : 'javascript',
			'BRYXFR_THEME_CODE_PHRASES'		=> $this->editor_phrases(),
			'BRYXFR_THEME_TITLE'			=> utf8_htmlspecialchars($file['options']['title']),
			'S_BRYXFR_THEME_DISABLED'		=> !empty($file['options']['disabled']),
			'S_BRYXFR_THEME_FILE_DRAFT'		=> isset($data['draft'][$name]),
			'S_BRYXFR_THEME_FILE_PUBLISHED'	=> isset($data['active'][$name]),
			'S_BRYXFR_THEME_OPTIONS'		=> true,
			'U_BRYXFR_THEME_LIST'			=> $this->u_action,
			'U_BRYXFR_THEME_DOWNLOAD'		=> $this->u_action . '&amp;file=' . rawurlencode($name) . '&amp;download=1',
		));

		if ($this->kind === 'stylesheets')
		{
			$this->assign_preview();
		}
	}
}
