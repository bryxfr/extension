<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\acp;

use bryxfr\theme\catalogue;

/**
 * ACP module: list of the themes (managed by founders) and editor of a theme, with its draft, preview and publication.
 */
class main_module
{
	/** @var string Form key, also used for the hashes of links */
	const FORM_KEY = 'bryxfr_theme';

	/** @var int Longest theme name */
	const NAME_MAX = 100;

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var \bryxfr\theme\themes */
	protected $themes;

	/** @var \bryxfr\theme\compiler */
	protected $compiler;

	/** @var \bryxfr\theme\files */
	protected $files;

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

	/** @var bool */
	protected $founder;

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

		$this->themes = $phpbb_container->get('bryxfr.theme.themes');
		$this->compiler = $phpbb_container->get('bryxfr.theme.compiler');
		$this->files = $phpbb_container->get('bryxfr.theme.files');
		$this->config = $phpbb_container->get('config');
		$this->language = $phpbb_container->get('language');
		$this->log = $phpbb_container->get('log');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');
		$this->founder = (int) $this->user->data['user_type'] === USER_FOUNDER;

		$this->language->add_lang('acp_theme', 'bryxfr/theme');
		$this->tpl_name = 'acp_bryxfr_theme';
		$this->page_title = 'ACP_BRYXFR_THEME_MANAGE';
		add_form_key(self::FORM_KEY);

		$action = $this->request->variable('action', '');
		$theme_id = $this->request->variable('theme_id', 0);

		if ($action === '' || $action === 'create')
		{
			$this->list_themes($action === 'create');

			return;
		}

