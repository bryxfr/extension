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

use bryxfr\theme\catalogue;

/**
 * Colours tab: design presets, quick palette, every colour with its contrast, font and text
 * sizes, with the live preview of the board.
 */
class colours extends base
{
	/** @var string Resource of the tab */
	const RESOURCE = 'settings';

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return 'colours';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$this->module->tpl_name = 'acp_bryxfr_theme_colours';
		$this->module->page_title = 'ACP_BRYXFR_THEME_TAB_COLOURS';

		$data = $this->store->get($this->theme['id'], self::RESOURCE);
		$settings = $data['draft'] !== null ? $data['draft'] : (array) $data['active'];
		$operation = $this->request->variable('operation', '');
		$error = '';

		if ($operation !== '')
		{
			try
			{
				$submitted = $this->request->variable('settings', array('' => ''), true);
				$this->operate($operation, $submitted);
			}
			catch (\InvalidArgumentException $e)
			{
				$error = $this->error_message($e);
				$settings = $submitted;
			}
			catch (\RuntimeException $e)
			{
				$error = $this->error_message($e);
			}
		}

		add_form_key(self::FORM_KEY);
		$this->assign_form($settings);
		$this->assign_preview();

		$this->template->assign_vars(array(
			'BRYXFR_THEME_ERROR'		=> $error,
			'BRYXFR_THEME_REVISION'		=> $data['revision'],
			'S_BRYXFR_THEME_DRAFT'		=> $data['draft'] !== null,
			'S_BRYXFR_THEME_PUBLISHED'	=> $data['active'] !== null,
			'BRYXFR_THEME_IMAGES_CSS'	=> utf8_htmlspecialchars($this->builder->images_css($this->current_images())),
		));
	}

	/**
	 * Saves the draft, publishes, discards the draft or puts prosilver back.
	 *
	 * @param string	$operation
	 * @param array		$submitted
	 * @return void
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function operate($operation, array $submitted)
	{
		if (!in_array($operation, array('draft', 'publish', 'discard', 'restore'), true))
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		$revision = $this->request->variable('revision', 0);
		if (in_array($operation, array('discard', 'restore'), true))
		{
			if (!$this->confirmed('ACP_BRYXFR_THEME_CONFIRM_' . strtoupper($operation), array('operation' => $operation, 'revision' => $revision)))
			{
				return;
			}
		}
		else
		{
			$this->check_form();
		}

		$data = $this->store->get($this->theme['id'], self::RESOURCE);
		if ($data['revision'] !== $revision)
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}

		switch ($operation)
		{
			case 'draft':
				$data['draft'] = catalogue::clean_settings($submitted, true);
			break;

			case 'publish':
				$settings = catalogue::clean_settings($submitted, true);
				$data['active'] = $settings ?: null;
				$data['draft'] = null;
			break;

			case 'discard':
				$data['draft'] = null;
			break;

			case 'restore':
				$data['active'] = null;
			break;
		}

		$this->store->save($this->theme['id'], self::RESOURCE, $data, $revision);
		$this->changed($operation, '');
		$this->done($operation);
	}

	/**
	 * Images of the theme as the preview shows them: the draft, or the published version.
	 *
	 * @return array
	 */
	protected function current_images()
	{
		$images = $this->store->get($this->theme['id'], 'images');

		return $images['draft'] !== null ? $images['draft'] : (array) $images['active'];
	}

	/**
	 * Presets, colours, font and sizes of the form.
	 *
	 * @param array $settings
	 * @return void
	 */
	protected function assign_form(array $settings)
	{
		foreach (catalogue::presets() as $key => $preset)
		{
			$this->template->assign_block_vars('bryxfr_presets', array(
				'KEY'			=> $key,
				'LABEL'			=> $this->language->lang('ACP_BRYXFR_THEME_PRESET_' . strtoupper($key)),
				'DESCRIPTION'	=> $this->language->lang('ACP_BRYXFR_THEME_PRESET_' . strtoupper($key) . '_EXPLAIN'),
				'SETTINGS'		=> utf8_htmlspecialchars(json_encode((object) $preset)),
				'HEADER'		=> isset($preset['header']) ? $preset['header'] : '#12a3eb',
				'NAVBAR'		=> isset($preset['navbar']) ? $preset['navbar'] : '#cadceb',
				'PAGE'			=> isset($preset['page']) ? $preset['page'] : '#f5f7fa',
			));
		}

		$low = catalogue::low_contrasts(catalogue::clean_settings($settings));
		$section = '';

		foreach (catalogue::colours() as $key => $field)
		{
			$main = in_array($key, catalogue::main_colours(), true);
			$contrasts = catalogue::contrasts();

			$this->template->assign_block_vars('bryxfr_colours', array(
				'KEY'			=> $key,
				'LABEL'			=> $this->language->lang('ACP_BRYXFR_THEME_COLOUR_' . strtoupper($key)),
				'SECTION'		=> $this->language->lang('ACP_BRYXFR_THEME_SECTION_' . strtoupper($field[0])),
				'S_MAIN'		=> $main,
				'S_NEW_SECTION'	=> $field[0] !== $section,
				'VALUE'			=> isset($settings[$key]) ? utf8_htmlspecialchars((string) $settings[$key]) : '',
				'DEFAULT'		=> $field[1],
				'SELECTOR'		=> $field[2],
				'PROPERTY'		=> $field[3],
				'S_FLAT'		=> isset($field[4]),
				'CONTRAST_WITH'	=> isset($contrasts[$key]) ? $contrasts[$key] : '',
				'S_LOW'			=> isset($low[$key]),
			));

			$section = $field[0];
		}

		foreach (catalogue::fonts() as $key => $stack)
		{
			$this->template->assign_block_vars('bryxfr_fonts', array(
				'KEY'		=> $key,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_FONT_' . strtoupper($key)),
				'STACK'		=> utf8_htmlspecialchars($stack),
				'SELECTED'	=> isset($settings['font']) && $settings['font'] === $key,
			));
		}

		foreach (catalogue::sizes() as $key => $field)
		{
			$this->template->assign_block_vars('bryxfr_sizes', array(
				'KEY'		=> $key,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_SIZE_' . strtoupper($key)),
				'MIN'		=> $field[0],
				'MAX'		=> $field[1],
				'SELECTOR'	=> $field[2],
				'VALUE'		=> isset($settings[$key]) ? utf8_htmlspecialchars((string) $settings[$key]) : '',
			));
		}
	}
}
