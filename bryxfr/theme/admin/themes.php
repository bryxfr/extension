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

use bryxfr\theme\store;

/**
 * List of the themes. Creating, renaming, duplicating, putting in use and deleting a theme is
 * left to founders, as a theme also holds code. The main theme keeps its name and stays.
 */
class themes extends base
{
	/** @var array Operations on the themes */
	const OPERATIONS = array('create', 'rename', 'duplicate', 'use', 'delete');

	/**
	 * {@inheritdoc}
	 */
	public function run($module)
	{
		$this->module = $module;
		$this->language->add_lang('acp_theme', 'bryxfr/theme');
		$this->u_action = $module->u_action;
		$module->tpl_name = 'acp_bryxfr_theme_themes';
		$module->page_title = 'ACP_BRYXFR_THEME_THEMES';

		$this->assign_tabs((int) $this->config['bryxfr_theme_active']);
		$this->handle();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return 'themes';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$error = '';
		$action = $this->request->variable('theme_action', '');

		if ($action !== '')
		{
			try
			{
				$this->operate($action);
			}
			catch (\InvalidArgumentException $e)
			{
				$error = $this->error_message($e);
			}
		}

		add_form_key(self::FORM_KEY);
		$themes = $this->store->themes();
		$drafts = $this->store->themes_with_drafts();
		$active = (int) $this->config['bryxfr_theme_active'];

		foreach ($themes as $theme)
		{
			$this->template->assign_block_vars('bryxfr_themes', array(
				'ID'		=> $theme['id'],
				'NAME'		=> $theme['name'],
				'TIME'		=> $this->user->format_date($theme['time']),
				'S_ACTIVE'	=> $theme['id'] === $active,
				'S_MAIN'	=> $theme['main'],
				'S_DRAFT'	=> in_array($theme['id'], $drafts, true),
				'U_EDIT'	=> $this->mode_url('colours', $theme['id']),
			));
		}

		$saved = $this->request->variable('saved', '');
		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_FOUNDER'	=> $this->is_founder(),
			'BRYXFR_THEME_ERROR'		=> $error,
			'BRYXFR_THEME_SAVED'		=> in_array($saved, self::OPERATIONS, true) ? $this->language->lang('ACP_BRYXFR_THEME_DONE_' . strtoupper($saved)) : '',
			'BRYXFR_THEME_NAME_MAX'		=> store::NAME_MAX,
			'BRYXFR_THEME_NEW_NAME'		=> $this->request->variable('theme_name', '', true),
			'U_ACTION'					=> $this->u_action,
		));
	}

	/**
	 * Does an operation on a theme: "operation:theme ID".
	 *
	 * @param string $action
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function operate($action)
	{
		if (!$this->is_founder())
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FOUNDERS_ONLY');
		}

		list($operation, $theme_id) = array_pad(explode(':', $action, 2), 2, 0);
		$theme_id = (int) $theme_id;

		if (!in_array($operation, self::OPERATIONS, true))
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		$themes = $this->store->themes();
		if ($operation !== 'create' && $operation !== 'rename' && !isset($themes[$theme_id]))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NOT_FOUND');
		}

		if ($operation === 'delete')
		{
			$this->delete($themes[$theme_id], $action);

			return;
		}

		$this->check_form();
		$name = '';

		switch ($operation)
		{
			case 'create':
				$name = $this->clean_name($this->request->variable('theme_name', '', true));
				$source = $this->request->variable('theme_source', 0);

				if ($source && !isset($themes[$source]))
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NOT_FOUND');
				}
				$this->check_name($name);
				$this->store->create($name, $source);
			break;

			case 'rename':
				$names = $this->request->variable('theme_names', array(0 => ''), true);
				$renamed = array();

				foreach ($names as $id => $new)
				{
					$new = $this->clean_name($new);
					if (isset($themes[$id]) && !$themes[$id]['main'] && $new !== $themes[$id]['name'])
					{
						$this->check_name($new, $id);
						$renamed[$id] = $new;
					}
				}

				foreach ($renamed as $id => $new)
				{
					$this->store->rename($id, $new);
				}
				$name = implode(', ', $renamed);
			break;

			case 'duplicate':
				$base = utf8_substr($themes[$theme_id]['name'], 0, store::NAME_MAX - 10);
				$name = $this->language->lang('ACP_BRYXFR_THEME_COPY_OF', $base);
				for ($i = 2; $this->store->name_exists($name) && $i < 100; $i++)
				{
					$name = $this->language->lang('ACP_BRYXFR_THEME_COPY_OF', $base) . ' ' . $i;
				}
				$this->store->create($name, $theme_id);
			break;

			case 'use':
				$name = $themes[$theme_id]['name'];
				$this->config->set('bryxfr_theme_active', $theme_id);
				$this->builder->refresh();
			break;
		}

		$this->log_theme($operation, $name);
		redirect($this->u_action . '&amp;saved=' . $operation);
	}

	/**
	 * Deletes a theme after confirmation; the main theme and the theme in use stay.
	 *
	 * @param array		$theme
	 * @param string	$action
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function delete(array $theme, $action)
	{
		if ($theme['main'] || $theme['id'] === (int) $this->config['bryxfr_theme_active'])
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_DELETE_REFUSED');
		}

		if (!confirm_box(true))
		{
			confirm_box(false, $this->language->lang('ACP_BRYXFR_THEME_DELETE_CONFIRM', $theme['name']), build_hidden_fields(array(
				'theme_action'	=> $action,
			)));

			redirect($this->u_action);
		}

		$this->store->delete($theme['id']);
		$this->files->clean_images($this->store->used_image_files());
		$this->log_theme('delete', $theme['name']);

		redirect($this->u_action . '&amp;saved=delete');
	}

	/**
	 * Name of a theme on one line, without control characters.
	 *
	 * @param string $name
	 * @return string
	 */
	protected function clean_name($name)
	{
		return trim(preg_replace('#[\x00-\x1f\x7f]+#u', ' ', $name));
	}

	/**
	 * Checks a theme name.
	 *
	 * @param string	$name
	 * @param int		$theme_id	Theme being renamed
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function check_name($name, $theme_id = 0)
	{
		if ($name === '' || utf8_strlen($name) > store::NAME_MAX)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NAME_INVALID');
		}

		if ($this->store->name_exists($name, $theme_id))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NAME_TAKEN');
		}
	}

	/**
	 * Adds an operation on the themes to the administration log.
	 *
	 * @param string $operation
	 * @param string $name
	 * @return void
	 */
	protected function log_theme($operation, $name)
	{
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_THEME_' . strtoupper($operation), false, array($name));
	}
}
