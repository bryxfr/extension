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
use bryxfr\theme\prosilver;

/**
 * Templates tab: each template of prosilver can be replaced, with its own draft. A template is
 * compiled before it is published, and the template events of the original missing from it are
 * pointed out. Only founders change them; other administrators read.
 */
class templates extends base
{
	/** @var string Prefix of the resource of a template */
	const PREFIX = 'template:';

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return 'templates';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$this->module->page_title = 'ACP_BRYXFR_THEME_TAB_TEMPLATES';
		$name = $this->request->variable('file', '');
		$operation = $this->request->variable('operation', '');
		$error = '';

		if ($name !== '' && !isset($this->prosilver->templates()[$name]))
		{
			trigger_error($this->language->lang('ACP_BRYXFR_THEME_FILE_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if ($name !== '' && $this->request->variable('download', false))
		{
			$data = $this->store->get($this->theme['id'], self::PREFIX . $name);
			$this->download($name, $this->current($data, $name));
		}

		$submitted = null;
		if ($operation !== '')
		{
			try
			{
				if ($operation === 'draft' || $operation === 'publish')
				{
					$submitted = (string) $this->request->raw_variable('code', '', \phpbb\request\request_interface::POST);
				}
				$this->operate($operation, $name, $submitted);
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
		$this->template->assign_vars(array(
			'BRYXFR_THEME_ERROR'		=> $error,
			'S_BRYXFR_THEME_CAN_EDIT'	=> $this->is_founder(),
		));

		if ($name === '')
		{
			$this->show_list();
		}
		else
		{
			$this->show_file($name, $submitted);
		}
	}

	/**
	 * Saves the draft, publishes, discards the draft or puts the original back.
	 *
	 * @param string		$operation
	 * @param string		$name
	 * @param string|null	$submitted
	 * @return void
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function operate($operation, $name, $submitted)
	{
		if (!$this->is_founder())
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FOUNDERS_ONLY');
		}

		if ($name === '' || !in_array($operation, array('draft', 'publish', 'publish_draft', 'discard', 'restore'), true))
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		$revision = $this->request->variable('revision', 0);
		if ($operation === 'discard' || $operation === 'restore')
		{
			if (!$this->confirmed('ACP_BRYXFR_THEME_CONFIRM_TEMPLATE_' . strtoupper($operation), array('operation' => $operation, 'file' => $name, 'revision' => $revision)))
			{
				return;
			}
		}
		else
		{
			$this->check_form();
		}

		$key = self::PREFIX . $name;
		$data = $this->store->get($this->theme['id'], $key);
		if ($data['revision'] !== $revision)
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}

		switch ($operation)
		{
			case 'draft':
				$data['draft'] = code::clean_template($submitted);
			break;

			case 'publish':
			case 'publish_draft':
				if ($operation === 'publish_draft' && $data['draft'] === null)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NO_DRAFT');
				}

				$code = $operation === 'publish' ? code::clean_template($submitted) : $data['draft'];
				$this->check_template($name, $code);
				$data['active'] = $code;
				$data['draft'] = null;
			break;

			case 'discard':
				$data['draft'] = null;
			break;

			case 'restore':
				$data['active'] = null;
			break;
		}

		$data['modified'] = array('time' => time());
		$this->store->save($this->theme['id'], $key, $data, $revision);

		$operation = $operation === 'publish_draft' ? 'publish' : $operation;
		$this->changed($operation, $name);
		$this->done($operation, '&amp;file=' . rawurlencode($name));
	}

	/**
	 * Compiles a template before it is published.
	 *
	 * @param string $name
	 * @param string $code
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function check_template($name, $code)
	{
		$error = $this->prosilver->check($name, $code);

		if ($error !== null)
		{
			throw new \InvalidArgumentException($this->language->lang('ACP_BRYXFR_THEME_TEMPLATE_ERROR', utf8_htmlspecialchars($error[0]), $error[1]));
		}
	}

	/**
	 * Code shown in the editor: the draft, the published version or the original.
	 *
	 * @param array		$data
	 * @param string	$name
	 * @return string
	 */
	protected function current(array $data, $name)
	{
		if ($data['draft'] !== null)
		{
			return $data['draft'];
		}

		return $data['active'] !== null ? $data['active'] : $this->prosilver->original($name);
	}

	/**
	 * Templates of a group, with their state and the template events they miss.
	 *
	 * @return void
	 */
	protected function show_list()
	{
		$this->module->tpl_name = 'acp_bryxfr_theme_templates';
		$group = $this->request->variable('group', 'general');
		$group = in_array($group, prosilver::template_groups(), true) ? $group : 'general';

		$resources = $this->store->get_all($this->theme['id']);
		$counts = array_fill_keys(prosilver::template_groups(), 0);
		$missing = array();

		foreach ($this->prosilver->templates() as $name => $path)
		{
			$counts[prosilver::template_group($name)]++;
			$data = isset($resources[self::PREFIX . $name]) ? $resources[self::PREFIX . $name] : null;

			if ($data !== null && $data['active'] !== null)
			{
				$events = prosilver::missing_events($this->prosilver->original($name), $data['active']);
				if ($events)
				{
					$missing[$name] = $events;
				}
			}
		}

		foreach (prosilver::template_groups() as $key)
		{
			$this->template->assign_block_vars('bryxfr_groups', array(
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_GROUP_' . strtoupper($key)),
				'COUNT'		=> $counts[$key],
				'U_GROUP'	=> $this->u_action . '&amp;group=' . $key,
				'S_ACTIVE'	=> $key === $group,
			));
		}

		$descriptions = $this->language->lang_raw('ACP_BRYXFR_THEME_TEMPLATE_DESCRIPTIONS');
		foreach ($this->prosilver->templates() as $name => $path)
		{
			if (prosilver::template_group($name) !== $group)
			{
				continue;
			}

			$data = isset($resources[self::PREFIX . $name]) ? $resources[self::PREFIX . $name] : null;
			$url = $this->u_action . '&amp;file=' . rawurlencode($name);

			$this->template->assign_block_vars('bryxfr_templates', array(
				'NAME'			=> $name,
				'DESCRIPTION'	=> is_array($descriptions) && isset($descriptions[$name]) ? $descriptions[$name] : '',
				'S_PUBLISHED'	=> $data !== null && $data['active'] !== null,
				'S_DRAFT'		=> $data !== null && $data['draft'] !== null,
				'MISSING'		=> isset($missing[$name]) ? implode(', ', $missing[$name]) : '',
				'MODIFIED'		=> $data !== null && !empty($data['modified']['time']) ? $this->user->format_date((int) $data['modified']['time']) : '',
				'U_EDIT'		=> $url,
				'U_DOWNLOAD'	=> $url . '&amp;download=1',
			));
		}

		$summary = array();
		foreach ($missing as $name => $events)
		{
			$summary[] = $name . ' (' . implode(', ', $events) . ')';
		}

		$this->template->assign_vars(array(
			'BRYXFR_THEME_MISSING'	=> implode(', ', $summary),
		));
	}

	/**
	 * Editor of a template.
	 *
	 * @param string		$name
	 * @param string|null	$submitted
	 * @return void
	 */
	protected function show_file($name, $submitted)
	{
		$this->module->tpl_name = 'acp_bryxfr_theme_file';
		$data = $this->store->get($this->theme['id'], self::PREFIX . $name);
		$code = $submitted !== null ? $submitted : $this->current($data, $name);
		$original = $this->prosilver->original($name);

		$missing = array();
		foreach (array_unique(array_filter(array($data['active'], $code), 'is_string')) as $version)
		{
			$missing = array_merge($missing, prosilver::missing_events($original, $version));
		}

		$this->template->assign_vars(array(
			'BRYXFR_THEME_REVISION'			=> $data['revision'],
			'BRYXFR_THEME_KIND'				=> 'templates',
			'BRYXFR_THEME_FILE'				=> $name,
			'BRYXFR_THEME_CODE'				=> utf8_htmlspecialchars($code),
			'BRYXFR_THEME_CODE_LANGUAGE'	=> 'html',
			'BRYXFR_THEME_CODE_PHRASES'		=> $this->editor_phrases(),
			'BRYXFR_THEME_MISSING'			=> implode(', ', array_unique($missing)),
			'S_BRYXFR_THEME_FILE_DRAFT'		=> $data['draft'] !== null,
			'S_BRYXFR_THEME_FILE_PUBLISHED'	=> $data['active'] !== null,
			'S_BRYXFR_THEME_TEMPLATE'		=> true,
			'U_BRYXFR_THEME_LIST'			=> $this->u_action . '&amp;group=' . prosilver::template_group($name),
			'U_BRYXFR_THEME_DOWNLOAD'		=> $this->u_action . '&amp;file=' . rawurlencode($name) . '&amp;download=1',
		));
	}
}