		$theme = $this->themes->get($theme_id);
		if (!$theme)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_THEME_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		switch ($action)
		{
			case 'edit':
				$this->edit($theme);
			break;

			case 'use':
			case 'copy':
			case 'rename':
			case 'delete':
				if (!$this->founder)
				{
					trigger_error($this->language->lang('ACP_BRYXFR_THEME_FOUNDERS_ONLY') . adm_back_link($this->u_action), E_USER_WARNING);
				}
				$this->{'theme_' . $action}($theme);
			break;

			default:
				trigger_error('NO_MODE', E_USER_ERROR);
		}
	}

	/**
	 * List of the themes and, for founders, the form to create one.
	 *
	 * @param bool $submit Whether the creation form was sent
	 * @return void
	 */
	protected function list_themes($submit)
	{
		$themes = $this->themes->all();
		$errors = array();
		$name = $this->request->variable('theme_name', '', true);
		$source_id = $this->request->variable('source_id', 0);

		if ($submit && $this->founder)
		{
			$this->check_form();
			$errors = $this->name_errors($name);

			if ($source_id && !isset($themes[$source_id]))
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_THEME_NOT_FOUND');
			}

			if (!$errors)
			{
				$this->themes->create($name, $source_id ? $themes[$source_id]['settings'] : catalogue::blank());
				$this->add_log('LOG_BRYXFR_THEME_CREATED', $name);
				trigger_error($this->language->lang('ACP_BRYXFR_THEME_CREATED') . adm_back_link($this->u_action));
			}
		}

		$hash = generate_link_hash(self::FORM_KEY);
		$active = (int) $this->config['bryxfr_theme_active'];

		foreach ($themes as $theme)
		{
			$u_theme = $this->u_action . '&amp;theme_id=' . $theme['id'];

			$this->template->assign_block_vars('bryxfr_themes', array(
				'NAME'			=> $theme['name'],
				'TIME'			=> $this->user->format_date($theme['time']),
				'S_ACTIVE'		=> $theme['id'] === $active,
				'S_MAIN'		=> $theme['main'],
				'S_DRAFT'		=> $theme['draft'] !== null,
				'U_EDIT'		=> $u_theme . '&amp;action=edit',
				'U_USE'			=> $u_theme . '&amp;action=use&amp;hash=' . $hash,
				'U_COPY'		=> $u_theme . '&amp;action=copy&amp;hash=' . $hash,
				'U_RENAME'		=> $u_theme . '&amp;action=rename',
				'U_DELETE'		=> $u_theme . '&amp;action=delete',
			));

			$this->template->assign_block_vars('bryxfr_theme_sources', array(
				'ID'		=> $theme['id'],
				'NAME'		=> $theme['name'],
				'SELECTED'	=> $theme['id'] === $source_id,
			));
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_LIST'		=> true,
			'S_BRYXFR_THEME_FOUNDER'	=> $this->founder,
			'BRYXFR_THEME_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_THEME_NAME'			=> $name,
			'BRYXFR_THEME_NAME_MAX'		=> self::NAME_MAX,
			'U_ACTION'					=> $this->u_action . '&amp;action=create',
		));
	}

	/**
	 * Editor of a theme. Every change goes to the draft, published on request.
	 *
	 * @param array $theme
	 * @return void
	 */
	protected function edit(array $theme)
	{
		$this->page_title = 'ACP_BRYXFR_THEME_EDIT';
		$u_edit = $this->u_action . '&amp;action=edit&amp;theme_id=' . $theme['id'];
		$user_id = (int) $this->user->data['user_id'];
		$working = $theme['draft'] !== null ? $theme['draft'] : $theme['settings'];
		$errors = $notices = array();

		if ($this->request->is_set_post('save') || $this->request->is_set_post('preview') || $this->request->is_set_post('publish') || $this->request->is_set_post('preset') || $this->request->is_set_post('palette'))
		{
			$this->check_form();
			$working = $this->submitted($working, $errors);
			$this->themes->save_draft($theme['id'], $working, $user_id);
			$theme = $this->themes->get($theme['id']);

			if ($this->request->is_set_post('publish') && !$errors)
			{
				$this->themes->publish($theme['id']);
				if ($theme['id'] === (int) $this->config['bryxfr_theme_active'])
				{
					$this->compiler->build();
				}

				$this->add_log('LOG_BRYXFR_THEME_PUBLISHED', $theme['name']);
				trigger_error($this->language->lang('ACP_BRYXFR_THEME_PUBLISHED') . adm_back_link($u_edit));
			}

			if ($this->request->is_set_post('preview'))
			{
				$this->themes->preview($theme['id'], $user_id);
				$theme = $this->themes->get($theme['id']);
			}

			$notices[] = $this->language->lang('ACP_BRYXFR_THEME_DRAFT_SAVED');
		}
		else if ($this->request->is_set_post('stop_preview'))
		{
			$this->check_form();
			$this->themes->preview(0, $user_id);
			$theme = $this->themes->get($theme['id']);
		}
		else if ($this->request->is_set_post('discard'))
		{
			$this->check_form();
			$this->themes->discard($theme['id']);
			$this->add_log('LOG_BRYXFR_THEME_DISCARDED', $theme['name']);
			trigger_error($this->language->lang('ACP_BRYXFR_THEME_DISCARDED') . adm_back_link($u_edit));
		}

		$this->show_editor($theme, $working, $errors, $notices, $u_edit);
	}

	/**
	 * Settings sent by the editor, over the working settings.
	 *
	 * @param array $working
	 * @param array &$errors
	 * @return array
	 */
	protected function submitted(array $working, array &$errors)
	{
		$colours = catalogue::colours();

		$preset = $this->request->variable('preset', '');
		$main = strtolower($this->request->variable('palette_main', ''));
		$accent = strtolower($this->request->variable('palette_accent', ''));

		if ($this->request->is_set_post('preset') && isset(catalogue::presets()[$preset]))
		{
			list($main, $accent) = catalogue::presets()[$preset];
			$working['colours'] = $this->without_defaults(catalogue::palette($main, $accent));
		}
		else if ($this->request->is_set_post('palette'))
		{
			if (catalogue::is_colour($main) && catalogue::is_colour($accent))
			{
				$working['colours'] = $this->without_defaults(catalogue::palette($main, $accent));
			}
			else
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_THEME_COLOUR_INVALID');
			}
		}
		else
		{
			$sent = $this->request->variable('colours', array('' => ''));
			$chosen = array();
			foreach ($colours as $key => $field)
			{
				$value = isset($sent[$key]) ? strtolower($sent[$key]) : '';
				if (catalogue::is_colour($value))
				{
					$chosen[$key] = $value;
				}
			}
			$working['colours'] = $this->without_defaults($chosen);
		}

		$font = $this->request->variable('font', '');
		$working['font'] = isset(catalogue::fonts()[$font]) ? $font : '';

		$working['sizes'] = array();
		foreach (catalogue::sizes() as $key => $field)
		{
			$size = $this->request->variable('size_' . $key, 0);
			if ($size && $size !== $field[0])
			{
				$working['sizes'][$key] = $size;
			}
		}

		foreach (catalogue::IMAGE_SLOTS as $slot)
		{
			if ($this->request->variable('remove_' . $slot, 0))
			{
				unset($working['images'][$slot]);
			}

			$upload = $this->request->file('image_' . $slot);
			if (!empty($upload['name']))
			{
				$image = $this->files->store_image($upload, $slot);
				if (isset($image['error']))
				{
					$errors[] = $this->language->lang($image['error'], $this->language->lang('ACP_BRYXFR_THEME_IMAGE_' . strtoupper($slot)));
				}
				else
				{
					$working['images'][$slot] = $image;
				}
			}
		}

		// Extra CSS and JavaScript are code: only founders change them
		if ($this->founder)
		{
			$working['css'] = htmlspecialchars_decode($this->request->variable('css', '', true), ENT_COMPAT);
			$working['js'] = htmlspecialchars_decode($this->request->variable('js', '', true), ENT_COMPAT);
		}

		return catalogue::clean($working);
	}

	/**
	 * Fills the editor.
	 *
	 * @param array		$theme
	 * @param array		$working
	 * @param array		$errors
	 * @param array		$notices
	 * @param string	$u_edit
	 * @return void
	 */
	protected function show_editor(array $theme, array $working, array $errors, array $notices, $u_edit)
	{
		$colours = catalogue::colours();
		$effective = array();
		$section = '';

		foreach ($colours as $key => $field)
		{
			$effective[$key] = isset($working['colours'][$key]) ? $working['colours'][$key] : $field[1];

			if ($field[0] !== $section)
			{
				$section = $field[0];
				$this->template->assign_block_vars('bryxfr_sections', array(
					'TITLE'	=> $this->language->lang('ACP_BRYXFR_THEME_SECTION_' . strtoupper($section)),
				));
			}

			$this->template->assign_block_vars('bryxfr_sections.colours', array(
				'KEY'		=> $key,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_COLOUR_' . strtoupper($key)),
				'VALUE'		=> $effective[$key],
				'DEFAULT'	=> $field[1],
				'S_CHANGED'	=> isset($working['colours'][$key]),
			));
		}

		foreach (catalogue::contrasts() as $text => $background)
		{
			$ratio = catalogue::contrast($effective[$text], $effective[$background]);
			if ($ratio < 4.5)
			{
				$this->template->assign_block_vars('bryxfr_contrasts', array(
					'TEXT'			=> $this->language->lang('ACP_BRYXFR_THEME_COLOUR_' . strtoupper($text)),
					'BACKGROUND'	=> $this->language->lang('ACP_BRYXFR_THEME_COLOUR_' . strtoupper($background)),
					'RATIO'			=> number_format($ratio, 1),
				));
			}
		}

		foreach (catalogue::presets() as $key => $pair)
		{
			$this->template->assign_block_vars('bryxfr_presets', array(
				'KEY'		=> $key,
				'NAME'		=> $this->language->lang('ACP_BRYXFR_THEME_PRESET_' . strtoupper($key)),
				'MAIN'		=> $pair[0],
				'ACCENT'	=> $pair[1],
			));
		}

		foreach (catalogue::fonts() as $key => $stack)
		{
			$this->template->assign_block_vars('bryxfr_fonts', array(
				'KEY'		=> $key,
				'NAME'		=> $this->language->lang('ACP_BRYXFR_THEME_FONT_' . strtoupper($key)),
				'STACK'		=> $stack,
				'SELECTED'	=> $working['font'] === $key,
			));
		}

		foreach (catalogue::sizes() as $key => $field)
		{
			$this->template->assign_block_vars('bryxfr_sizes', array(
				'KEY'		=> $key,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_SIZE_' . strtoupper($key)),
				'VALUE'		=> isset($working['sizes'][$key]) ? $working['sizes'][$key] : $field[0],
				'MIN'		=> $field[1],
				'MAX'		=> $field[2],
				'DEFAULT'	=> $field[0],
			));
		}

		foreach (catalogue::IMAGE_SLOTS as $slot)
		{
			$image = isset($working['images'][$slot]) ? $working['images'][$slot] : null;
			$this->template->assign_block_vars('bryxfr_images', array(
				'SLOT'		=> $slot,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_IMAGE_' . strtoupper($slot)),
				'EXPLAIN'	=> $this->language->lang('ACP_BRYXFR_THEME_IMAGE_' . strtoupper($slot) . '_EXPLAIN'),
				'URL'		=> $image ? $this->files->url($image['file']) : '',
				'SIZE'		=> $image ? $image['width'] . ' × ' . $image['height'] : '',
			));
		}

		$draft_by = '';
		if ($theme['draft'] !== null && $theme['draft_user_id'])
		{
			global $phpbb_root_path, $phpEx;

			if (!function_exists('user_get_id_name'))
			{
				include($phpbb_root_path . 'includes/functions_user.' . $phpEx);
			}

			$ids = array($theme['draft_user_id']);
			$names = array();
			user_get_id_name($ids, $names);
			$draft_by = isset($names[$theme['draft_user_id']]) ? $names[$theme['draft_user_id']] : '';
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_EDIT'		=> true,
			'S_BRYXFR_THEME_FOUNDER'	=> $this->founder,
			'S_BRYXFR_THEME_DRAFT'		=> $theme['draft'] !== null,
			'S_BRYXFR_THEME_PREVIEWING'	=> $theme['preview_user'] === (int) $this->user->data['user_id'],
			'S_BRYXFR_THEME_ACTIVE'		=> $theme['id'] === (int) $this->config['bryxfr_theme_active'],
			'BRYXFR_THEME_NAME'			=> $theme['name'],
			'BRYXFR_THEME_DRAFT_BY'		=> $draft_by,
			'BRYXFR_THEME_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_THEME_NOTICES'		=> $errors ? '' : implode('<br />', $notices),
			'BRYXFR_THEME_CSS'			=> utf8_htmlspecialchars($working['css']),
			'BRYXFR_THEME_JS'			=> utf8_htmlspecialchars($working['js']),
			'BRYXFR_THEME_CODE_MAX'		=> catalogue::CODE_MAX,
			'BRYXFR_THEME_IMAGE_MAX'	=> get_formatted_filesize(\bryxfr\theme\files::IMAGE_MAX_BYTES),
			'U_BRYXFR_THEME_BOARD'		=> generate_board_url() . '/',
			'U_ACTION'					=> $u_edit,
			'U_BACK'					=> $this->u_action,
		));
	}

	/**
	 * Puts a theme in use.
	 *
	 * @param array $theme
	 * @return void
	 */
	protected function theme_use(array $theme)
	{
		$this->check_hash();

		$this->config->set('bryxfr_theme_active', $theme['id']);
		$this->compiler->build();
		$this->add_log('LOG_BRYXFR_THEME_USED', $theme['name']);

		trigger_error($this->language->lang('ACP_BRYXFR_THEME_USED') . adm_back_link($this->u_action));
	}

	/**
	 * Duplicates the published settings of a theme into a new theme.
	 *
	 * @param array $theme
	 * @return void
	 */
	protected function theme_copy(array $theme)
	{
		$this->check_hash();

		$base = utf8_substr($theme['name'], 0, self::NAME_MAX - 6);
		$name = $this->language->lang('ACP_BRYXFR_THEME_COPY_OF', $base);
		for ($i = 2; $this->themes->name_exists($name) && $i < 100; $i++)
		{
			$name = $this->language->lang('ACP_BRYXFR_THEME_COPY_OF', $base) . ' ' . $i;
		}

		$this->themes->create(utf8_substr($name, 0, self::NAME_MAX), $theme['settings']);
		$this->add_log('LOG_BRYXFR_THEME_CREATED', $name);

		trigger_error($this->language->lang('ACP_BRYXFR_THEME_CREATED') . adm_back_link($this->u_action));
	}

	/**
	 * Renames a theme.
	 *
	 * @param array $theme
	 * @return void
	 */
	protected function theme_rename(array $theme)
	{
		$name = $this->request->variable('theme_name', $theme['name'], true);
		$errors = array();

		if ($this->request->is_set_post('submit'))
		{
			$this->check_form();
			$errors = $this->name_errors($name, $theme['id']);

			if (!$errors)
			{
				$this->themes->rename($theme['id'], $name);
				$this->add_log('LOG_BRYXFR_THEME_RENAMED', $theme['name'], $name);
				trigger_error($this->language->lang('ACP_BRYXFR_THEME_RENAMED') . adm_back_link($this->u_action));
			}
		}

		$this->page_title = 'ACP_BRYXFR_THEME_RENAME';
		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_RENAME'	=> true,
			'BRYXFR_THEME_ERRORS'	=> implode('<br />', $errors),
			'BRYXFR_THEME_NAME'		=> $name,
			'BRYXFR_THEME_NAME_MAX'	=> self::NAME_MAX,
			'U_ACTION'				=> $this->u_action . '&amp;action=rename&amp;theme_id=' . $theme['id'],
			'U_BACK'				=> $this->u_action,
		));
	}

	/**
	 * Deletes a theme, after confirmation. The main theme and the theme in use cannot be deleted.
	 *
	 * @param array $theme
	 * @return void
	 */
	protected function theme_delete(array $theme)
	{
		if ($theme['main'] || $theme['id'] === (int) $this->config['bryxfr_theme_active'])
		{
			trigger_error($this->language->lang('ACP_BRYXFR_THEME_DELETE_REFUSED') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (!confirm_box(true))
		{
			confirm_box(false, $this->language->lang('ACP_BRYXFR_THEME_DELETE_CONFIRM', $theme['name']), build_hidden_fields(array(
				'action'	=> 'delete',
				'theme_id'	=> $theme['id'],
			)));

			redirect($this->u_action);
		}

		$this->themes->delete($theme['id']);
		$this->add_log('LOG_BRYXFR_THEME_DELETED', $theme['name']);

		trigger_error($this->language->lang('ACP_BRYXFR_THEME_DELETED') . adm_back_link($this->u_action));
	}

	/**
	 * Colours without those equal to prosilver, which need no rule.
	 *
	 * @param array $chosen
	 * @return array
	 */
	protected function without_defaults(array $chosen)
	{
		$kept = array();

		foreach (catalogue::colours() as $key => $field)
		{
			if (isset($chosen[$key]) && $chosen[$key] !== $field[1])
			{
				$kept[$key] = $chosen[$key];
			}
		}

		return $kept;
	}

	/**
	 * Problems with a theme name.
	 *
	 * @param string	$name
	 * @param int		$theme_id Theme being renamed
	 * @return array
	 */
	protected function name_errors($name, $theme_id = 0)
	{
		if (trim($name) === '' || utf8_strlen($name) > self::NAME_MAX)
		{
			return array($this->language->lang('ACP_BRYXFR_THEME_NAME_INVALID', self::NAME_MAX));
		}

		return $this->themes->name_exists($name, $theme_id) ? array($this->language->lang('ACP_BRYXFR_THEME_NAME_TAKEN')) : array();
	}

	/**
	 * Stops on a form that was not sent from this page.
	 *
	 * @return void
	 */
	protected function check_form()
	{
		if (!check_form_key(self::FORM_KEY))
		{
			trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
		}
	}

	/**
	 * Stops on a link that was not made for this administrator.
	 *
	 * @return void
	 */
	protected function check_hash()
	{
		if (!check_link_hash($this->request->variable('hash', ''), self::FORM_KEY))
		{
			trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
		}
	}

	/**
	 * Adds an entry to the administration log.
	 *
	 * @param string $operation
	 * @param string ...$data
	 * @return void
	 */
	protected function add_log($operation, ...$data)
	{
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, $operation, false, $data);
	}
}
